@extends('superadmin.layouts.app')

@section('title', 'Barangay Management')
@section('page-title', 'Barangay Management')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/barangay-management.css') }}">
@endpush

@section('content')
@php
    $barangays = $barangays ?? [];
    $activeCount = $activeCount ?? collect($barangays)->where('status', 'active')->count();
    $inactiveCount = $inactiveCount ?? collect($barangays)->where('status', 'inactive')->count();
@endphp

<div class="bm-page">

    <div class="bm-heading">
        <div>
            <h1>Barangay Management</h1>
            <p>View and manage barangays registered under the municipality.</p>
        </div>

        <a href="{{ route('superadmin.register-barangay') }}" class="bm-btn bm-primary">
            <i class="fa-solid fa-plus"></i>
            Register Barangay
        </a>
    </div>

    {{-- SERVER FEEDBACK --}}
    @if(session('success'))
        <div class="bm-server-message bm-success-message" role="alert">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bm-server-message bm-error-message" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bm-server-message bm-error-message" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
                <strong>Please correct the following:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- SUMMARY --}}
    <div class="bm-summary">
        <div class="bm-summary-card">
            <div class="bm-summary-icon">
                <i class="fa-solid fa-building"></i>
            </div>
            <div>
                <span>Total Barangays</span>
                <h2>{{ count($barangays) }}</h2>
            </div>
        </div>

        <div class="bm-summary-card">
            <div class="bm-summary-icon bm-active-icon">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <span>Active Barangays</span>
                <h2>{{ $activeCount }}</h2>
            </div>
        </div>

        <div class="bm-summary-card">
            <div class="bm-summary-icon bm-inactive-icon">
                <i class="fa-solid fa-circle-pause"></i>
            </div>
            <div>
                <span>Inactive Barangays</span>
                <h2>{{ $inactiveCount }}</h2>
            </div>
        </div>
    </div>

    {{-- BARANGAY TABLE --}}
    <div class="bm-card">

        <div class="bm-card-header">
            <div>
                <h2>Registered Barangays</h2>
                <p>Barangay records currently registered in the system.</p>
            </div>
        </div>

        <div class="bm-toolbar">
            <div class="bm-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="search"
                    id="bmSearch"
                    placeholder="Search barangay, code, municipality..."
                    aria-label="Search barangays"
                >
            </div>

            <select id="bmStatusFilter" aria-label="Filter barangays by status">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>

        <div class="bm-table-wrapper">
            <table class="bm-table" id="bmTable">
                <thead>
                    <tr>
                        <th>Barangay Code</th>
                        <th>Barangay Name</th>
                        <th>Municipality</th>
                        <th>Province</th>
                        <th>Barangay Secretary</th>
                        <th>Date Registered</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($barangays as $barangay)
                        @php
                            $addressParts = array_map('trim', explode(',', $barangay['address'] ?? ''));
                            $municipality = $addressParts[1] ?? '—';
                            $province = count($addressParts) > 2
                                ? implode(', ', array_slice($addressParts, 2))
                                : '—';

                            $status = strtolower($barangay['status'] ?? 'inactive');
                            $registered = !empty($barangay['created_at'])
                                ? \Carbon\Carbon::parse($barangay['created_at'])->format('M d, Y')
                                : '—';

                            $secretary = $barangay['secretary'] ?? 'Not assigned';
                        @endphp

                        <tr data-status="{{ $status }}">
                            <td>
                                <span class="bm-code">{{ $barangay['code'] ?? '—' }}</span>
                            </td>

                            <td class="bm-name-cell">
                                {{ $barangay['name'] ?? '—' }}
                            </td>

                            <td>{{ $municipality }}</td>
                            <td>{{ $province }}</td>
                            <td>{{ $secretary }}</td>
                            <td>{{ $registered }}</td>

                            <td>
                                <span class="bm-status {{ $status === 'active' ? 'bm-status-active' : 'bm-status-inactive' }}">
                                    {{ ucfirst($status) }}
                                </span>
                            </td>

                            <td>
                                <div class="bm-actions">

                                    <button
                                        type="button"
                                        class="bm-btn bm-view"
                                        data-id="{{ $barangay['id'] }}"
                                        data-code="{{ $barangay['code'] ?? '' }}"
                                        data-name="{{ $barangay['name'] ?? '' }}"
                                        data-address="{{ $barangay['address'] ?? '' }}"
                                        data-secretary="{{ $secretary }}"
                                        data-registered="{{ $registered }}"
                                        data-municipality="{{ $municipality }}"
                                        data-province="{{ $province }}"
                                        data-region="Caraga"
                                        data-status="{{ $status }}"
                                        aria-label="View {{ $barangay['name'] ?? 'barangay' }}"
                                    >
                                        <i class="fa-solid fa-eye"></i>
                                        View
                                    </button>

                                    <button
                                        type="button"
                                        class="bm-btn bm-edit"
                                        data-id="{{ $barangay['id'] }}"
                                        data-name="{{ $barangay['name'] ?? '' }}"
                                        data-address="{{ $barangay['address'] ?? '' }}"
                                        data-status="{{ $status }}"
                                        aria-label="Edit {{ $barangay['name'] ?? 'barangay' }}"
                                    >
                                        <i class="fa-solid fa-pen-to-square"></i>
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('superadmin.barangay-management.destroy', $barangay['id']) }}"
                                        class="bm-delete-form"
                                        onsubmit="return confirm('Are you sure you want to delete this barangay? This action cannot be undone.');"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="bm-btn bm-delete"
                                            aria-label="Delete {{ $barangay['name'] ?? 'barangay' }}"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                            Delete
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="bm-no-records">
                                <i class="fa-solid fa-building"></i>
                                <p>No registered barangays found.</p>
                                <a href="{{ route('superadmin.register-barangay') }}" class="bm-btn bm-primary">
                                    Register Barangay
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="bmEmpty" class="bm-empty" hidden>
            <i class="fa-solid fa-magnifying-glass"></i>
            <p>No barangays match your search.</p>
        </div>

        <div class="bm-table-footer">
            <span id="bmCount">
                Showing {{ count($barangays) }} of {{ count($barangays) }} records
            </span>
        </div>
    </div>

    {{-- BARANGAY DETAILS MODAL --}}
    <div class="bm-modal-overlay" id="bmViewModal" aria-hidden="true">
        <div class="bm-modal" role="dialog" aria-modal="true" aria-labelledby="bmViewTitle">

            <div class="bm-modal-header">
                <div>
                    <h2 id="bmViewTitle">Barangay Details</h2>
                    <p>Registered barangay information</p>
                </div>

                <button type="button" class="bm-modal-close" id="bmViewClose" aria-label="Close details">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="bm-modal-body">
                <div class="bm-detail-top">
                    <div class="bm-detail-icon">
                        <i class="fa-solid fa-building"></i>
                    </div>
                    <div>
                        <h3 id="bmDetailName">Barangay Name</h3>
                        <span id="bmDetailCode">Barangay Code</span>
                    </div>
                    <span id="bmDetailStatus" class="bm-status">Active</span>
                </div>

                <div class="bm-detail-grid">
                    <div class="bm-detail-item">
                        <label>Barangay Secretary</label>
                        <strong id="bmDetailSecretary">—</strong>
                    </div>

                    <div class="bm-detail-item">
                        <label>Date Registered</label>
                        <strong id="bmDetailRegistered">—</strong>
                    </div>

                    <div class="bm-detail-item">
                        <label>Municipality</label>
                        <strong id="bmDetailMunicipality">—</strong>
                    </div>

                    <div class="bm-detail-item">
                        <label>Province</label>
                        <strong id="bmDetailProvince">—</strong>
                    </div>

                    <div class="bm-detail-item">
                        <label>Region</label>
                        <strong id="bmDetailRegion">—</strong>
                    </div>

                    <div class="bm-detail-item bm-detail-full">
                        <label>Complete Address</label>
                        <strong id="bmDetailAddress">—</strong>
                    </div>
                </div>
            </div>

            <div class="bm-modal-footer">
                <button type="button" class="bm-btn bm-secondary" id="bmViewCancel">Close</button>
            </div>
        </div>
    </div>

    {{-- EDIT BARANGAY MODAL --}}
    <div class="bm-modal-overlay" id="bmEditModal" aria-hidden="true">
        <div class="bm-modal" role="dialog" aria-modal="true" aria-labelledby="bmEditTitle">

            <div class="bm-modal-header">
                <div>
                    <h2 id="bmEditTitle">Edit Barangay</h2>
                    <p>Update the registered barangay information.</p>
                </div>

                <button type="button" class="bm-modal-close" id="bmEditClose" aria-label="Close edit form">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="bmEditForm" method="POST">
                @csrf
                @method('PUT')

                <div class="bm-modal-body">
                    <div class="bm-form-group">
                        <label for="bmEditName">Barangay Name <span>*</span></label>
                        <input
                            type="text"
                            id="bmEditName"
                            name="name"
                            maxlength="255"
                            required
                        >
                    </div>

                    <div class="bm-form-group">
                        <label for="bmEditAddress">Complete Address <span>*</span></label>
                        <textarea
                            id="bmEditAddress"
                            name="address"
                            rows="3"
                            maxlength="500"
                            required
                        ></textarea>
                    </div>

                    <div class="bm-form-group">
                        <label for="bmEditStatus">Barangay Status <span>*</span></label>
                        <select id="bmEditStatus" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="bm-modal-footer">
                    <button type="button" class="bm-btn bm-secondary" id="bmEditCancel">
                        Cancel
                    </button>

                    <button type="submit" class="bm-btn bm-primary">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="bmToast" class="bm-toast" role="status" aria-live="polite"></div>

</div>
@endsection

@push('scripts')
<script src="{{ asset('js/barangay-management.js') }}"></script>
@endpush