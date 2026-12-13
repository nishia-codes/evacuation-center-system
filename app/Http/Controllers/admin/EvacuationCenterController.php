<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EvacuationCenter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class EvacuationCenterController extends Controller
{
    /**
     * Get the barangay assigned to the authenticated administrator.
     */
    private function barangayId(): int
{
    $user = Auth::user();

    abort_if(
        !$user,
        401,
        'You must be logged in.'
    );

    abort_if(
        empty($user->barangay_id),
        403,
        'Your account is not assigned to a barangay.'
    );

    return (int) $user->barangay_id;
}

    /**
     * Always scope center records to the logged-in administrator's barangay.
     */
    private function centers()
    {
        return EvacuationCenter::query()
            ->where('barangay_id', $this->barangayId());
    }

    /**
     * Display evacuation centers belonging to this barangay only.
     */
   public function index(Request $request)
{
    $centers = $this->centers()
        ->orderBy('center_name')
        ->paginate(10)
        ->withQueryString();

    $allCenters = $this->centers()->get();

    $totalCenters = $allCenters->count();
    $totalCapacity = $allCenters->sum('capacity');
    $totalOccupants = $allCenters->sum('current_occupants');
    $availableSlots = max(0, $totalCapacity - $totalOccupants);

    $occupancyPercentage = $totalCapacity > 0
        ? round(($totalOccupants / $totalCapacity) * 100, 1)
        : 0;

    return view('admin.evacuation-centers.index', compact(
        'centers',
        'totalCenters',
        'totalCapacity',
        'totalOccupants',
        'availableSlots',
        'occupancyPercentage'
    ));
}
    /**
     * Show registration form.
     */
  public function create()
{
    return view('admin.evacuation-centers.create');
}

    /**
     * Register an evacuation center.
     *
     * barangay_id is assigned by the server, never by the form.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'center_name' => [
                'required',
                'string',
                'max:150',
            ],

            'contact_person' => [
                'nullable',
                'string',
                'max:150',
            ],

            'purok' => [
                'required',
                'string',
                'max:100',
            ],

            'contact_number' => [
                'nullable',
                'string',
                'max:30',
            ],

            'facility_type' => [
                'required',
                Rule::in([
                    'Hall',
                    'School',
                    'Daycare',
                    'Office',
                    'Clinic',
                ]),
            ],

            'capacity' => [
                'required',
                'integer',
                'min:1',
                'max:100000',
            ],

            'status' => [
                'required',
                Rule::in([
                    'Available',
                    'Full',
                    'Unavailable',
                    'Under Maintenance',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        $validated['barangay_id'] = $this->barangayId();

        $center = EvacuationCenter::create($validated);

        return redirect()
            ->route('admin.evacuation-centers.index')
            ->with(
                'success',
                $center->center_name . ' was successfully registered.'
            );
    }

    /**
     * Display one center belonging to this barangay.
     */
    public function show(int $id)
    {
        $center = $this->centers()->findOrFail($id);

        return view('admin.evacuation-centers.show', compact('center'));
    }

    /**
     * Show edit form.
     */
    public function edit(int $id)
    {
        $center = $this->centers()->findOrFail($id);

        return view('admin.evacuation-centers.edit', compact('center'));
    }

    /**
     * Update an existing center.
     */
    public function update(Request $request, int $id)
    {
        $center = $this->centers()->findOrFail($id);

        $validated = $request->validate([
            'center_name' => [
                'required',
                'string',
                'max:150',
            ],

            'contact_person' => [
                'nullable',
                'string',
                'max:150',
            ],

            'purok' => [
                'required',
                'string',
                'max:100',
            ],

            'contact_number' => [
                'nullable',
                'string',
                'max:30',
            ],

            'facility_type' => [
                'required',
                Rule::in([
                    'Hall',
                    'School',
                    'Daycare',
                    'Office',
                    'Clinic',
                ]),
            ],

            'capacity' => [
                'required',
                'integer',
                'min:1',
                'max:100000',
            ],

            'status' => [
                'required',
                Rule::in([
                    'Available',
                    'Full',
                    'Unavailable',
                    'Under Maintenance',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        $center->update($validated);

        return redirect()
            ->route('admin.evacuation-centers.index')
            ->with('success', 'Evacuation center updated successfully.');
    }

    /**
     * Delete a center belonging to this barangay.
     */
    public function destroy(int $id)
    {
        $center = $this->centers()->findOrFail($id);

        $centerName = $center->center_name;

        $center->delete();

        return redirect()
            ->route('admin.evacuation-centers.index')
            ->with('success', $centerName . ' was deleted successfully.');
    }

    /**
     * Update center status without allowing cross-barangay access.
     */
    public function updateStatus(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'Available',
                    'Full',
                    'Unavailable',
                    'Under Maintenance',
                ]),
            ],
        ]);

        $center = $this->centers()->findOrFail($id);

        $center->update([
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.evacuation-centers.index')
            ->with('success', 'Center status updated successfully.');
    }
}