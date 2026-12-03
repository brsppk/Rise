@extends('layouts/layoutMaster')

@section('title', 'LIP Dashboard - Livelihoods and Income Program')

@section('vendor-style')
@vite([
    'resources/assets/vendor/libs/select2/select2.scss',
])
@endsection

@section('vendor-script')
@vite([
    'resources/assets/vendor/libs/select2/select2.js',
])
@endsection

@section('page-script')
@vite(['resources/js/app.js'])
@endsection

@section('content')

 

    <!-- Vue App Container -->
    <div class="vue-app">
        <lip-dashboard></lip-dashboard>
    </div>

@endsection