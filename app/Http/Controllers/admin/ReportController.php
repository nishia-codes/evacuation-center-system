<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\DisasterEvent;
use App\Models\EvacuationRecord;
use App\Models\EvacuationRecordMember;
use App\Models\Household;
use App\Models\HouseholdMember;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->barangay_id, 403, 'Your account is not assigned to a barangay.');

        $barangayId = (int) $user->barangay_id;
        $barangay = Barangay::findOrFail($barangayId);

        // Filter parameters
        $range = (string) $request->get('range', 'all');
        $eventId = $request->filled('event_id') ? (int) $request->get('event_id') : null;
        $centerId = $request->filled('center_id') ? (int) $request->get('center_id') : null;
        $reportType = (string) $request->get('report_type', 'comprehensive');

        $hasEvacFilter = $range !== 'all' || $eventId !== null || $centerId !== null;

        $dateStart = match ($range) {
            '7d' => now()->subDays(7)->startOfDay(),
            '30d' => now()->subDays(30)->startOfDay(),
            '90d' => now()->subDays(90)->startOfDay(),
            'year' => now()->startOfYear(),
            default => null,
        };

        $centerNameCol = Schema::hasColumn('evacuation_centers', 'center_name')
            ? 'center_name'
            : (Schema::hasColumn('evacuation_centers', 'name') ? 'name' : 'id');

        $hasCapacityCol = Schema::hasColumn('evacuation_centers', 'capacity');
        $hasMaxCapCol = Schema::hasColumn('evacuation_centers', 'max_capacity');

        // Base filtered evacuation records query
        $filteredRecordsBase = EvacuationRecord::where('barangay_id', $barangayId)
            ->when($dateStart, fn ($q) => $q->where('evacuated_at', '>=', $dateStart))
            ->when($eventId, fn ($q) => $q->where('disaster_event_id', $eventId))
            ->when($centerId, fn ($q) => $q->where('evacuation_center_id', $centerId));

        // Top KPI cards (respond to active filters)
        $totalHouseholds = $hasEvacFilter
            ? (clone $filteredRecordsBase)->distinct('household_id')->count('household_id')
            : Household::where('barangay_id', $barangayId)->where('status', 'approved')->count();

        $totalEvacuees = EvacuationRecordMember::join(
            'evacuation_records',
            'evacuation_record_members.evacuation_record_id',
            '=',
            'evacuation_records.id'
        )
            ->where('evacuation_records.barangay_id', $barangayId)
            ->when($dateStart, fn ($q) => $q->where('evacuation_records.evacuated_at', '>=', $dateStart))
            ->when($eventId, fn ($q) => $q->where('evacuation_records.disaster_event_id', $eventId))
            ->when($centerId, fn ($q) => $q->where('evacuation_records.evacuation_center_id', $centerId))
            ->where('evacuation_record_members.is_present', true)
            ->count();

        $evacuationCentersCount = DB::table('evacuation_centers')
            ->where('barangay_id', $barangayId)
            ->when($centerId, fn ($q) => $q->where('id', $centerId))
            ->count();

        $activeDisasterCount = DisasterEvent::where('barangay_id', $barangayId)
            ->when($eventId, fn ($q) => $q->where('id', $eventId))
            ->whereIn('status', ['Active', 'Monitoring'])
            ->count();

        // Dropdown options (always full lists so user can switch filters)
        $events = DisasterEvent::where('barangay_id', $barangayId)
            ->orderByDesc(Schema::hasColumn('disaster_events', 'event_date') ? 'event_date' : 'created_at')
            ->get();

        $centers = DB::table('evacuation_centers')
            ->where('barangay_id', $barangayId)
            ->orderBy($centerNameCol)
            ->get();

        // 1. Household Summary (By Purok)
        $ignoredNotes = ['none', 'n/a', 'na', ''];

        $householdsQuery = Household::with('members')
            ->where('barangay_id', $barangayId)
            ->where('status', 'approved');

        if ($hasEvacFilter) {
            $filteredHouseholdIds = (clone $filteredRecordsBase)
                ->pluck('household_id')
                ->unique()
                ->values();

            $householdsQuery->whereIn('id', $filteredHouseholdIds);
        }

        $targetHouseholds = $householdsQuery->get();

        $configuredPuroks = method_exists($barangay, 'getConfiguredPuroks')
            ? array_values($barangay->getConfiguredPuroks())
            : [];

        $purokKeys = collect($configuredPuroks)
            ->merge($targetHouseholds->pluck('purok'))
            ->map(fn ($p) => trim((string) $p))
            ->filter()
            ->unique()
            ->values();

        $purokSummary = $purokKeys->map(function ($purok) use ($targetHouseholds, $ignoredNotes) {
            $hhInPurok = $targetHouseholds->filter(
                fn ($h) => strtolower(trim((string) $h->purok)) === strtolower($purok)
            );

            $hhCount = $hhInPurok->count();
            $memberCount = 0;
            $vulnCount = 0;

            foreach ($hhInPurok as $hh) {
                foreach ($hh->members as $m) {
                    $memberCount++;
                    $v = strtolower(trim((string) $m->vulnerability));
                    $hc = strtolower(trim((string) $m->health_concern));
                    if (!in_array($v, $ignoredNotes, true) || !in_array($hc, $ignoredNotes, true)) {
                        $vulnCount++;
                    }
                }
            }

            return [
                'purok' => $purok,
                'households' => $hhCount,
                'members' => $memberCount,
                'vulnerable' => $vulnCount,
            ];
        });

        $maxPurokMetric = max(1, (int) $purokSummary->flatMap(fn ($r) => [$r['households'], $r['members'], $r['vulnerable']])->max());

        // 2. Evacuation Center Capacity & Status
        $presentByCenter = EvacuationRecordMember::join(
            'evacuation_records',
            'evacuation_record_members.evacuation_record_id',
            '=',
            'evacuation_records.id'
        )
            ->where('evacuation_records.barangay_id', $barangayId)
            ->whereIn('evacuation_records.status', ['Evacuated', 'For Monitoring', 'Transferred'])
            ->when($dateStart, fn ($q) => $q->where('evacuation_records.evacuated_at', '>=', $dateStart))
            ->when($eventId, fn ($q) => $q->where('evacuation_records.disaster_event_id', $eventId))
            ->when($centerId, fn ($q) => $q->where('evacuation_records.evacuation_center_id', $centerId))
            ->where('evacuation_record_members.is_present', true)
            ->select('evacuation_records.evacuation_center_id', DB::raw('COUNT(*) as occupied_total'))
            ->groupBy('evacuation_records.evacuation_center_id')
            ->pluck('occupied_total', 'evacuation_center_id');

        $filteredCenters = $centerId
            ? $centers->where('id', $centerId)->values()
            : $centers;

        $centerCapacityRows = $filteredCenters->map(function ($center) use ($centerNameCol, $hasCapacityCol, $hasMaxCapCol, $presentByCenter) {
            $name = $center->{$centerNameCol} ?? 'Evacuation Center';
            $capacity = 0;

            if ($hasCapacityCol && is_numeric($center->capacity)) {
                $capacity = (int) $center->capacity;
            } elseif ($hasMaxCapCol && is_numeric($center->max_capacity)) {
                $capacity = (int) $center->max_capacity;
            }

            $occupied = (int) ($presentByCenter[$center->id] ?? 0);
            $percent = $capacity > 0 ? min(100, (int) round(($occupied / $capacity) * 100)) : ($occupied > 0 ? 100 : 0);

            return [
                'id' => $center->id,
                'name' => $name,
                'occupied' => $occupied,
                'capacity' => $capacity,
                'percent' => $percent,
                'status' => $center->status ?? 'Open',
            ];
        });

        // 3. Evacuation Summary Statistics (Vulnerable breakdown + Donut status counts)
        if ($hasEvacFilter) {
            $presentMemberIds = EvacuationRecordMember::join(
                'evacuation_records',
                'evacuation_record_members.evacuation_record_id',
                '=',
                'evacuation_records.id'
            )
                ->where('evacuation_records.barangay_id', $barangayId)
                ->when($dateStart, fn ($q) => $q->where('evacuation_records.evacuated_at', '>=', $dateStart))
                ->when($eventId, fn ($q) => $q->where('evacuation_records.disaster_event_id', $eventId))
                ->when($centerId, fn ($q) => $q->where('evacuation_records.evacuation_center_id', $centerId))
                ->where('evacuation_record_members.is_present', true)
                ->pluck('evacuation_record_members.household_member_id')
                ->unique()
                ->values();

            $targetMembers = HouseholdMember::whereIn('id', $presentMemberIds)->get();
        } else {
            $targetMembers = HouseholdMember::whereHas('household', function ($q) use ($barangayId) {
                $q->where('barangay_id', $barangayId)
                    ->where('status', 'approved');
            })->get();
        }

        $seniorCount = 0;
        $minorCount = 0;
        $otherVulnCount = 0;

        foreach ($targetMembers as $member) {
            $vLower = strtolower(trim((string) $member->vulnerability));
            $age = null;
            if (!empty($member->birthdate)) {
                try {
                    $age = Carbon::parse($member->birthdate)->age;
                } catch (\Throwable $e) {
                    $age = null;
                }
            }

            $isSenior = str_contains($vLower, 'senior') || ($age !== null && $age >= 60);
            $isMinor = str_contains($vLower, 'minor') || str_contains($vLower, 'child') || str_contains($vLower, 'infant') || ($age !== null && $age < 18);
            $hasVuln = $vLower !== '' && !in_array($vLower, ['none', 'n/a', 'na'], true);

            if ($isSenior) {
                $seniorCount++;
            } elseif ($isMinor && $hasVuln) {
                $minorCount++;
            } elseif ($hasVuln) {
                $otherVulnCount++;
            }
        }

        $vulnerableTotal = $seniorCount + $minorCount + $otherVulnCount;

        $statusCounts = [
            'Evacuated' => (clone $filteredRecordsBase)->where('status', 'Evacuated')->count(),
            'For Monitoring' => (clone $filteredRecordsBase)->where('status', 'For Monitoring')->count(),
            'Transferred' => (clone $filteredRecordsBase)->where('status', 'Transferred')->count(),
            'Returned Home' => (clone $filteredRecordsBase)->where('status', 'Returned Home')->count(),
        ];

        $donutTotal = max(1, array_sum($statusCounts));
        $donutCenterValue = $totalEvacuees > 0 ? $totalEvacuees : array_sum($statusCounts);

        // 4. Disaster / Incident Records list
        $eventDateCol = Schema::hasColumn('disaster_events', 'event_date') ? 'event_date' : 'created_at';

        $incidentRecords = DisasterEvent::where('barangay_id', $barangayId)
            ->when($eventId, fn ($q) => $q->where('id', $eventId))
            ->when($dateStart, fn ($q) => $q->where($eventDateCol, '>=', $dateStart))
            ->when($centerId, function ($q) use ($centerId, $barangayId) {
                $eventIdsForCenter = EvacuationRecord::where('barangay_id', $barangayId)
                    ->where('evacuation_center_id', $centerId)
                    ->pluck('disaster_event_id')
                    ->unique();
                $q->whereIn('id', $eventIdsForCenter);
            })
            ->orderByDesc($eventDateCol)
            ->limit(10)
            ->get()
            ->map(function ($ev) {
                $dt = !empty($ev->event_date) ? Carbon::parse($ev->event_date)->format('M d, Y') : Carbon::parse($ev->created_at)->format('M d, Y');
                $status = (string) ($ev->status ?? 'Resolved');
                $isActive = in_array(strtolower($status), ['active', 'monitoring', 'ongoing'], true);

                return [
                    'id' => $ev->id,
                    'date_label' => $dt,
                    'category' => $ev->event_type ?? ($ev->alert_level ?? 'Disaster Event'),
                    'title' => $ev->event_name ?? 'Incident',
                    'status' => $status,
                    'is_active' => $isActive,
                ];
            });

        return view('admin.reports', compact(
            'barangay',
            'range',
            'eventId',
            'centerId',
            'reportType',
            'hasEvacFilter',
            'events',
            'centers',
            'centerNameCol',
            'totalHouseholds',
            'totalEvacuees',
            'evacuationCentersCount',
            'activeDisasterCount',
            'purokSummary',
            'maxPurokMetric',
            'centerCapacityRows',
            'vulnerableTotal',
            'seniorCount',
            'minorCount',
            'otherVulnCount',
            'statusCounts',
            'donutTotal',
            'donutCenterValue',
            'incidentRecords'
        ));
    }
}