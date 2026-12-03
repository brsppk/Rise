@extends('layouts/layoutMaster')

@section('title', 'PSC Dashboard')

@section('vendor-style')
@vite([
    'resources/assets/vendor/libs/apex-charts/apex-charts.scss',
    'resources/assets/vendor/libs/select2/select2.scss',
])
@endsection

@section('vendor-script')
@vite([
    'resources/assets/vendor/libs/apex-charts/apexcharts.js',
    'resources/assets/vendor/libs/select2/select2.js',
])
@endsection

@section('page-script')
@vite(['resources/js/app.js'])
@endsection

@section('content')
<div class="vue-app">
    <psc-dashboard></psc-dashboard>
</div>
@endsection