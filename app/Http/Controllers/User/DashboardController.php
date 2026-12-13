<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\DisasterEvent;
use App\Models\EvacuationRecord;
use App\Models\EvacuationRecordMember;
use App\Models\EvacuationRecordMovement;
use App\Models\Household;
use App\Models\HouseholdMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user =$request->user();
        abort_unless($user &&$user->barangay_id, 403, 'Your account is not assigned to a barangay.');

        $barangayId = (int)$user->barangay_id;
        $barangay = Barangay::findOrFail($barangayId);

        // Top KPI cards
        $totalHouseholds = Household::where('barangay_id',$barangayId)
            ->where('status', 'approved')
            ->count();

        $totalFamilyMembers = HouseholdMember::whereHas('household', function ($q) use ($barangayId) {
            $q->where('barangay_id',$barangayId)
                ->where('status', 'approved');
        })->count();

        $currentlyEvacuatedRecords = EvacuationRecord::where('barangay_id',$barangayId)
            ->whereIn('status', ['Evacuated', 'For Monitoring', 'Transferred'])
            ->get();

        $currentlyEvacuatedCount = EvacuationRecordMember::whereHas('evacuationRecord', function ($q) use ($barangayId) {
            $q->where('barangay_id',$barangayId)
                ->whereIn('status', ['Evacuated', 'For Monitoring', 'Transferred']);
        })->where('is_present', true)->count();

        // Fallback if evacuation_record_members has no rows yet
        if ($currentlyEvacuatedCount === 0 &&$currentlyEvacuatedRecords->isNotEmpty()) {
            $currentlyEvacuatedCount =$currentlyEvacuatedRecords->count();
        }

        // Active / Monitoring disaster event
        $eventOrderCol = Schema::hasColumn('disaster_events', 'event_date')
            ? 'event_date'
            : 'created_at';

        $activeEvents = DisasterEvent::where('barangay_id',$barangayId)
            ->whereIn('status', ['Active', 'Monitoring'])
            ->orderByDesc($eventOrderCol)
            ->get();

        $activeDisasterCount =$activeEvents->count();
        $featuredEvent =$activeEvents->first();

        // Active evacuation centers & occupancy bars
        $centersQuery = DB::table('evacuation_centers')
            ->where('barangay_id', $barangayId);

        if (Schema::hasColumn('evacuation_centers', 'status')) {
            $centersQuery->whereNotIn('status', ['Unavailable', 'Under Maintenance']);
        }

        $centerNameCol = Schema::hasColumn('evacuation_centers', 'center_name')
            ? 'center_name'
            : (Schema::hasColumn('evacuation_centers', 'name') ? 'name' : 'id');

        $rawCenters = $centersQuery->orderBy($centerNameCol)->get();

        $hasCapacityCol = Schema::hasColumn('evacuation_centers', 'capacity');$hasMaxCapCol = Schema::hasColumn('evacuation_centers', 'max_capacity');

        $presentCountsByCenter = EvacuationRecordMember::join(
            'evacuation_records',
            'evacuation_record_members.evacuation_record_id',
            '=',
            'evacuation_records.id'
        )
            ->where('evacuation_records.barangay_id', $barangayId)
            ->whereIn('evacuation_records.status', ['Evacuated', 'For Monitoring', 'Transferred'])
            ->where('evacuation_record_members.is_present', true)
            ->select('evacuation_records.evacuation_center_id', DB::raw('COUNT(*) as present_total'))
            ->groupBy('evacuation_records.evacuation_center_id')
            ->pluck('present_total', 'evacuation_center_id');

        $centerOccupancies = $rawCenters->map(function ($center) use ($centerNameCol,$hasCapacityCol, $hasMaxCapCol,$presentCountsByCenter) {
            $name =$center->{$centerNameCol} ?? 'Evacuation Center';$capacity = 0;

            if ($hasCapacityCol && is_numeric($center->capacity)) {
                $capacity = (int)$center->capacity;
            } elseif ($hasMaxCapCol && is_numeric($center->max_capacity)) {
                $capacity = (int)$center->max_capacity;
            }

            $occupied = (int) ($presentCountsByCenter[$center->id] ?? 0);$percent = $capacity > 0 ? min(100, (int) round(($occupied / $capacity) * 100)) : ($occupied > 0 ? 100 : 0);

            return [
                'id' => $center->id,
                'name' => $name,
                'occupied' => $occupied,
                'capacity' => $capacity,
                'percent' => $percent,
                'status' => $center->status ?? 'Open',
            ];
        });

        $activeCentersCount =$centerOccupancies->count();

        // Response hours calculation from featured event or earliest evacuation record
        $responseHoursLabel = '0h 00m';
        $earliestEvac = EvacuationRecord::where('barangay_id',$barangayId)
            ->when($featuredEvent, fn ($q) => $q->where('disaster_event_id',$featuredEvent->id))
            ->orderBy('evacuated_at')
            ->first();

        if ($earliestEvac && $earliestEvac->evacuated_at) {$startRef = $featuredEvent &&$featuredEvent->event_date
                ? \Carbon\Carbon::parse($featuredEvent->event_date)
                : \Carbon\Carbon::parse($earliestEvac->created_at);$endRef = \Carbon\Carbon::parse($earliestEvac->evacuated_at);$diffMinutes = max(0, (int) $startRef->diffInMinutes($endRef, false));
            $hours = intdiv($diffMinutes, 60);
            $mins =$diffMinutes % 60;
            $responseHoursLabel = "{$hours}h {$mins}m";
        }

        // Vulnerable count across households in barangay
        $vulnerableCount = HouseholdMember::whereHas('household', function ($q) use ($barangayId) {
            $q->where('barangay_id',$barangayId)
                ->where('status', 'approved');
        })
            ->whereNotNull('vulnerability')
            ->where('vulnerability', '!=', '')
            ->whereNotIn(DB::raw('LOWER(TRIM(vulnerability))'), ['none', 'n/a', 'na'])
            ->count();

        // Recent Evacuee Activity & Movements
        $recentMovements = EvacuationRecordMovement::with([
            'evacuationRecord.household',
            'evacuationRecord.evacuationCenter',
        ])
            ->whereHas('evacuationRecord', function ($q) use ($barangayId) {
                $q->where('barangay_id',$barangayId);
            })
            ->latest('movement_at')
            ->latest('id')
            ->limit(6)
            ->get();

        // Fallback to recent evacuation records if no movement rows exist yet
        $recentRecords = collect();
        if ($recentMovements->isEmpty()) {$recentRecords = EvacuationRecord::with(['household', 'evacuationCenter'])
                ->where('barangay_id', $barangayId)
                ->latest('evacuated_at')
                ->latest('id')
                ->limit(6)
                ->get();
        }

        $activeFamiliesCount = EvacuationRecord::where('barangay_id',$barangayId)
            ->whereIn('status', ['Evacuated', 'For Monitoring', 'Transferred'])
            ->distinct('household_id')
            ->count('household_id');

        return view('user.dashboard', compact(
            'barangay',
            'totalHouseholds',
            'totalFamilyMembers',
            'currentlyEvacuatedCount',
            'activeDisasterCount',
            'featuredEvent',
            'activeCentersCount',
            'responseHoursLabel',
            'vulnerableCount',
            'activeFamiliesCount',
            'centerOccupancies',
            'recentMovements',
            'recentRecords'
        ));
    }
}