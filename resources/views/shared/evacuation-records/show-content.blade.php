@php
    $isAdmin      = auth()->user()->role === 'admin';
    $routeBase    = $isAdmin ? 'admin.evacuation-records' : 'user.evacuee.records';
    $indexUrl     = $isAdmin ? route('admin.evacuation-records.index') : route('user.evacuee.monitoring');
    $hasValidDate = $record->evacuated_at && $record->evacuated_at->year > 0;
    $isEditMode   = request()->boolean('edit');
    $presentCount = $record->members->where('is_present', true)->count();
    $totalMembers = $record->members->count();
@endphp

<div class="evac-page">

    <div class="evac-page-heading">
        <a href="{{ $indexUrl }}" class="back-link">
            <i class="fa-solid fa-arrow-left"></i>
            Back to Evacuation Records
        </a>

        <h2>{{ $isEditMode ? 'Edit Evacuation Record' : 'Evacuation Record Details' }}</h2>
        <p>Household: <strong>{{ $record->household->household_head_name }}</strong> ({{ $record->household->household_code }})</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Please correct the following errors:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!$isEditMode)
        {{-- ================= CLEAN VIEW MODE ================= --}}

        <section class="evac-panel">

            <div class="evac-panel-header">
                <div>
                    <h2>Household & Evacuation Summary</h2>
                    <p>Record #{{ $record->id }}</p>
                </div>

                <span class="status-badge
                    {{ $record->status === 'Evacuated' ? 'status-green' : '' }}
                    {{ $record->status === 'For Monitoring' ? 'status-orange' : '' }}
                    {{ $record->status === 'Transferred' ? 'status-blue' : '' }}
                    {{ $record->status === 'Returned Home' ? 'status-gray' : '' }}">
                    {{ $record->status }}
                </span>
            </div>

            <div class="detail-grid">

                <div>
                    <span>Household Head</span>
                    <strong>{{ $record->household->household_head_name }}</strong>
                </div>

                <div>
                    <span>Purok & Address</span>
                    <strong>{{ $record->household->purok }} — {{ $record->household->complete_address }}</strong>
                </div>

                <div>
                    <span>Disaster / Event</span>
                    <strong>{{ $record->disasterEvent->event_name ?? '—' }}</strong>
                </div>

                <div>
                    <span>Evacuation Center</span>
                    <strong>{{ $record->evacuationCenter->center_name ?? '—' }}</strong>
                </div>

                <div>
                    <span>Evacuated At</span>
                    <strong>{{ $hasValidDate ? $record->evacuated_at->format('M d, Y h:i A') : 'Not set' }}</strong>
                </div>

                <div>
                    <span>Head Present / Representative</span>
                    <strong>
                        {{ $record->household_head_present ? 'Head Present' : ($record->representative_name ?: 'Representative Not Set') }}
                    </strong>
                </div>

                <div>
                    <span>Emergency Contact</span>
                    <strong>{{ $record->emergency_contact ?: '—' }}</strong>
                </div>

                <div>
                    <span>Recorded By</span>
                    <strong>{{ $record->recorder->name ?? 'Unknown' }}</strong>
                </div>

                <div>
                    <span>Last Updated By</span>
                    <strong>{{ $record->updater->name ?? 'No updates yet' }}</strong>
                </div>

            </div>

            @if($record->notes)
                <div style="margin-top:0.85rem; padding:0.65rem 0.8rem; background:var(--ev-surface-soft); border:1px solid var(--ev-border); border-radius:0.45rem;">
                    <span style="display:block; font-size:0.75rem; font-weight:600; color:var(--ev-muted); margin-bottom:0.2rem;">Additional Notes</span>
                    <p class="record-notes">{{ $record->notes }}</p>
                </div>
            @endif

        </section>

        {{-- EVACUEE MEMBERS TABLE --}}

        <section class="evac-panel">

            <div class="evac-panel-header">
                <div>
                    <h2>Evacuee Members</h2>
                    <p>Individual household attendance during evacuation.</p>
                </div>

                <span class="member-count">
                    {{ $presentCount }} / {{ $totalMembers }} Present
                </span>
            </div>

            <div class="evac-table-wrapper">

                <table class="evac-table">

                    <thead>
                        <tr>
                            <th>Member Name</th>
                            <th>Relationship</th>
                            <th>Role</th>
                            <th>Vulnerability</th>
                            <th>Health Concern</th>
                            <th>Attendance</th>
                            <th>Absence Reason</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($record->members as $member)
                            <tr>
                                <td><strong>{{ $member->member_name ?: ($member->householdMember->name ?? '—') }}</strong></td>
                                <td>{{ $member->relationship ?: '—' }}</td>
                                <td>{{ $member->is_household_head ? 'Household Head' : 'Member' }}</td>
                                <td>{{ $member->vulnerability ?: 'None' }}</td>
                                <td>{{ $member->health_concern ?: 'None' }}</td>
                                <td>
                                    @if ($member->is_present)
                                        <span class="status-badge status-green">Present</span>
                                    @else
                                        <span class="status-badge status-gray">Absent</span>
                                    @endif
                                </td>
                                <td>{{ $member->is_present ? '—' : ($member->absence_reason ?: '—') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-state">No member attendance recorded.</td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>

        {{-- MOVEMENT HISTORY --}}

        <section class="evac-panel">

            <div class="evac-panel-header">
                <div>
                    <h2>Movement History</h2>
                    <p>Timeline of transfers and status changes.</p>
                </div>
            </div>

            @forelse($record->movements as $movement)
                <div class="movement-history-item">

                    <div class="movement-history-icon">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>

                    <div>
                        <strong>{{ $movement->movement_type }}</strong>

                        <p>
                            {{ $movement->previous_status ?? 'New record' }}
                            →
                            {{ $movement->new_status ?? '—' }}
                        </p>

                        <small>
                            {{ $movement->performer->name ?? 'Unknown' }}
                            ·
                            {{ $movement->movement_at ? $movement->movement_at->format('M d, Y h:i A') : '—' }}
                        </small>

                        @if ($movement->remarks)
                            <p>{{ $movement->remarks }}</p>
                        @endif
                    </div>

                </div>
            @empty
                <p style="margin:0; font-size:0.84rem; color:var(--ev-muted);">No movement history available.</p>
            @endforelse

        </section>

    @else
        {{-- ================= DEDICATED EDIT MODE ================= --}}

        <section class="evac-panel" id="update-record">

            <div class="evac-panel-header">
                <div>
                    <h2>Edit Evacuation Record</h2>
                    <p>Update evacuation details, center transfer, or member attendance.</p>
                </div>
            </div>

            <form method="POST" action="{{ route($routeBase . '.update', $record->id) }}">

                @csrf
                @method('PUT')

                <input type="hidden" name="household_id" value="{{ $record->household_id }}">

                <div class="evac-form-grid">

                    <div class="form-group">
                        <label for="edit_event">Disaster / Event</label>
                        <select name="disaster_event_id" id="edit_event" required>
                            @foreach ($events as $event)
                                <option value="{{ $event->id }}" @selected($record->disaster_event_id == $event->id)>
                                    {{ $event->event_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_center">Evacuation Center</label>
                        <select name="evacuation_center_id" id="edit_center" required>
                            @foreach ($centers as $center)
                                <option value="{{ $center->id }}" @selected($record->evacuation_center_id == $center->id)>
                                    {{ $center->center_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_evacuated_at">Date and Time</label>
                        <input type="datetime-local" name="evacuated_at" id="edit_evacuated_at"
                            value="{{ $hasValidDate ? $record->evacuated_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i') }}"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="edit_status">Evacuation Status</label>
                        <select name="status" id="edit_status" required>
                            @foreach (['Evacuated', 'For Monitoring', 'Transferred', 'Returned Home'] as $status)
                                <option value="{{ $status }}" @selected($record->status === $status)>
                                    {{ $status }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_emergency_contact">Emergency Contact</label>
                        <input type="text" name="emergency_contact" id="edit_emergency_contact"
                            value="{{ $record->emergency_contact }}">
                    </div>

                    <div class="form-group">
                        <label for="representative_member_id">Household Representative</label>
                        <select name="representative_member_id" id="representative_member_id">
                            <option value="">Select representative (if head absent)</option>
                            @foreach ($record->members as $member)
                                <option value="{{ $member->household_member_id }}"
                                    @selected($record->representative_name === $member->member_name)>
                                    {{ $member->member_name }} ({{ $member->relationship }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group full">
                        <label class="check-label">
                            <input type="hidden" name="household_head_present" value="0">
                            <input type="checkbox" name="household_head_present" value="1"
                                @checked($record->household_head_present)>
                            Household head is present
                        </label>
                    </div>

                    <div class="form-group full">
                        <label>Members Present During Evacuation</label>
                        <div class="edit-members-grid">
                            @foreach ($record->members as $member)
                                <label class="member-checkbox">
                                    <input type="checkbox" name="present_member_ids[]"
                                        value="{{ $member->household_member_id }}" @checked($member->is_present)>
                                    <span>
                                        <strong>{{ $member->member_name }}</strong>
                                        <small>{{ $member->relationship }}</small>
                                    </span>
                                </label>

                                @if (!$member->is_present)
                                    <input type="hidden" name="absence_reasons[{{ $member->household_member_id }}]"
                                        value="{{ $member->absence_reason }}">
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_notes">Notes</label>
                        <textarea name="notes" id="edit_notes" rows="2">{{ $record->notes }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="movement_remarks">Movement / Update Remarks</label>
                        <textarea name="movement_remarks" id="movement_remarks" rows="2"
                            placeholder="Explain transfer or status change"></textarea>
                    </div>

                </div>

                <div class="evac-form-actions">
                    <a href="{{ $indexUrl }}" class="evac-secondary-btn">Cancel</a>
                    <button type="submit" class="evac-primary-btn">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save Changes
                    </button>
                </div>

            </form>

        </section>
    @endif

</div>