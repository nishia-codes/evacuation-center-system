@extends('admin.layout')

@section('title', 'Settings')
@section('page-heading', 'Settings')
@section('page-subtitle', ($barangay->barangay_name ?? 'Barangay') . ' Barangay - Control Panel')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-settings.css') }}">
@endpush

@section('content')
<div class="set-wrap" id="adminSettingsApp" data-active-tab="{{ $activeTab }}">

    @if(session('status'))
        <div class="set-alert is-success" role="status">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="set-alert is-error" role="alert">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- TAB BAR --}}
    <nav class="set-tabs" aria-label="Settings sections" role="tablist">
        <button type="button"
                role="tab"
                id="tab-account"
                data-tab="account"
                aria-selected="{{ $activeTab === 'account' ? 'true' : 'false' }}"
                class="set-tab {{ $activeTab === 'account' ? 'is-active' : '' }}">
            Account Settings
        </button>

        <button type="button"
                role="tab"
                id="tab-system"
                data-tab="system"
                aria-selected="{{ $activeTab === 'system' ? 'true' : 'false' }}"
                class="set-tab {{ $activeTab === 'system' ? 'is-active' : '' }}">
            System Settings
        </button>

        <button type="button"
                role="tab"
                id="tab-barangay"
                data-tab="barangay"
                aria-selected="{{ $activeTab === 'barangay' ? 'true' : 'false' }}"
                class="set-tab {{ $activeTab === 'barangay' ? 'is-active' : '' }}">
            Barangay Information
        </button>

        <button type="button"
                role="tab"
                id="tab-purok"
                data-tab="purok"
                aria-selected="{{ $activeTab === 'purok' ? 'true' : 'false' }}"
                class="set-tab {{ $activeTab === 'purok' ? 'is-active' : '' }}">
            Purok Configuration
        </button>
    </nav>

    {{-- TAB 1: ACCOUNT SETTINGS --}}
    <section id="panel-account"
             role="tabpanel"
             aria-labelledby="tab-account"
             class="set-card {{ $activeTab === 'account' ? 'is-visible' : '' }}">
        <header class="set-card-head">
            <h2>Admin Account Credentials</h2>
            <p>Manage your personal administrator login parameters and basic public directory details.</p>
        </header>

        <form method="POST" action="{{ route('admin.settings.account.update') }}">
            @csrf
            @method('PUT')

            <div class="set-account-layout">
                <div class="set-avatar-col">
                    <span class="set-field-label">PROFILE PHOTO</span>
                    @php
                        $parts = preg_split('/\s+/', trim($user->name ?? 'AD'));
                        $initials = strtoupper(substr($parts[0] ?? 'A', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'D'), 0, 1));
                    @endphp
                    <div class="set-avatar-circle" aria-hidden="true">{{ $initials }}</div>
                    <small>JPG or PNG image</small>
                </div>

                <div class="set-fields-col">
                    <div class="set-grid-2">
                        <div class="set-field">
                            <label for="acc_name">FULL NAME</label>
                            <input type="text" id="acc_name" name="name" value="{{ old('name', $user->name) }}" required>
                        </div>

                        <div class="set-field">
                            <label for="acc_position">POSITION</label>
                            <input type="text"
                                   id="acc_position"
                                   value="{{ $user->position ?? ucfirst((string) $user->role) }}"
                                   readonly>
                        </div>

                        <div class="set-field">
                            <label for="acc_username">USERNAME</label>
                            <input type="text"
                                   id="acc_username"
                                   name="username"
                                   value="{{ old('username', $user->username ?? '') }}">
                        </div>

                        <div class="set-field">
                            <label for="acc_email">EMAIL ADDRESS</label>
                            <input type="email"
                                   id="acc_email"
                                   name="email"
                                   value="{{ old('email', $user->email) }}"
                                   required>
                        </div>

                        <div class="set-field">
                            <label for="acc_contact">CONTACT NUMBER</label>
                            <input type="text"
                                   id="acc_contact"
                                   name="contact_number"
                                   value="{{ old('contact_number', $user->contact_number ?? '') }}">
                        </div>

                        <div class="set-field">
                            <label for="acc_status">ACCOUNT STATUS</label>
                            <input type="text"
                                   id="acc_status"
                                   value="{{ ucfirst((string) ($user->status ?? 'Active')) }} Administrator"
                                   readonly>
                        </div>
                    </div>

                    <div class="set-subhead">Security &amp; Password</div>
                    <div class="set-grid-3">
                        <div class="set-field">
                            <label for="current_password">CURRENT PASSWORD</label>
                            <input type="password"
                                   id="current_password"
                                   name="current_password"
                                   placeholder="Current password"
                                   autocomplete="current-password">
                        </div>

                        <div class="set-field">
                            <label for="new_password">NEW PASSWORD</label>
                            <input type="password"
                                   id="new_password"
                                   name="password"
                                   placeholder="Min. 8 characters"
                                   autocomplete="new-password">
                        </div>

                        <div class="set-field">
                            <label for="password_confirmation">CONFIRM NEW PASSWORD</label>
                            <input type="password"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   placeholder="Repeat new password"
                                   autocomplete="new-password">
                        </div>
                    </div>

                    <div class="set-actions-right">
                        <a href="{{ route('admin.settings', ['tab' => 'account']) }}" class="set-btn-link">Cancel</a>
                        <button type="submit" class="set-btn-primary">Save Changes</button>
                    </div>
                </div>
            </div>
        </form>
    </section>

    {{-- TAB 2: SYSTEM SETTINGS --}}
    <section id="panel-system"
             role="tabpanel"
             aria-labelledby="tab-system"
             class="set-card {{ $activeTab === 'system' ? 'is-visible' : '' }}">
        <header class="set-card-head">
            <h2>System Configuration</h2>
            <p>Modify local environment rules, localization setups, default list densities, and primary visual labels.</p>
        </header>

        <form method="POST" action="{{ route('admin.settings.system.update') }}" id="systemSettingsForm">
            @csrf
            @method('PUT')

            <div class="set-grid-2">
                <div class="set-field">
                    <label for="sys_display_name">SYSTEM DISPLAY NAME</label>
                    <input type="text"
                           id="sys_display_name"
                           name="system_display_name"
                           value="{{ old('system_display_name', $systemSettings['system_display_name']) }}"
                           required>
                </div>

                <div class="set-field">
                    <label for="sys_language">LANGUAGE</label>
                    <select id="sys_language" name="language">
                        @foreach(['English (Philippines)', 'Tagalog / Filipino', 'Surigaonon'] as $lang)
                            <option value="{{ $lang }}" @selected(old('language', $systemSettings['language']) === $lang)>{{ $lang }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="set-field">
                    <label for="sys_date_format">DATE FORMAT</label>
                    <select id="sys_date_format" name="date_format">
                        @foreach(['MMM DD, YYYY', 'YYYY-MM-DD', 'MM/DD/YYYY'] as $df)
                            <option value="{{ $df }}" @selected(old('date_format', $systemSettings['date_format']) === $df)>{{ $df }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="set-field">
                    <label for="sys_time_format">TIME FORMAT</label>
                    <select id="sys_time_format" name="time_format">
                        @foreach(['12-Hour (AM/PM)', '24-Hour'] as $tf)
                            <option value="{{ $tf }}" @selected(old('time_format', $systemSettings['time_format']) === $tf)>{{ $tf }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="set-field">
                    <label for="sys_timezone">DEFAULT TIMEZONE</label>
                    <select id="sys_timezone" name="default_timezone">
                        <option value="Asia/Manila (GMT+8)" selected>Asia/Manila (GMT+8)</option>
                    </select>
                </div>

                <div class="set-field">
                    <label for="sys_density">DEFAULT TABLE ROW DENSITY</label>
                    <select id="sys_density" name="table_row_density">
                        @foreach(['10 rows per page', '15 rows per page', '25 rows per page', '50 rows per page'] as $dens)
                            <option value="{{ $dens }}" @selected(old('table_row_density', $systemSettings['table_row_density']) === $dens)>{{ $dens }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="set-field">
                    <label for="sys_retention">AUDIT LOG RETENTION</label>
                    <select id="sys_retention" name="audit_log_retention">
                        @foreach(['30 Days', '90 Days', '180 Days', '365 Days'] as $ret)
                            <option value="{{ $ret }}" @selected(old('audit_log_retention', $systemSettings['audit_log_retention']) === $ret)>{{ $ret }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="set-field">
                    <label for="sys_sound">NOTIFICATION SOUND</label>
                    <select id="sys_sound" name="notification_sound">
                        @foreach(['Enabled (Standard Chime)', 'Silent / Visual Only'] as $snd)
                            <option value="{{ $snd }}" @selected(old('notification_sound', $systemSettings['notification_sound']) === $snd)>{{ $snd }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="set-backup-bar">
                <div>
                    <strong>Database Backups &amp; Sync</strong>
                    <p>
                        @if($latestBackupAt)
                            Last manual backup checkpoint recorded on {{ $latestBackupAt }}.
                        @else
                            Database records are stored live in MySQL ({{ config('database.connections.mysql.database', 'evacuation_center') }}).
                        @endif
                    </p>
                </div>

                <button type="submit"
                        form="manualBackupForm"
                        class="set-btn-soft">
                    <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                    Manual Backup Now
                </button>
            </div>

            <div class="set-actions-between">
                <button type="submit" name="restore_defaults" value="1" class="set-btn-danger-link">
                    Restore Defaults
                </button>
                <button type="submit" class="set-btn-primary">Save Changes</button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.settings.system.backup') }}" id="manualBackupForm">
            @csrf
        </form>
    </section>

    {{-- TAB 3: BARANGAY INFORMATION --}}
    <section id="panel-barangay"
             role="tabpanel"
             aria-labelledby="tab-barangay"
             class="set-card {{ $activeTab === 'barangay' ? 'is-visible' : '' }}">
        <header class="set-card-head">
            <h2>Barangay Jurisdiction Identity</h2>
            <p>Official geographical location parameters registered by Superadmin, plus current barangay leadership and directory details.</p>
        </header>

        @php
            $cachedMeta = \Illuminate\Support\Facades\Cache::get("barangay_{$barangay->id}_info_meta", []);
            $brgyNameVal = $barangay->barangay_name ?? ($barangay->name ?? '');
            $muniVal = $barangay->municipality ?? 'Placer';
            $provVal = $barangay->province ?? 'Surigao del Norte';
            $hallVal = $barangay->hall_address ?? ($barangay->address ?? ($cachedMeta['hall_address'] ?? ''));
            $contactVal = $barangay->contact_number ?? ($barangay->phone ?? ($cachedMeta['contact_number'] ?? ''));
            $zipVal = $barangay->zip_code ?? ($barangay->postal_code ?? ($cachedMeta['zip_code'] ?? '8407'));
            $emailVal = $barangay->official_email ?? ($barangay->email ?? ($cachedMeta['official_email'] ?? ''));
            $captainVal = $barangay->barangay_captain ?? ($barangay->captain_name ?? ($cachedMeta['barangay_captain'] ?? ''));
            $latVal = $barangay->latitude_bounds ?? ($barangay->latitude ?? ($cachedMeta['latitude_bounds'] ?? ''));
            $lngVal = $barangay->longitude_bounds ?? ($barangay->longitude ?? ($cachedMeta['longitude_bounds'] ?? ''));
            $popVal = $barangay->estimated_population ?? ($barangay->population ?? ($cachedMeta['estimated_population'] ?? ''));
        @endphp

        <form method="POST" action="{{ route('admin.settings.barangay.update') }}">
            @csrf
            @method('PUT')

            <div class="set-grid-3">
                <div class="set-field">
                    <label for="brgy_name">BARANGAY NAME</label>
                    <input type="text" id="brgy_name" name="barangay_name" value="{{ old('barangay_name', $brgyNameVal) }}" required>
                </div>

                <div class="set-field">
                    <label for="brgy_muni">MUNICIPALITY</label>
                    <input type="text" id="brgy_muni" name="municipality" value="{{ old('municipality', $muniVal) }}" required>
                </div>

                <div class="set-field">
                    <label for="brgy_prov">PROVINCE</label>
                    <input type="text" id="brgy_prov" name="province" value="{{ old('province', $provVal) }}" required>
                </div>

                <div class="set-field">
                    <label for="brgy_hall">BARANGAY HALL ADDRESS</label>
                    <input type="text" id="brgy_hall" name="hall_address" value="{{ old('hall_address', $hallVal) }}">
                </div>

                <div class="set-field">
                    <label for="brgy_contact">CONTACT NUMBER</label>
                    <input type="text" id="brgy_contact" name="contact_number" value="{{ old('contact_number', $contactVal) }}">
                </div>

                <div class="set-field">
                    <label for="brgy_zip">ZIP CODE</label>
                    <input type="text" id="brgy_zip" name="zip_code" value="{{ old('zip_code', $zipVal) }}">
                </div>

                <div class="set-field">
                    <label for="brgy_email">OFFICIAL EMAIL ADDRESS</label>
                    <input type="email" id="brgy_email" name="official_email" value="{{ old('official_email', $emailVal) }}">
                </div>

                <div class="set-field set-span-2">
                    <label for="brgy_captain">BARANGAY CAPTAIN / CHAIRMAN</label>
                    <input type="text"
                           id="brgy_captain"
                           name="barangay_captain"
                           placeholder="Enter current Punong Barangay / Barangay Captain"
                           value="{{ old('barangay_captain', $captainVal) }}">
                </div>
            </div>

            <div class="set-subhead">Map Geolocation / Demographics</div>
            <div class="set-grid-3">
                <div class="set-field">
                    <label for="brgy_lat">LATITUDE BOUNDS</label>
                    <input type="text" id="brgy_lat" name="latitude_bounds" value="{{ old('latitude_bounds', $latVal) }}">
                </div>

                <div class="set-field">
                    <label for="brgy_lng">LONGITUDE BOUNDS</label>
                    <input type="text" id="brgy_lng" name="longitude_bounds" value="{{ old('longitude_bounds', $lngVal) }}">
                </div>

                <div class="set-field">
                    <label for="brgy_pop">ESTIMATED POPULATION</label>
                    <input type="text" id="brgy_pop" name="estimated_population" value="{{ old('estimated_population', $popVal) }}">
                </div>
            </div>

            <div class="set-actions-right">
                <a href="{{ route('admin.settings', ['tab' => 'barangay']) }}" class="set-btn-link">Discard</a>
                <button type="submit" class="set-btn-primary">Save Changes</button>
            </div>
        </form>
    </section>

    {{-- TAB 4: PUROK CONFIGURATION --}}
    <section id="panel-purok"
             role="tabpanel"
             aria-labelledby="tab-purok"
             class="set-card {{ $activeTab === 'purok' ? 'is-visible' : '' }}">
        <header class="set-card-head set-card-head-flex">
            <div>
                <h2>Purok Jurisdictions</h2>
                <p>Manage local zone boundaries (Puroks) for {{ $barangay->barangay_name ?? 'this barangay' }}. Registered population comes automatically from approved household records.</p>
            </div>
            <button type="button" class="set-btn-soft" id="addPurokBtn">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                Add Purok
            </button>
        </header>

        <form method="POST" action="{{ route('admin.settings.puroks.update') }}" id="purokConfigForm">
            @csrf
            @method('PUT')

            <div class="set-purok-list" id="purokRowsContainer">
                @foreach($purokConfigs as $index => $purok)
                    <div class="set-purok-card" data-purok-index="{{ $index }}">
                        <div class="set-purok-top">
                            <span class="set-purok-badge">{{ $purok['number'] }}</span>
                            <strong>{{ $purok['key'] }}</strong>
                            <span class="set-zone-pill">Active Zone</span>
                        </div>

                        <div class="set-purok-grid">
                            <div class="set-field">
                                <label>PUROK DISPLAY TITLE</label>
                                <input type="hidden" name="puroks[{{ $index }}][key]" value="{{ $purok['key'] }}">
                                <input type="text"
                                       name="puroks[{{ $index }}][title]"
                                       class="js-purok-title"
                                       value="{{ $purok['title'] }}"
                                       readonly
                                       required>
                            </div>

                            <div class="set-field">
                                <label>ASSIGNED PUROK LEADER</label>
                                <input type="text"
                                       name="puroks[{{ $index }}][leader]"
                                       class="js-purok-leader"
                                       value="{{ $purok['leader'] }}"
                                       readonly>
                            </div>

                            <div class="set-field">
                                <label>REGISTERED POPULATION</label>
                                <input type="text"
                                       value="{{ $purok['registered_population'] > 0 ? number_format($purok['registered_population']) : '—' }}"
                                       readonly>
                            </div>

                            <div class="set-purok-btns">
                                <button type="button" class="set-btn-edit js-edit-purok">Edit</button>
                                <button type="button"
                                        class="set-btn-remove js-remove-purok"
                                        @if(count($purokConfigs) <= 1) disabled @endif>
                                    Remove
                                </button>
                                <button type="submit" class="set-btn-save js-save-purok" disabled>Save Changes</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="set-purok-footer-note">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <span>Adding, editing, or removing Purok designations updates matching dropdown options inside Household Registration and Evacuation monitoring after saving.</span>
            </div>
        </form>
    </section>

</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-settings.js') }}" defer></script>
@endpush