<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\DisasterEvent;
use App\Models\EvacuationRecord;
use App\Models\EvacuationRecordMember;
use App\Models\EvacuationRecordMovement;
use App\Models\Household;
use App\Models\HouseholdMember;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->barangay_id, 403, 'Your account is not assigned to a barangay.');

        $barangayId = (int) $user->barangay_id;
        $barangay = Barangay::findOrFail($barangayId);

        $centerNameCol = Schema::hasColumn('evacuation_centers', 'center_name')
            ? 'center_name'
            : (Schema::hasColumn('evacuation_centers', 'name') ? 'name' : 'id');

        $hasCapacityCol = Schema::hasColumn('evacuation_centers', 'capacity');
        $hasMaxCapCol = Schema::hasColumn('evacuation_centers', 'max_capacity');

        // Top 6 KPI Cards
        $totalHouseholds = Household::where('barangay_id', $barangayId)
            ->where('status', 'approved')
            ->count();

        $totalIndividuals = HouseholdMember::whereHas('household', function ($q) use ($barangayId) {
            $q->where('barangay_id', $barangayId)
                ->where('status', 'approved');
        })->count();

        $evacCentersCount = DB::table('evacuation_centers')
            ->where('barangay_id', $barangayId)
            ->count();

        $eventOrderCol = Schema::hasColumn('disaster_events', 'event_date')
            ? 'event_date'
            : 'created_at';

        $activeEvents = DisasterEvent::where('barangay_id', $barangayId)
            ->whereIn('status', ['Active', 'Monitoring'])
            ->orderByDesc($eventOrderCol)
            ->get();

        $activeDisasterCount = $activeEvents->count();
        $featuredEvent = $activeEvents->first();

        $transfersTodayCount = EvacuationRecordMovement::whereHas('evacuationRecord', function ($q) use ($barangayId) {
            $q->where('barangay_id', $barangayId);
        })
            ->whereDate(DB::raw('COALESCE(movement_at, created_at)'), now()->toDateString())
            ->count();

        // Active Disaster Control Panel stats
        $activeRecordsQuery = EvacuationRecord::where('barangay_id', $barangayId)
            ->whereIn('status', ['Evacuated', 'For Monitoring', 'Transferred'])
            ->when($featuredEvent, fn ($q) => $q->where('disaster_event_id', $featuredEvent->id));

        $panelHouseholdsCount = (clone $activeRecordsQuery)
            ->distinct('household_id')
            ->count('household_id');

        $panelEvacueesCount = EvacuationRecordMember::join(
            'evacuation_records',
            'evacuation_record_members.evacuation_record_id',
            '=',
            'evacuation_records.id'
        )
            ->where('evacuation_records.barangay_id', $barangayId)
            ->whereIn('evacuation_records.status', ['Evacuated', 'For Monitoring', 'Transferred'])
            ->when($featuredEvent, fn ($q) => $q->where('evacuation_records.disaster_event_id', $featuredEvent->id))
            ->where('evacuation_record_members.is_present', true)
            ->count();

        if ($panelEvacueesCount === 0 && $panelHouseholdsCount > 0) {
            $panelEvacueesCount = HouseholdMember::whereIn(
                'household_id',
                (clone $activeRecordsQuery)->pluck('household_id')
            )->count();
        }

        $eventDayNumber = null;
        if ($featuredEvent && !empty($featuredEvent->event_date)) {
            $startDay = Carbon::parse($featuredEvent->event_date)->startOfDay();
            $eventDayNumber = max(1, $startDay->diffInDays(now()->startOfDay()) + 1);
        }

        // Evacuation Center Status Table
        $presentCountsByCenter = EvacuationRecordMember::join(
            'evacuation_records',
            'evacuation_record_members.evacuation_record_id',
            '=',
            'evacuation_records.id'
        )
            ->where('evacuation_records.barangay_id', $barangayId)
            ->whereIn('evacuation_records.status', ['Evacuated', 'For Monitoring', 'Transferred'])
            ->where('evacuation_record_members.is_present', true)
            ->select('evacuation_records.evacuation_center_id', DB::raw('COUNT(*) as occupied_total'))
            ->groupBy('evacuation_records.evacuation_center_id')
            ->pluck('occupied_total', 'evacuation_center_id');

        $centerRows = DB::table('evacuation_centers')
            ->where('barangay_id', $barangayId)
            ->orderBy($centerNameCol)
            ->get()
            ->map(function ($center) use ($centerNameCol, $hasCapacityCol, $hasMaxCapCol, $presentCountsByCenter) {
                $name = $center->{$centerNameCol} ?? 'Evacuation Center';
                $capacity = 0;

                if ($hasCapacityCol && is_numeric($center->capacity)) {
                    $capacity = (int) $center->capacity;
                } elseif ($hasMaxCapCol && is_numeric($center->max_capacity)) {
                    $capacity = (int) $center->max_capacity;
                }

                $occupied = (int) ($presentCountsByCenter[$center->id] ?? 0);
                $available = max(0, $capacity - $occupied);
                $percent = $capacity > 0 ? min(100, (int) round(($occupied / $capacity) * 100)) : ($occupied > 0 ? 100 : 0);

                return [
                    'id' => $center->id,
                    'name' => $name,
                    'capacity' => $capacity,
                    'occupied' => $occupied,
                    'available' => $available,
                    'percent' => $percent,
                    'status' => $center->status ?? 'Available',
                ];
            });

        // Health & Vulnerability Alerts from DB (accurate total count + calm Priority Care / Medical labels)
        $allHealthAlerts = collect();
        $ignoredNotes = ['none', 'n/a', 'na', 'healthy', 'good'];

        $classifyConcern = static function (string $concern): array {
            $lower = strtolower($concern);

            if (
                str_contains($lower, 'urgent') ||
                str_contains($lower, 'fever') ||
                str_contains($lower, 'emergency') ||
                str_contains($lower, 'chest') ||
                str_contains($lower, 'asthma') ||
                str_contains($lower, 'cough') ||
                str_contains($lower, 'hypertension') ||
                str_contains($lower, 'diabetes')
            ) {
                return ['Medical', 'is-monitor'];
            }

            if (
                str_contains($lower, 'pwd') ||
                str_contains($lower, 'disability') ||
                str_contains($lower, 'senior') ||
                str_contains($lower, 'pregnant') ||
                str_contains($lower, 'infant')
            ) {
                return ['Priority Care', 'is-urgent'];
            }

            return ['General', 'is-stable'];
        };

        if (Schema::hasTable('evacuation_record_members') && Schema::hasColumn('evacuation_record_members', 'health_concern')) {
            $evacMembers = EvacuationRecordMember::with(['evacuationRecord.household', 'evacuationRecord.evacuationCenter'])
                ->whereHas('evacuationRecord', function ($q) use ($barangayId) {
                    $q->where('barangay_id', $barangayId)
                        ->whereIn('status', ['Evacuated', 'For Monitoring', 'Transferred']);
                })
                ->whereNotNull('health_concern')
                ->where('health_concern', '!=', '')
                ->latest('id')
                ->get()
                ->filter(function ($m) use ($ignoredNotes) {
                    return !in_array(strtolower(trim((string) $m->health_concern)), $ignoredNotes, true);
                });

            $allHealthAlerts = $evacMembers->map(function ($m) use ($classifyConcern) {
                $concern = trim((string) $m->health_concern);
                [$severity, $badgeClass] = $classifyConcern($concern);

                return [
                    'id' => $m->id,
                    'record_id' => $m->evacuation_record_id,
                    'name' => $m->member_name ?? 'Resident',
                    'concern' => $concern,
                    'severity' => $severity,
                    'badge_class' => $badgeClass,
                ];
            })->values();
        }

        if ($allHealthAlerts->isEmpty()) {
            $hhMembers = HouseholdMember::with('household')
                ->whereHas('household', function ($q) use ($barangayId) {
                    $q->where('barangay_id', $barangayId)
                        ->where('status', 'approved');
                })
                ->latest('id')
                ->get()
                ->filter(function ($m) use ($ignoredNotes) {
                    $hc = strtolower(trim((string) $m->health_concern));
                    $vl = strtolower(trim((string) $m->vulnerability));
                    $hasHealth = $hc !== '' && !in_array($hc, $ignoredNotes, true);
                    $hasVuln = $vl !== '' && !in_array($vl, $ignoredNotes, true);

                    return $hasHealth || $hasVuln;
                });

            $allHealthAlerts = $hhMembers->map(function ($m) use ($ignoredNotes, $classifyConcern) {
                $hc = trim((string) $m->health_concern);
                $vl = trim((string) $m->vulnerability);
                $concern = ($hc !== '' && !in_array(strtolower($hc), $ignoredNotes, true)) ? $hc : $vl;
                [$severity, $badgeClass] = $classifyConcern($concern);

                return [
                    'id' => $m->id,
                    'record_id' => null,
                    'name' => $m->name,
                    'concern' => $concern,
                    'severity' => $severity,
                    'badge_class' => $badgeClass,
                ];
            })->values();
        }

        $healthAlertsCount = $allHealthAlerts->count();
        $healthAlerts = $allHealthAlerts->take(8);

        // Movement Tracking Summary from DB
        $centerLookup = DB::table('evacuation_centers')
            ->where('barangay_id', $barangayId)
            ->pluck($centerNameCol, 'id');

        $recentMovements = EvacuationRecordMovement::with([
            'evacuationRecord.household',
            'evacuationRecord.evacuationCenter',
        ])
            ->whereHas('evacuationRecord', function ($q) use ($barangayId) {
                $q->where('barangay_id', $barangayId);
            })
            ->latest('movement_at')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(function ($mv) use ($centerLookup, $centerNameCol) {
                $rec = $mv->evacuationRecord;
                $fromName = $mv->from_center_id
                    ? ($centerLookup[$mv->from_center_id] ?? 'Center #' . $mv->from_center_id)
                    : 'Origin';
                $toName = $mv->to_center_id
                    ? ($centerLookup[$mv->to_center_id] ?? 'Center #' . $mv->to_center_id)
                    : ($rec->evacuationCenter->{$centerNameCol} ?? '—');

                $dt = $mv->movement_at ?? $mv->created_at;
                $carbonDt = $dt ? Carbon::parse($dt) : null;
                $type = $mv->movement_type ?? ($mv->new_status ?? 'Update');

                return [
                    'household_name' => $rec->household->household_head_name ?? 'Unknown Household',
                    'from_label' => $fromName,
                    'to_label' => $toName,
                    'status_label' => $type,
                    'badge_class' => str_contains(strtolower($type), 'transfer')
                        ? 'is-transfer'
                        : (str_contains(strtolower($type), 'return') ? 'is-return' : 'is-normal'),
                    'date_label' => $carbonDt ? $carbonDt->format('m-d-y') : '—',
                    'time_label' => $carbonDt ? $carbonDt->format('g:i A') : '—',
                ];
            });

        return view('admin.dashboard', compact(
            'user',
            'barangay',
            'totalHouseholds',
            'totalIndividuals',
            'evacCentersCount',
            'activeEvents',
            'activeDisasterCount',
            'healthAlertsCount',
            'transfersTodayCount',
            'featuredEvent',
            'eventDayNumber',
            'panelHouseholdsCount',
            'panelEvacueesCount',
            'centerRows',
            'healthAlerts',
            'recentMovements'
        ));
    }
}