@php
    $isEdit = isset($household);
    $minDate = '1880-01-01';
    $maxDate = now()->toDateString();
    $existingMembers = old('members');

    if (!$existingMembers) {
        if ($isEdit && $household->members->isNotEmpty()) {
            $existingMembers = $household->members->map(function ($m) {
                return [
                    'name' => $m->name,
                    'sex' => $m->sex,
                    'birthdate' => optional($m->birthdate)->format('Y-m-d'),
                    'relationship' => $m->relationship,
                    'contact_number' => $m->contact_number,
                    'emergency_contact_name' => $m->emergency_contact_name,
                    'vulnerability' => $m->vulnerability ? array_map('trim', explode(',', $m->vulnerability)) : [],
                    'health_concern' => $m->health_concern,
                    'is_household_head' => $m->is_household_head,
                ];
            })->toArray();
        } else {
            $existingMembers = [[
                'name' => '',
                'sex' => '',
                'birthdate' => '',
                'relationship' => 'Household Head',
                'contact_number' => '',
                'emergency_contact_name' => '',
                'vulnerability' => [],
                'health_concern' => '',
                'is_household_head' => true,
            ]];
        }
    }
@endphp

@if ($errors->any())
    <div class="hh-alert hh-alert-danger" role="alert" aria-live="assertive">
        <strong>Please review the validation errors below:</strong>
        <ul style="margin:0.35rem 0 0 1.25rem;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div id="hhLiveAnnouncer" aria-live="polite" style="position:absolute;left:-9999px;"></div>

