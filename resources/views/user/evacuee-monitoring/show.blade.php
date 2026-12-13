@extends('user.layout')

@section('title', 'Evacuation Record Details')
@section('page-heading', 'Evacuation Record Details')
@section('page-subtitle', 'View and update household evacuation information.')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/evacuation-records.css') }}">
@endpush

@section('content')
@include('shared.evacuation-records.show-content')
@endsection