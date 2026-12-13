<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\AccountActivity;
use App\Models\Barangay;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\HouseholdRegistrationReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HouseholdController extends Controller
{
    protected function authorizeBarangay(Request $request): Barangay
    {
        $user = $request->user();
        abort_unless($user && $user->barangay_id, 403, 'Admin is not assigned to a barangay.');

        return Barangay::findOrFail($user->barangay_id);
    }

    protected function resolveHousehold(int $barangayId, int $householdId): Household
    {
        return Household::with(['members', 'registeredBy', 'reviewedBy', 'reviews.reviewer', 'barangay'])
            ->where('barangay_id', $barangayId)
            ->findOrFail($householdId);
    }

    public function index(Request $request): View
    {
        $barangay = $this->authorizeBarangay($request);
        $search = trim((string) $request->get('search', ''));
        $purokFilter = trim((string) $request->get('purok', ''));

        $query = Household::with(['members', 'registeredBy', 'reviewedBy'])
            ->where('barangay_id', $barangay->id);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('household_code', 'like', "%{$search}%")
                    ->orWhere('household_head_name', 'like', "%{$search}%")
                    ->orWhere('contact_number', 'like', "%{$search}%")
                    ->orWhere('complete_address', 'like', "%{$search}%");
            });
        }

        if ($purokFilter !== '') {
            $query->where('purok', $purokFilter);
        }

        $queueItems = (clone $query)
            ->whereIn('status', [Household::STATUS_PENDING, Household::STATUS_RETURNED])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->paginate(10, ['*'], 'queue_page')
            ->withQueryString();

        $masterlist = (clone $query)
            ->where('status', Household::STATUS_APPROVED)
            ->latest('reviewed_at')
            ->paginate(10, ['*'], 'masterlist_page')
            ->withQueryString();

        $counts = [
            'pending' => Household::where('barangay_id', $barangay->id)->where('status', Household::STATUS_PENDING)->count(),
            'returned' => Household::where('barangay_id', $barangay->id)->where('status', Household::STATUS_RETURNED)->count(),
            'masterlist' => Household::where('barangay_id', $barangay->id)->where('status', Household::STATUS_APPROVED)->count(),
        ];

        return view('admin.household.index', compact(
            'barangay',
            'queueItems',
            'masterlist',
            'counts',
            'search',
            'purokFilter'
        ));
    }

    public function reviewQueue(Request $request): View
    {
        return $this->index($request);
    }

    public function review(Request $request, int $householdId): View
    {
        $barangay = $this->authorizeBarangay($request);
        $household = $this->resolveHousehold($barangay->id, $householdId);

        return view('admin.household.review-registration', compact('barangay', 'household'));
    }

    public function approve(Request $request, int $householdId): RedirectResponse
    {
        $barangay = $this->authorizeBarangay($request);
        $household = $this->resolveHousehold($barangay->id, $householdId);

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $household, $validated) {
            $household->update([
                'status' => Household::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'return_remarks' => null,
            ]);

            HouseholdRegistrationReview::create([
                'household_id' => $household->id,
                'reviewed_by' => $request->user()->id,
                'action' => 'approved',
                'remarks' => $validated['remarks'] ?? 'Approved by Barangay Admin and stored in Masterlist.',
            ]);

            $this->logActivity($request, 'household_approved', "Approved household {$household->household_code}.");
        });

        return redirect()
            ->route('admin.household.index')
            ->with('status', "Household {$household->household_code} approved and stored in the Masterlist.");
    }

    public function returnToBhw(Request $request, int $householdId): RedirectResponse
    {
        $barangay = $this->authorizeBarangay($request);
        $household = $this->resolveHousehold($barangay->id, $householdId);

        $validated = $request->validate([
            'return_remarks' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'return_remarks.required' => 'Please enter a rejection reason before returning to BHW.',
        ]);

        DB::transaction(function () use ($request, $household, $validated) {
            $household->update([
                'status' => Household::STATUS_RETURNED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'return_remarks' => $validated['return_remarks'],
            ]);

            HouseholdRegistrationReview::create([
                'household_id' => $household->id,
                'reviewed_by' => $request->user()->id,
                'action' => 'returned',
                'remarks' => $validated['return_remarks'],
            ]);

            $this->logActivity($request, 'household_returned', "Returned household {$household->household_code} to BHW.");
        });

        return redirect()
            ->route('admin.household.index')
            ->with('status', "Household {$household->household_code} returned to BHW for correction.");
    }

    public function show(Request $request, int $householdId): View
    {
        $barangay = $this->authorizeBarangay($request);
        $household = $this->resolveHousehold($barangay->id, $householdId);

        return view('admin.household.show', compact('barangay', 'household'));
    }

    public function edit(Request $request, int $householdId): View
    {
        $barangay = $this->authorizeBarangay($request);
        $household = $this->resolveHousehold($barangay->id, $householdId);
        $configuredPuroks = $barangay->getConfiguredPuroks();
        $vulnerabilityOptions = Household::VULNERABILITY_OPTIONS;
        $relationshipOptions = Household::RELATIONSHIP_OPTIONS;

        return view('admin.household.edit', compact(
            'barangay',
            'household',
            'configuredPuroks',
            'vulnerabilityOptions',
            'relationshipOptions'
        ));
    }

    public function update(Request $request, int $householdId): RedirectResponse
    {
        $barangay = $this->authorizeBarangay($request);
        $household = $this->resolveHousehold($barangay->id, $householdId);
        $validated = $this->validatePayload($request, $barangay, $household->id);

        DB::transaction(function () use ($request, $barangay, $household, $validated) {
            $address = $validated['complete_address'] ?: $barangay->formatPurokAddress($validated['purok']);

            $household->update([
                'household_code' => $validated['household_code'],
                'updated_by' => $request->user()->id,
                'household_head_name' => $validated['household_head_name'],
                'purok' => $validated['purok'],
                'contact_number' => $validated['contact_number'],
                'complete_address' => $address,
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->syncMembers($household, $validated['members'], $validated['household_head_name'], $validated['contact_number']);

            $this->logActivity($request, 'admin_household_updated', "Admin updated household {$household->household_code}.");
        });

        return redirect()
            ->route('admin.household.index')
            ->with('status', "Household {$household->household_code} updated successfully.");
    }

    public function archive(Request $request, int $householdId): RedirectResponse
    {
        $barangay = $this->authorizeBarangay($request);
        $household = $this->resolveHousehold($barangay->id, $householdId);

        $validated = $request->validate([
            'archive_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $household->update([
            'status' => Household::STATUS_ARCHIVED,
            'archived_by' => $request->user()->id,
            'archived_at' => now(),
            'archive_reason' => $validated['archive_reason'] ?? 'Archived by Barangay Admin',
        ]);

        $this->logActivity($request, 'admin_household_archived', "Archived household {$household->household_code}.");

        return redirect()->route('admin.household.index')->with('status', 'Household archived.');
    }

    public function destroy(Request $request, int $householdId): RedirectResponse
    {
        $barangay = $this->authorizeBarangay($request);
        $household = $this->resolveHousehold($barangay->id, $householdId);

        DB::transaction(function () use ($request, $household) {
            $code = $household->household_code;
            $household->members()->delete();
            $household->reviews()->delete();
            $household->delete();

            $this->logActivity($request, 'admin_household_deleted', "Deleted household {$code}.");
        });

        return redirect()->route('admin.household.index')->with('status', 'Household record deleted.');
    }

    protected function validatePayload(Request $request, Barangay $barangay, ?int $ignoreId = null): array
    {
        $allowedPuroks = array_values($barangay->getConfiguredPuroks());
        $uniqueRule = Rule::unique('households', 'household_code');
        if ($ignoreId !== null) {
            $uniqueRule->ignore($ignoreId);
        }

        return $request->validate([
            'household_code' => [
                'required',
                'string',
                'regex:/^\d{10}-[A-Za-z0-9\-]{1,12}-\d{4}$/',
                $uniqueRule,
            ],
            'household_head_name' => ['required', 'string', 'max:255'],
            'purok' => ['required', 'string', Rule::in($allowedPuroks)],
            'contact_number' => ['required', 'digits:11'],
            'complete_address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'members' => ['required', 'array', 'min:1'],
            'members.*.name' => ['required', 'string', 'max:255'],
            'members.*.sex' => ['required', 'in:Male,Female'],
            'members.*.birthdate' => ['required', 'date', 'after_or_equal:1880-01-01', 'before_or_equal:today'],
            'members.*.relationship' => ['required', 'string', Rule::in(Household::RELATIONSHIP_OPTIONS)],
            'members.*.contact_number' => ['nullable', 'string', 'max:20'],
            'members.*.emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'members.*.vulnerability' => ['nullable', 'array'],
            'members.*.vulnerability.*' => ['string', Rule::in(Household::VULNERABILITY_OPTIONS)],
            'members.*.health_concern' => ['nullable', 'string', 'max:500'],
            'members.*.is_household_head' => ['nullable'],
        ]);
    }

    protected function syncMembers(Household $household, array $members, string $headName, string $headContact): void
    {
        $household->members()->delete();

        foreach (array_values($members) as $index => $member) {
            $isHead = $index === 0 || !empty($member['is_household_head']);
            $vuln = isset($member['vulnerability']) && is_array($member['vulnerability'])
                ? implode(', ', $member['vulnerability'])
                : ($member['vulnerability'] ?? null);

            HouseholdMember::create([
                'household_id' => $household->id,
                'name' => $index === 0 ? $headName : $member['name'],
                'birthdate' => $member['birthdate'],
                'sex' => $member['sex'],
                'relationship' => $index === 0 ? 'Household Head' : $member['relationship'],
                'contact_number' => $member['contact_number'] ?: $headContact,
                'emergency_contact_name' => $member['emergency_contact_name'] ?: $headName,
                'vulnerability' => $vuln,
                'health_concern' => $member['health_concern'] ?? null,
                'is_household_head' => $isHead,
            ]);
        }
    }

    protected function logActivity(Request $request, string $action, string $description): void
    {
        AccountActivity::create([
            'actor_id' => Auth::id(),
            'subject_user_id' => Auth::id(),
            'action' => $action,
            'description' => $description,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
        ]);
    }
}