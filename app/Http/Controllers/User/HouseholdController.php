<?php

namespace App\Http\Controllers\User;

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
        abort_unless($user && $user->barangay_id, 403, 'User is not assigned to a barangay.');

        return Barangay::findOrFail($user->barangay_id);
    }

    protected function resolveHousehold(int $barangayId, int $householdId): Household
    {
        return Household::with(['members', 'reviews.reviewer', 'barangay'])
            ->where('barangay_id', $barangayId)
            ->findOrFail($householdId);
    }

    public function index(Request $request): View
    {
        $barangay = $this->authorizeBarangay($request);
        $search = trim((string) $request->get('search', ''));
        $purokFilter = trim((string) $request->get('purok', ''));

        $baseQuery = Household::with(['members', 'reviewedBy'])
            ->where('barangay_id', $barangay->id);

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('household_code', 'like', "%{$search}%")
                    ->orWhere('household_head_name', 'like', "%{$search}%")
                    ->orWhere('contact_number', 'like', "%{$search}%")
                    ->orWhere('complete_address', 'like', "%{$search}%");
            });
        }

        if ($purokFilter !== '') {
            $baseQuery->where('purok', $purokFilter);
        }

        $submissions = (clone $baseQuery)
            ->whereIn('status', [Household::STATUS_PENDING, Household::STATUS_RETURNED])
            ->orderByRaw("CASE WHEN status = 'returned' THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->paginate(10, ['*'], 'submissions_page')
            ->withQueryString();

        $masterlist = (clone $baseQuery)
            ->where('status', Household::STATUS_APPROVED)
            ->latest('reviewed_at')
            ->paginate(10, ['*'], 'masterlist_page')
            ->withQueryString();

        $counts = [
            'masterlist' => Household::where('barangay_id', $barangay->id)->where('status', Household::STATUS_APPROVED)->count(),
            'pending' => Household::where('barangay_id', $barangay->id)->where('status', Household::STATUS_PENDING)->count(),
            'returned' => Household::where('barangay_id', $barangay->id)->where('status', Household::STATUS_RETURNED)->count(),
        ];

        return view('user.household.index', compact(
            'barangay',
            'submissions',
            'masterlist',
            'counts',
            'search',
            'purokFilter'
        ));
    }

    public function create(Request $request): View
    {
        $barangay = $this->authorizeBarangay($request);
        $configuredPuroks = $barangay->getConfiguredPuroks();
        $vulnerabilityOptions = Household::VULNERABILITY_OPTIONS;
        $relationshipOptions = Household::RELATIONSHIP_OPTIONS;

        return view('user.household.create', compact(
            'barangay',
            'configuredPuroks',
            'vulnerabilityOptions',
            'relationshipOptions'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $barangay = $this->authorizeBarangay($request);
        $validated = $this->validatePayload($request, $barangay);

        $household = DB::transaction(function () use ($request, $barangay, $validated) {
            $address = $validated['complete_address'] ?: $barangay->formatPurokAddress($validated['purok']);

            $household = Household::create([
                'household_code' => $validated['household_code'],
                'barangay_id' => $barangay->id,
                'registered_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
                'household_head_name' => $validated['household_head_name'],
                'purok' => $validated['purok'],
                'contact_number' => $validated['contact_number'],
                'complete_address' => $address,
                'notes' => $validated['notes'] ?? null,
                'status' => Household::STATUS_PENDING,
                'submitted_at' => now(),
                'return_remarks' => null,
            ]);

            $this->syncMembers($household, $validated['members'], $validated['household_head_name'], $validated['contact_number']);

            HouseholdRegistrationReview::create([
                'household_id' => $household->id,
                'reviewed_by' => $request->user()->id,
                'action' => 'submitted',
                'remarks' => 'Household registration submitted as pending.',
            ]);

            $this->logActivity($request, 'household_submitted', "Submitted household {$household->household_code} ({$household->household_head_name}).");

            return $household;
        });

        return redirect()
            ->route('user.household.index')
            ->with('status', "Household {$household->household_code} submitted as PENDING for Admin approval.");
    }

    public function show(Request $request, int $householdId): View
    {
        $barangay = $this->authorizeBarangay($request);
        $household = $this->resolveHousehold($barangay->id, $householdId);

        return view('user.household.show', compact('barangay', 'household'));
    }

    public function edit(Request $request, int $householdId): View
    {
        $barangay = $this->authorizeBarangay($request);
        $household = $this->resolveHousehold($barangay->id, $householdId);
        $configuredPuroks = $barangay->getConfiguredPuroks();
        $vulnerabilityOptions = Household::VULNERABILITY_OPTIONS;
        $relationshipOptions = Household::RELATIONSHIP_OPTIONS;

        return view('user.household.edit', compact(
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
            $wasReturned = $household->status === Household::STATUS_RETURNED;
            $nextStatus = $wasReturned ? Household::STATUS_PENDING : $household->status;
            $address = $validated['complete_address'] ?: $barangay->formatPurokAddress($validated['purok']);

            $household->update([
                'household_code' => $validated['household_code'],
                'updated_by' => $request->user()->id,
                'household_head_name' => $validated['household_head_name'],
                'purok' => $validated['purok'],
                'contact_number' => $validated['contact_number'],
                'complete_address' => $address,
                'notes' => $validated['notes'] ?? null,
                'status' => $nextStatus,
                'resubmitted_at' => $wasReturned ? now() : $household->resubmitted_at,
                'return_remarks' => $wasReturned ? null : $household->return_remarks,
            ]);

            $this->syncMembers($household, $validated['members'], $validated['household_head_name'], $validated['contact_number']);

            if ($wasReturned) {
                HouseholdRegistrationReview::create([
                    'household_id' => $household->id,
                    'reviewed_by' => $request->user()->id,
                    'action' => 'resubmitted',
                    'remarks' => 'Corrected and resubmitted by BHW for Admin review.',
                ]);
                $this->logActivity($request, 'household_resubmitted', "Resubmitted household {$household->household_code}.");
            } else {
                $this->logActivity($request, 'household_updated', "Updated household {$household->household_code}.");
            }
        });

        $msg = $household->status === Household::STATUS_PENDING
            ? "Household {$household->household_code} corrected and resubmitted for Admin review."
            : "Household {$household->household_code} updated successfully.";

        return redirect()->route('user.household.index')->with('status', $msg);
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

            $this->logActivity($request, 'household_deleted', "Deleted household {$code}.");
        });

        return redirect()->route('user.household.index')->with('status', 'Household record deleted.');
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
        ], [
            'household_code.regex' => 'Household number must follow: 10-digit PSGC Barangay Code + EA/Building Serial + 4-digit Household Serial (e.g., 1667140010-EA01-0001).',
            'contact_number.digits' => 'Contact number must be exactly 11 digits.',
            'members.*.sex.in' => 'Sex must be either Male or Female.',
            'members.*.birthdate.after_or_equal' => 'Birthdate cannot be earlier than 1880-01-01.',
            'members.*.relationship.in' => 'Please select a valid relationship option.',
        ]);
    }

    protected function syncMembers(Household $household, array $members, string $headName, string $headContact): void
    {
        $household->members()->delete();

        foreach (array_values($members) as $index => $member) {
            $isHead = $index === 0 || !empty($member['is_household_head']);

            $rawVuln = isset($member['vulnerability']) && is_array($member['vulnerability'])
                ? implode(', ', array_filter($member['vulnerability'], fn ($v) => trim((string) $v) !== ''))
                : ($member['vulnerability'] ?? '');

            $vuln = trim((string) $rawVuln) !== '' ? trim((string) $rawVuln) : 'None';
            $healthConcern = isset($member['health_concern']) && trim((string) $member['health_concern']) !== ''
                ? trim((string) $member['health_concern'])
                : 'N/A';

            HouseholdMember::create([
                'household_id' => $household->id,
                'name' => $index === 0 ? $headName : $member['name'],
                'birthdate' => $member['birthdate'],
                'sex' => $member['sex'],
                'relationship' => $index === 0 ? 'Household Head' : $member['relationship'],
                'contact_number' => $member['contact_number'] ?: $headContact,
                'emergency_contact_name' => $member['emergency_contact_name'] ?: $headName,
                'vulnerability' => $vuln,
                'health_concern' => $healthConcern,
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