<form
    id="householdForm"
    method="POST"
    action="{{ $formAction }}"
    data-barangay-name="{{ $barangay->name }}"
    data-barangay-address="{{ $barangay->address }}"
    data-vulnerabilities="{{ json_encode($vulnerabilityOptions) }}"
    data-relationships="{{ json_encode($relationshipOptions) }}"
    novalidate
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <section class="hh-card" aria-labelledby="hhDetailsHeading">
        <h2 id="hhDetailsHeading" class="hh-card-title">Household Details ({{ $barangay->name }})</h2>

        <div class="hh-grid-2">
            <div class="hh-field">
                <label class="hh-label" for="household_code">Household Number <span class="hh-required">*</span></label>
                <input
                    type="text"
                    id="household_code"
                    name="household_code"
                    class="hh-input"
                    value="{{ old('household_code', $household->household_code ?? ($barangay->code . '-EA01-0001')) }}"
                    required
                >
                <span class="hh-help">10-digit PSGC Barangay Code + EA/Building Serial + 4-digit Household Serial (e.g., {{ $barangay->code }}-EA01-0001).</span>
            </div>

            <div class="hh-field">
                <label class="hh-label" for="household_head_name">Family Head Full Name <span class="hh-required">*</span></label>
                <input
                    type="text"
                    id="household_head_name"
                    name="household_head_name"
                    class="hh-input"
                    value="{{ old('household_head_name', $household->household_head_name ?? '') }}"
                    required
                >
            </div>
        </div>

        <div class="hh-grid-2">
            <div class="hh-field">
                <label class="hh-label" for="purok">Purok <span class="hh-required">*</span></label>
                <select id="purok" name="purok" class="hh-select" required>
                    <option value="">Select Purok</option>
                    @foreach ($configuredPuroks as $purokOption)
                        <option value="{{ $purokOption }}" @selected(old('purok', $household->purok ?? '') === $purokOption)>
                            {{ $purokOption }}
                        </option>
                    @endforeach
                </select>
                <span class="hh-help">Options come from Barangay Settings ({{ count($configuredPuroks) }} puroks configured).</span>
            </div>

            <div class="hh-field">
                <label class="hh-label" for="contact_number">Contact Number (11 digits) <span class="hh-required">*</span></label>
                <input
                    type="text"
                    id="contact_number"
                    name="contact_number"
                    class="hh-input"
                    maxlength="11"
                    inputmode="numeric"
                    value="{{ old('contact_number', $household->contact_number ?? '') }}"
                    required
                >
            </div>
        </div>

        <div class="hh-field">
            <label class="hh-label" for="complete_address">Complete Address <span class="hh-required">*</span></label>
            <input
                type="text"
                id="complete_address"
                name="complete_address"
                class="hh-input"
                value="{{ old('complete_address', $household->complete_address ?? '') }}"
                required
            >
            <span class="hh-help">Auto-fills when Purok is selected (e.g., Purok 1, {{ $barangay->name }}, {{ $barangay->address }}).</span>
        </div>

        <div class="hh-field" style="margin-bottom:0;">
            <label class="hh-label" for="notes">Additional Notes</label>
            <textarea id="notes" name="notes" rows="2" class="hh-textarea">{{ old('notes', $household->notes ?? '') }}</textarea>
        </div>
    </section>

    <section class="hh-card" aria-labelledby="hhMembersHeading">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.85rem;border-bottom:1px solid var(--hh-border-subtle);padding-bottom:0.45rem;">
            <h2 id="hhMembersHeading" class="hh-card-title" style="margin:0;border:none;padding:0;">Family Members</h2>
            <button type="button" id="addMemberBtn" class="hh-btn hh-btn-secondary">+ Add Member</button>
        </div>

        <div id="membersContainer">
            @foreach ($existingMembers as $idx => $member)
                @php
                    $isHead = $idx === 0 || !empty($member['is_household_head']);
                    $selectedVulns = is_array($member['vulnerability'] ?? null) ? $member['vulnerability'] : [];
                @endphp
                <section
                    class="hh-member-card"
                    data-member-index="{{ $idx }}"
                    aria-label="{{ $isHead ? 'Family Member 1 (Household Head)' : 'Family Member ' . ($idx + 1) }}"
                >
                    <div class="hh-member-header">
                        <h3 style="margin:0;font-size:0.95rem;font-weight:700;">
                            {{ $isHead ? 'Member #1 — Household Head (Auto-Filled)' : 'Member #' . ($idx + 1) }}
                        </h3>
                        @if ($idx > 0)
                            <button type="button" class="hh-btn hh-btn-danger js-remove-member" onclick="this.closest('.hh-member-card').remove()">Remove</button>
                        @else
                            <input type="hidden" name="members[0][is_household_head]" value="1">
                        @endif
                    </div>

                    <div class="hh-grid-3">
                        <div class="hh-field">
                            <label class="hh-label" for="member_{{ $idx }}_name">Full Name <span class="hh-required">*</span></label>
                            <input type="text" id="member_{{ $idx }}_name" name="members[{{ $idx }}][name]" class="hh-input js-member-name" value="{{ $member['name'] ?? '' }}" @if($isHead) readonly @endif required>
                        </div>

                        <div class="hh-field">
                            <label class="hh-label" for="member_{{ $idx }}_sex">Sex <span class="hh-required">*</span></label>
                            <select id="member_{{ $idx }}_sex" name="members[{{ $idx }}][sex]" class="hh-select" required>
                                <option value="">Select Sex</option>
                                <option value="Male" @selected(($member['sex'] ?? '') === 'Male')>Male</option>
                                <option value="Female" @selected(($member['sex'] ?? '') === 'Female')>Female</option>
                            </select>
                        </div>

                        <div class="hh-field">
                            <label class="hh-label" for="member_{{ $idx }}_birthdate">Birthdate <span class="hh-required">*</span></label>
                            <input type="date" id="member_{{ $idx }}_birthdate" name="members[{{ $idx }}][birthdate]" class="hh-input" min="{{ $minDate }}" max="{{ $maxDate }}" value="{{ $member['birthdate'] ?? '' }}" required>
                            <span class="hh-help">Year range: 1880 to present</span>
                        </div>
                    </div>

                    <div class="hh-grid-3">
                        <div class="hh-field">
                            <label class="hh-label" for="member_{{ $idx }}_relationship">Relationship to Head <span class="hh-required">*</span></label>
                            @if ($isHead)
                                <input type="hidden" name="members[0][relationship]" value="Household Head">
                                <input type="text" id="member_0_relationship" class="hh-input" value="Household Head" readonly>
                            @else
                                <select id="member_{{ $idx }}_relationship" name="members[{{ $idx }}][relationship]" class="hh-select" required>
                                    <option value="">Select Relationship</option>
                                    @foreach ($relationshipOptions as $relOption)
                                        @if ($relOption !== 'Household Head')
                                            <option value="{{ $relOption }}" @selected(($member['relationship'] ?? '') === $relOption)>{{ $relOption }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div class="hh-field">
                            <label class="hh-label" for="member_{{ $idx }}_contact">Contact Number</label>
                            <input type="text" id="member_{{ $idx }}_contact" name="members[{{ $idx }}][contact_number]" class="hh-input js-member-contact" maxlength="11" value="{{ $member['contact_number'] ?? '' }}">
                        </div>

                        <div class="hh-field">
                            <label class="hh-label" for="member_{{ $idx }}_emergency">Contact Person</label>
                            <input type="text" id="member_{{ $idx }}_emergency" name="members[{{ $idx }}][emergency_contact_name]" class="hh-input js-member-emergency" value="{{ $member['emergency_contact_name'] ?? '' }}">
                        </div>
                    </div>

                    <div class="hh-field">
                        <span class="hh-label">Vulnerabilities</span>
                        <div class="hh-vuln-grid">
                            @foreach ($vulnerabilityOptions as $vIdx => $vuln)
                                @php $cbId = "member_{$idx}_vuln_{$vIdx}"; @endphp
                                <label class="hh-vuln-item" for="{{ $cbId }}">
                                    <input type="checkbox" id="{{ $cbId }}" name="members[{{ $idx }}][vulnerability][]" value="{{ $vuln }}" @checked(in_array($vuln, $selectedVulns, true))>
                                    <span>{{ $vuln }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="hh-field" style="margin-bottom:0;">
                        <label class="hh-label" for="member_{{ $idx }}_health">Health Concern / Medical Notes</label>
                        <input type="text" id="member_{{ $idx }}_health" name="members[{{ $idx }}][health_concern]" class="hh-input" value="{{ $member['health_concern'] ?? '' }}">
                    </div>
                </section>
            @endforeach
        </div>
    </section>

    <div class="hh-actions">
        <button type="submit" class="hh-btn hh-btn-primary">{{ $submitLabel }}</button>
        <a href="{{ $cancelUrl }}" class="hh-btn hh-btn-secondary">Cancel</a>
    </div>
</form>