@extends('admin.layout')

@section('title', 'Evacuation Record Details')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/evacuation-records.css') }}">
@endpush

@section('content')
@include('shared.evacuation-records.show-content')
@endsection