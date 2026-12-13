<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\DisasterEvent;
use App\Models\EvacuationRecord;
use App\Models\EvacuationRecordMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DisasterEventController extends Controller
{
    /**
     * Get disaster events belonging to the logged-in admin's barangay.
     */
    private function events()
    {
        $admin = Auth::user();

        abort_unless(
            $admin &&$admin->role === 'admin',
            403,
            'Unauthorized access.'
        );

        abort_if(
            empty($admin->barangay_id),
            403,
            'Your account is not assigned to a barangay.'
        );

        return DisasterEvent::where(
            'barangay_id',
            $admin->barangay_id
        );
    }

    /**
     * Disaster event list.
     */
    public function index(Request $request)
    {
        $admin = Auth::user();
        $query =$this->events();

        if ($request->filled('search')) {
            $search =$request->input('search');
            $query->where('event_name', 'like', '\%' .$search . '%');
        }

        if ($request->filled('type')) {
            $query->where('event_type',$request->input('type'));
        }

        if ($request->filled('status')) {
            $query->where('status',$request->input('status'));
        }

        if ($request->filled('severity')) {
            $query->where('severity',$request->input('severity'));
        }

        $events =$query
            ->orderByDesc('event_date')
            ->paginate(10)
            ->withQueryString();

        // Calculate real Affected Households & Current Evacuees per event on the current page
        $eventIds =$events->pluck('id')->all();

        $householdCountsByEvent = EvacuationRecord::where('barangay_id',$admin->barangay_id)
            ->whereIn('disaster_event_id', $eventIds)
            ->select('disaster_event_id', DB::raw('COUNT(DISTINCT household_id) as total_households'))
            ->groupBy('disaster_event_id')
            ->pluck('total_households', 'disaster_event_id');

        $evacueeCountsByEvent = EvacuationRecordMember::join(
            'evacuation_records',
            'evacuation_record_members.evacuation_record_id',
            '=',
            'evacuation_records.id'
        )
            ->where('evacuation_records.barangay_id', $admin->barangay_id)
            ->whereIn('evacuation_records.disaster_event_id', $eventIds)
            ->whereIn('evacuation_records.status', ['Evacuated', 'For Monitoring', 'Transferred'])
            ->where('evacuation_record_members.is_present', true)
            ->select('evacuation_records.disaster_event_id', DB::raw('COUNT(*) as total_evacuees'))
            ->groupBy('evacuation_records.disaster_event_id')
            ->pluck('total_evacuees', 'disaster_event_id');

        $events->getCollection()->transform(function ($ev) use ($householdCountsByEvent,$evacueeCountsByEvent) {
            $ev->affected_households_count = (int) ($householdCountsByEvent[$ev->id] ?? 0);$ev->current_evacuees_count = (int) ($evacueeCountsByEvent[$ev->id] ?? 0);
            return $ev;
        });

        $statsQuery =$this->events();

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'ongoing' => (clone $statsQuery)->whereIn('status', ['Active', 'Monitoring'])->count(),
            'resolved' => (clone $statsQuery)->where('status', 'Resolved')->count(),
            'scheduled' => (clone $statsQuery)->where('status', 'Scheduled')->count(),
        ];

        return view('admin.disaster-management', compact('events', 'stats'));
    }

    /**
     * Show create event form.
     */
    public function create()
    {
        $this->events();

        return view('admin.create-event');
    }

    /**
     * Store a new disaster event.
     */
    public function store(Request $request)
    {
        $admin = Auth::user();$this->events();

        $validated =$request->validate([
            'event_name' => ['required', 'string', 'max:255'],
            'event_type' => ['required', 'string', 'max:100'],
            'severity' => ['required', Rule::in(['Low', 'Moderate', 'High', 'Critical', 'Catastrophic'])],
            'status' => ['required', Rule::in(['Active', 'Monitoring', 'Resolved', 'Closed', 'Scheduled'])],
            'event_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:10000'],
            'affected_area' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);

        $validated['barangay_id'] =$admin->barangay_id;
        $validated['created_by'] =$admin->id;

        DisasterEvent::create($validated);

        return redirect()
            ->route('admin.disaster-management')
            ->with('success', 'Disaster event created successfully.');
    }

    /**
     * Show event details and all disaster-linked evacuation, instruction, and announcement records.
     */
    public function show(int $id)
    {
        $admin = Auth::user();
        $barangay = Barangay::find($admin->barangay_id);

        $event =$this->events()
            ->with([
                'affectedAreas' => fn ($query) =>$query->latest(),
                'instructions' => fn ($query) =>$query->latest(),
                'announcements' => fn ($query) =>$query->latest(),
                'creator',
            ])
            ->findOrFail($id);

        $evacuationRecords = EvacuationRecord::with(['household', 'evacuationCenter', 'members'])
            ->withCount([
                'members as present_members_count' => fn ($q) =>$q->where('is_present', true),
                'members as total_members_count',
            ])
            ->where('barangay_id', $admin->barangay_id)
            ->where('disaster_event_id', $event->id)
            ->latest('evacuated_at')
            ->get();

        $affectedHouseholds =$evacuationRecords
            ->pluck('household_id')
            ->filter()
            ->unique()
            ->count();

        $currentEvacuees = EvacuationRecordMember::join(
            'evacuation_records',
            'evacuation_record_members.evacuation_record_id',
            '=',
            'evacuation_records.id'
        )
            ->where('evacuation_records.barangay_id', $admin->barangay_id)
            ->where('evacuation_records.disaster_event_id', $event->id)
            ->whereIn('evacuation_records.status', ['Evacuated', 'For Monitoring', 'Transferred'])
            ->where('evacuation_record_members.is_present', true)
            ->count();

        $centersUsed =$evacuationRecords
            ->groupBy('evacuation_center_id')
            ->map(function ($group) {
                $first =$group->first();
                $centerName =$first->evacuationCenter->center_name
                    ?? $first->evacuationCenter->name
                    ?? 'Assigned Center';

                $activeEvacuees =$group->whereIn('status', ['Evacuated', 'For Monitoring', 'Transferred'])
                    ->sum('present_members_count');

                return [
                    'name' => $centerName,
                    'households' => $group->pluck('household_id')->unique()->count(),
                    'evacuees' => (int) $activeEvacuees,
                ];
            })
            ->values();

        return view(
            'admin.event-details',
            compact(
                'barangay',
                'event',
                'evacuationRecords',
                'affectedHouseholds',
                'currentEvacuees',
                'centersUsed'
            )
        );
    }

    /**
     * Show edit event form.
     */
    public function edit(int $id)
    {
        $event = $this->events()->findOrFail($id);

        return view('admin.edit-event', compact('event'));
    }

    /**
     * Update an existing disaster event.
     */
    public function update(Request $request, int$id)
    {
        $event = $this->events()->findOrFail($id);

        $validated =$request->validate([
            'event_name' => ['required', 'string', 'max:255'],
            'event_type' => ['required', 'string', 'max:100'],
            'severity' => ['required', Rule::in(['Low', 'Moderate', 'High', 'Critical', 'Catastrophic'])],
            'status' => ['required', Rule::in(['Active', 'Monitoring', 'Resolved', 'Closed', 'Scheduled'])],
            'event_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:10000'],
            'affected_area' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);

        $event->update($validated);

        return redirect()
            ->route('admin.disaster-management')
            ->with('success', 'Disaster event updated successfully.');
    }

    /**
     * Update an event's status.
     */
    public function updateStatus(Request $request, int$id)
    {
        $event = $this->events()->findOrFail($id);

        $validated =$request->validate([
            'status' => ['required', Rule::in(['Active', 'Monitoring', 'Resolved', 'Closed', 'Scheduled'])],
            'status_remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        $event->status =$validated['status'];

        if (!empty($validated['status_remarks'])) {
            $existingNotes =$event->notes;

            $newNote = now()->format('Y-m-d H:i')
                . ' - Status changed to '
                . $validated['status']
                . ': '
                . $validated['status_remarks'];

            $event->notes = trim(
                ($existingNotes ? $existingNotes . "\n\n" : '')
                . $newNote
            );
        }

        $event->save();

        return back()->with('success', 'Event status updated successfully.');
    }

    /**
     * Delete a disaster event.
     */
    public function destroy(int $id)
    {
        $event =$this->events()->findOrFail($id);$event->delete();

        return redirect()
            ->route('admin.disaster-management')
            ->with('success', 'Disaster event deleted successfully.');
    }
}