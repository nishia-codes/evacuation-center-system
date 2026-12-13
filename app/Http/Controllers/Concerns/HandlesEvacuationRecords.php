<?php

namespace App\Http\Controllers\Concerns;

use App\Models\DisasterEvent;
use App\Models\EvacuationRecord;
use App\Models\EvacuationRecordMember;
use App\Models\EvacuationRecordMovement;
use App\Models\Household;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait HandlesEvacuationRecords
{
    /**
     * Get the barangay assigned to the logged-in Admin or BHW.
     */
    private function evacuationBarangayId(): int
    {
        $user = Auth::user();

        abort_unless(
            $user && in_array($user->role, ['admin', 'user'], true),
            403
        );

        abort_unless(
            $user->barangay_id,
            403,
            'Your account is not assigned to a barangay.'
        );

        return (int) $user->barangay_id;
    }

    /**
     * Select the correct view depending on the user's role.
     */
    private function evacuationView(string $page): string
    {
        return Auth::user()->role === 'admin'
            ? "admin.evacuation-records.{$page}"
            : "user.evacuee-monitoring.{$page}";
    }

    /**
     * Get the main index route name depending on the user's role.
     */
    private function evacuationIndexRoute(): string
    {
        return Auth::user()->role === 'admin'
            ? 'admin.evacuation-records.index'
            : 'user.evacuee.monitoring';
    }

    /**
     * Display evacuation records for the current barangay.
     */
    public function index(Request $request)
    {
        $barangayId = $this->evacuationBarangayId();

        $query = EvacuationRecord::query()
            ->where('barangay_id', $barangayId)
            ->with([
                'household',
                'disasterEvent',
                'evacuationCenter',
                'recorder',
                'updater',
                'members',
            ])
            ->withCount([
                'members as present_members_count' => function ($q) {
                    $q->where('is_present', true);
                },
                'members as total_members_count',
            ]);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->whereHas('household', function ($q) use ($search) {
                $q->where('household_head_name', 'like', "%{$search}%")
                    ->orWhere('household_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('center')) {
            $query->where('evacuation_center_id', $request->center);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('event')) {
            $query->where('disaster_event_id', $request->event);
        }

        $records = $query
            ->latest('evacuated_at')
            ->paginate(15)
            ->withQueryString();

        $statsQuery = EvacuationRecord::where('barangay_id', $barangayId);

        $totalRecords = (clone $statsQuery)->count();
        $currentlyEvacuated = (clone $statsQuery)->where('status', 'Evacuated')->count();
        $forMonitoring = (clone $statsQuery)->where('status', 'For Monitoring')->count();
        $transferred = (clone $statsQuery)->where('status', 'Transferred')->count();
        $returnedHome = (clone $statsQuery)->where('status', 'Returned Home')->count();

        $households = Household::where('barangay_id', $barangayId)
            ->where('status', 'approved')
            ->with('members')
            ->orderBy('household_head_name')
            ->get();

        $events = DisasterEvent::where('barangay_id', $barangayId)
            ->whereIn('status', ['Active', 'Monitoring'])
            ->orderByDesc('event_date')
            ->get();

        $centers = DB::table('evacuation_centers')
            ->where('barangay_id', $barangayId)
            ->whereNotIn('status', [
                'Unavailable',
                'Under Maintenance',
                'Full',
            ])
            ->orderBy('center_name')
            ->get();

        return view(
            $this->evacuationView('index'),
            compact(
                'records',
                'households',
                'events',
                'centers',
                'totalRecords',
                'currentlyEvacuated',
                'forMonitoring',
                'transferred',
                'returnedHome'
            )
        );
    }

    /**
     * Create or update an evacuation record for a household within a disaster event.
     */
    public function store(Request $request)
    {
        $barangayId = $this->evacuationBarangayId();

        $data = $this->validateEvacuationData($request, $barangayId);

        $wasUpdated = false;

        DB::transaction(function () use ($data, $barangayId, &$wasUpdated) {
            $household = Household::where('barangay_id', $barangayId)
                ->where('status', 'approved')
                ->with('members')
                ->findOrFail($data['household_id']);

            $event = DisasterEvent::where('barangay_id', $barangayId)
                ->whereIn('status', ['Active', 'Monitoring'])
                ->findOrFail($data['disaster_event_id']);

            $center = DB::table('evacuation_centers')
                ->where('barangay_id', $barangayId)
                ->whereNotIn('status', [
                    'Unavailable',
                    'Under Maintenance',
                    'Full',
                ])
                ->where('id', $data['evacuation_center_id'])
                ->first();

            abort_unless($center, 422, 'Invalid evacuation center.');

            $presentIds = collect($data['present_member_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            $householdMemberIds = $household->members
                ->pluck('id')
                ->map(fn ($id) => (int) $id);

            if ($presentIds->diff($householdMemberIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'present_member_ids' => 'A selected member does not belong to this household.',
                ]);
            }

            if ($presentIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'present_member_ids' => 'At least one household member must be present.',
                ]);
            }

            $headMember = $household->members->first(
                fn ($member) => $member->is_household_head
            );

            if ($data['household_head_present'] && (!$headMember || !$presentIds->contains((int) $headMember->id))) {
                throw ValidationException::withMessages([
                    'present_member_ids' => 'The household head must be selected as present.',
                ]);
            }

            $representative = $data['household_head_present']
                ? null
                : $household->members->firstWhere('id', $data['representative_member_id'] ?? null);

            if (!$data['household_head_present'] && !$representative) {
                throw ValidationException::withMessages([
                    'representative_member_id' => 'Select the family member representing the household head.',
                ]);
            }

            if (!$data['household_head_present'] && !$presentIds->contains((int) $representative->id)) {
                throw ValidationException::withMessages([
                    'representative_member_id' => 'The household representative must be marked as present.',
                ]);
            }

            $existingRecord = EvacuationRecord::where('barangay_id', $barangayId)
                ->where('household_id', $household->id)
                ->where('disaster_event_id', $event->id)
                ->first();

            if ($existingRecord) {
                $wasUpdated = true;
                $oldCenterId = (int) $existingRecord->evacuation_center_id;
                $oldStatus = $existingRecord->status;

                $existingRecord->update([
                    'evacuation_center_id' => $center->id,
                    'updated_by' => Auth::id(),
                    'household_head_present' => (bool) $data['household_head_present'],
                    'evacuated_at' => $data['evacuated_at'],
                    'status' => $data['status'],
                    'representative_name' => $representative?->name,
                    'representative_relationship' => $representative?->relationship,
                    'emergency_contact' => $data['emergency_contact'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);

                $record = $existingRecord;
                $currentMemberIds = [];

                foreach ($household->members as $member) {
                    $currentMemberIds[] = $member->id;
                    $present = $presentIds->contains((int) $member->id);

                    $record->members()->updateOrCreate(
                        ['household_member_id' => $member->id],
                        [
                            'member_name' => $member->name,
                            'relationship' => $member->relationship,
                            'vulnerability' => $member->vulnerability ?? 'None',
                            'health_concern' => $member->health_concern,
                            'is_household_head' => $member->is_household_head,
                            'is_present' => $present,
                            'absence_reason' => $present ? null : ($data['absence_reasons'][$member->id] ?? null),
                            'arrived_at' => $present ? $data['evacuated_at'] : null,
                        ]
                    );
                }

                $record->members()
                    ->whereNotIn('household_member_id', $currentMemberIds)
                    ->delete();

                $newCenterId = (int) $center->id;
                $newStatus = $data['status'];

                if ($oldCenterId !== $newCenterId || $oldStatus !== $newStatus) {
                    $movementType = $oldCenterId !== $newCenterId
                        ? 'Transfer'
                        : ($newStatus === 'Returned Home' ? 'Return Home' : 'Status Update');

                    EvacuationRecordMovement::create([
                        'evacuation_record_id' => $record->id,
                        'performed_by' => Auth::id(),
                        'from_center_id' => $oldCenterId,
                        'to_center_id' => $newCenterId,
                        'movement_type' => $movementType,
                        'previous_status' => $oldStatus,
                        'new_status' => $newStatus,
                        'movement_at' => now(),
                        'remarks' => $data['movement_remarks'] ?? 'Updated via evacuation entry.',
                    ]);
                }
            } else {
                $record = EvacuationRecord::create([
                    'barangay_id' => $barangayId,
                    'household_id' => $household->id,
                    'disaster_event_id' => $event->id,
                    'evacuation_center_id' => $center->id,
                    'recorded_by' => Auth::id(),
                    'household_head_present' => (bool) $data['household_head_present'],
                    'evacuated_at' => $data['evacuated_at'],
                    'status' => $data['status'],
                    'representative_name' => $representative?->name,
                    'representative_relationship' => $representative?->relationship,
                    'emergency_contact' => $data['emergency_contact'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);

                foreach ($household->members as $member) {
                    $present = $presentIds->contains((int) $member->id);

                    EvacuationRecordMember::create([
                        'evacuation_record_id' => $record->id,
                        'household_member_id' => $member->id,
                        'member_name' => $member->name,
                        'relationship' => $member->relationship,
                        'vulnerability' => $member->vulnerability ?? 'None',
                        'health_concern' => $member->health_concern,
                        'is_household_head' => $member->is_household_head,
                        'is_present' => $present,
                        'absence_reason' => $present ? null : ($data['absence_reasons'][$member->id] ?? null),
                        'arrived_at' => $present ? $data['evacuated_at'] : null,
                    ]);
                }

                EvacuationRecordMovement::create([
                    'evacuation_record_id' => $record->id,
                    'performed_by' => Auth::id(),
                    'from_center_id' => null,
                    'to_center_id' => $center->id,
                    'movement_type' => 'Evacuation Recorded',
                    'previous_status' => null,
                    'new_status' => $record->status,
                    'movement_at' => $record->evacuated_at,
                    'remarks' => 'Initial household evacuation record.',
                ]);
            }
        });

        return redirect()
            ->route($this->evacuationIndexRoute())
            ->with(
                'success',
                $wasUpdated
                    ? 'Existing evacuation record for this household and event updated successfully.'
                    : 'Evacuation record saved successfully.'
            );
    }

    /**
     * Display one evacuation record.
     */
    public function show(int $id)
    {
        $barangayId = $this->evacuationBarangayId();

        $record = $this->findBarangayRecord($id);

        $record->load([
            'household.members',
            'disasterEvent',
            'evacuationCenter',
            'recorder',
            'updater',
            'members',
            'movements.performer',
        ]);

        $events = DisasterEvent::where('barangay_id', $barangayId)
            ->where(function ($query) use ($record) {
                $query->whereIn('status', ['Active', 'Monitoring'])
                    ->orWhere('id', $record->disaster_event_id);
            })
            ->orderByDesc('event_date')
            ->get();

        $centers = DB::table('evacuation_centers')
            ->where('barangay_id', $barangayId)
            ->where(function ($query) use ($record) {
                $query->whereNotIn('status', [
                    'Unavailable',
                    'Under Maintenance',
                    'Full',
                ])->orWhere('id', $record->evacuation_center_id);
            })
            ->orderBy('center_name')
            ->get();

        return view(
            $this->evacuationView('show'),
            compact('record', 'events', 'centers')
        );
    }

    /**
     * Update an existing evacuation record and return to the main table.
     */
    public function update(Request $request, int $id)
    {
        $barangayId = $this->evacuationBarangayId();

        $record = $this->findBarangayRecord($id);

        $data = $this->validateEvacuationData($request, $barangayId);

        DB::transaction(function () use ($record, $data, $barangayId) {
            $household = Household::where('barangay_id', $barangayId)
                ->where('status', 'approved')
                ->with('members')
                ->findOrFail($data['household_id']);

            $event = DisasterEvent::where('barangay_id', $barangayId)
                ->where(function ($query) use ($record) {
                    $query->whereIn('status', ['Active', 'Monitoring'])
                        ->orWhere('id', $record->disaster_event_id);
                })
                ->findOrFail($data['disaster_event_id']);

            $center = DB::table('evacuation_centers')
                ->where('barangay_id', $barangayId)
                ->where(function ($query) use ($record) {
                    $query->whereNotIn('status', [
                        'Unavailable',
                        'Under Maintenance',
                        'Full',
                    ])->orWhere('id', $record->evacuation_center_id);
                })
                ->where('id', $data['evacuation_center_id'])
                ->first();

            abort_unless($center, 422, 'Invalid evacuation center.');

            $presentIds = collect($data['present_member_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            $householdMemberIds = $household->members
                ->pluck('id')
                ->map(fn ($id) => (int) $id);

            if ($presentIds->isEmpty() || $presentIds->diff($householdMemberIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'present_member_ids' => 'Select at least one valid member of this household.',
                ]);
            }

            $headMember = $household->members->first(
                fn ($member) => $member->is_household_head
            );

            if ($data['household_head_present'] && (!$headMember || !$presentIds->contains((int) $headMember->id))) {
                throw ValidationException::withMessages([
                    'present_member_ids' => 'The household head must be selected as present.',
                ]);
            }

            $representative = $data['household_head_present']
                ? null
                : $household->members->firstWhere('id', $data['representative_member_id'] ?? null);

            if (!$data['household_head_present'] && (!$representative || !$presentIds->contains((int) $representative->id))) {
                throw ValidationException::withMessages([
                    'representative_member_id' => 'Choose a present member to represent the household.',
                ]);
            }

            $oldCenterId = (int) $record->evacuation_center_id;
            $oldStatus = $record->status;

            $record->update([
                'household_id' => $household->id,
                'disaster_event_id' => $event->id,
                'evacuation_center_id' => $center->id,
                'updated_by' => Auth::id(),
                'household_head_present' => (bool) $data['household_head_present'],
                'evacuated_at' => $data['evacuated_at'],
                'status' => $data['status'],
                'representative_name' => $representative?->name,
                'representative_relationship' => $representative?->relationship,
                'emergency_contact' => $data['emergency_contact'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $currentMemberIds = [];

            foreach ($household->members as $member) {
                $currentMemberIds[] = $member->id;
                $present = $presentIds->contains((int) $member->id);

                $record->members()->updateOrCreate(
                    ['household_member_id' => $member->id],
                    [
                        'member_name' => $member->name,
                        'relationship' => $member->relationship,
                        'vulnerability' => $member->vulnerability ?? 'None',
                        'health_concern' => $member->health_concern,
                        'is_household_head' => $member->is_household_head,
                        'is_present' => $present,
                        'absence_reason' => $present ? null : ($data['absence_reasons'][$member->id] ?? null),
                        'arrived_at' => $present ? $data['evacuated_at'] : null,
                    ]
                );
            }

            $record->members()
                ->whereNotIn('household_member_id', $currentMemberIds)
                ->delete();

            $newCenterId = (int) $center->id;
            $newStatus = $data['status'];

            if ($oldCenterId !== $newCenterId || $oldStatus !== $newStatus) {
                $movementType = $oldCenterId !== $newCenterId
                    ? 'Transfer'
                    : ($newStatus === 'Returned Home' ? 'Return Home' : 'Status Update');

                EvacuationRecordMovement::create([
                    'evacuation_record_id' => $record->id,
                    'performed_by' => Auth::id(),
                    'from_center_id' => $oldCenterId,
                    'to_center_id' => $newCenterId,
                    'movement_type' => $movementType,
                    'previous_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'movement_at' => now(),
                    'remarks' => $data['movement_remarks'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route($this->evacuationIndexRoute())
            ->with('success', 'Evacuation record updated successfully.');
    }

    /**
     * Delete a record belonging to the current barangay.
     */
    public function destroy(int $id)
    {
        $record = $this->findBarangayRecord($id);

        try {
            $record->delete();
        } catch (QueryException $e) {
            return redirect()
                ->route($this->evacuationIndexRoute())
                ->with(
                    'error',
                    'This evacuation record cannot be deleted because it has linked movement or member history.'
                );
        }

        return redirect()
            ->route($this->evacuationIndexRoute())
            ->with('success', 'Evacuation record deleted successfully.');
    }

    /**
     * Validate submitted household, event, center and member data.
     */
    private function validateEvacuationData(Request $request, int $barangayId): array
    {
        $data = $request->validate([
            'household_id' => ['required', 'integer'],
            'disaster_event_id' => ['required', 'integer'],
            'evacuation_center_id' => ['required', 'integer'],
            'evacuated_at' => ['required', 'date'],
            'status' => [
                'required',
                Rule::in([
                    'Evacuated',
                    'For Monitoring',
                    'Transferred',
                    'Returned Home',
                ]),
            ],
            'household_head_present' => ['required', 'boolean'],
            'representative_member_id' => ['nullable', 'integer'],
            'present_member_ids' => ['required', 'array', 'min:1'],
            'present_member_ids.*' => ['required', 'integer'],
            'absence_reasons' => ['nullable', 'array'],
            'absence_reasons.*' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'movement_remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $validHousehold = Household::where('barangay_id', $barangayId)
            ->where('status', 'approved')
            ->whereKey($data['household_id'])
            ->exists();

        abort_unless(
            $validHousehold,
            422,
            'The selected household is not available in your barangay.'
        );

        return $data;
    }

    /**
     * Every record lookup is scoped to the logged-in barangay.
     */
    private function findBarangayRecord(int $id): EvacuationRecord
    {
        return EvacuationRecord::where('barangay_id', $this->evacuationBarangayId())
            ->findOrFail($id);
    }
}