@extends('admin.layout')

@section('title', 'BHW Account Activity')
@section('page-heading', 'User Account Management')
@section('page-subtitle', 'Dashboard / User Management / Account Activity')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/user-management.css') }}">
@endpush

@section('content')

<div class="user-management-page">

    <div class="intro">
        <h1>Account Activity</h1>

        <p>
            Activity history for {{ $bhw->name }}
            ({{ $bhw->username }}).
        </p>
    </div>

    <section class="tablebox">

        <h2>
            <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
            BHW Activity History
        </h2>

        <div class="scroll">

            <table>

                <thead>
                    <tr>
                        <th scope="col">Activity</th>
                        <th scope="col">Description</th>
                        <th scope="col">Performed By</th>
                        <th scope="col">IP Address</th>
                        <th scope="col">Date and Time</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($activities as $activity)

                        <tr>
                            <td>
                                {{ ucwords(str_replace('_', ' ', $activity->action)) }}
                            </td>

                            <td>{{ $activity->description }}</td>

                            <td>
                                {{ $activity->actor?->name ?? 'Deleted user / system' }}
                            </td>

                            <td>{{ $activity->ip_address ?? '—' }}</td>

                            <td>
                                {{ $activity->created_at->format('M d, Y h:i A') }}
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="empty-state">
                                No account activity recorded yet.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <footer>
            <span>
                Showing {{ $activities->firstItem() ?? 0 }}
                to {{ $activities->lastItem() ?? 0 }}
                of {{ $activities->total() }} activities
            </span>
        </footer>

        <div class="pagination">
            {{ $activities->links() }}
        </div>

    </section>

    <a href="{{ route('admin.user-management') }}" class="btn">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        Back to User Management
    </a>

</div>

@endsection