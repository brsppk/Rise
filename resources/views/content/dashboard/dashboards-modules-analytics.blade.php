@php
$configData = Helper::appClasses();

$resolveLogoAsset = function (array $candidates) {
  foreach ($candidates as $candidate) {
    if (file_exists(public_path($candidate))) {
      return asset($candidate);
    }
  }

  return asset($candidates[0]);
};

$gobLogoSrc = $resolveLogoAsset([
  'assets/img/branding/analytics/gob-logo.png',
  'public/assets/img/branding/analytics/gob-logo.png',
  'assets/img/branding/gob-logo.png',
  'public/assets/img/branding/gob-logo.png',
]);

$brspLogoSrc = $resolveLogoAsset([
  'assets/img/branding/analytics/rise-logo.png',
  'public/assets/img/branding/analytics/rise-logo.png',
  'assets/img/branding/rise-logo.png',
  'public/assets/img/branding/rise-logo.png',
]);
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Program Analytics')

@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/apex-charts/apex-charts.scss',
  'resources/assets/vendor/libs/select2/select2.scss',
  'resources/assets/vendor/libs/leaflet/leaflet.scss',
])
@endsection

@section('page-style')
@vite(['resources/assets/vendor/scss/pages/cards-statistics.scss'])
@endsection

@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/apex-charts/apexcharts.js',
  'resources/assets/vendor/libs/select2/select2.js',
  'resources/assets/vendor/libs/leaflet/leaflet.js',
])
@endsection

@section('page-script')
@vite(['resources/assets/js/modules-analytics.js'])
@endsection

@section('content')
<style>





/* ---- hover overlay text: "Click to view module" ---- */

  .igg-kpi-card[onclick],
  .module-kpi-card[onclick] {
    cursor: pointer;
    position: relative;
    overflow: hidden;
  }

  .igg-kpi-card[onclick] .card-body,
  .module-kpi-card[onclick] .card-body {
    position: relative;
  }

  .card-hover-hint {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    padding: 6px 14px 8px;
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.3px;
    color: rgba(255, 255, 255, 0.95);
    background: rgba(0, 0, 0, 0.18);
    text-align: center;
    opacity: 0;
    transform: translateY(100%);
    transition: opacity 0.22s ease, transform 0.22s ease;
    pointer-events: none;
    z-index: 2;
  }

  .igg-kpi-card[onclick]:hover .card-hover-hint,
  .module-kpi-card[onclick]:hover .card-hover-hint {
    opacity: 1;
    transform: translateY(0);
  }

  .igg-kpi-card[onclick],
  .module-kpi-card[onclick] {
    transition: transform 0.22s ease, box-shadow 0.22s ease;
  }

  .igg-kpi-card[onclick]:hover,
  .module-kpi-card[onclick]:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 26px rgba(12, 52, 86, 0.28);
  }

  @media (prefers-reduced-motion: reduce) {
    .igg-kpi-card[onclick],
    .module-kpi-card[onclick],
    .card-hover-hint {
      transition: none !important;
      transform: none !important;
    }
  }






  .analytics-clarity .card-title {
    font-weight: 700;
    letter-spacing: 0.2px;
  }

  .analytics-clarity .card .card-body h2 {
    font-weight: 700;
  }

  .analytics-clarity .card .card-body p {
    font-weight: 600;
  }

  .analytics-clarity .card[style*="background-color:#0b5ba2"] .card-body > p {
    color: #d8ecff !important;
  }

  .analytics-clarity .card[style*="background-color:#004226"] .card-body > p {
    color: #dcffe2 !important;
  }

  .analytics-clarity .card[style*="background-color:#e67825"] .card-body > p {
    color: #fff4cf !important;
  }

  .analytics-clarity .card[style*="background-color:#5d6a32"] .card-body > p {
    color: #eef6dc !important;
  }

  .analytics-clarity .card[style*="background-color:#a45026"] .card-body > p {
    color: #ffe6d9 !important;
  }

  .analytics-clarity .card[style*="background-color:#f1ce1d"] .text-white,
  .analytics-clarity .card[style*="background-color:#f1ce1d"] .text-heading,
  .analytics-clarity .card[style*="background-color:#f1ce1d"] h2,
  .analytics-clarity .card[style*="background-color:#f1ce1d"] p,
  .analytics-clarity .card[style*="background-color:#f1ce1d"] small {
    color: #2f230a !important;
    text-shadow: none !important;
  }

  .analytics-filters-card {
    border: 1px solid rgba(11, 91, 162, 0.16);
    background: linear-gradient(120deg, rgba(11, 91, 162, 0.06) 0%, rgba(241, 206, 29, 0.08) 50%, rgba(0, 66, 38, 0.05) 100%);
  }






.analytics-filters-toggle-btn {
     position: fixed;
    top: auto;
    bottom: 600px;
    right: 0;
    z-index: 1050;
    background: #0b5ba2;
    color: #fff;
    border: none;
    border-radius: 10px 0 0 10px;
    padding: 12px 16px;
    box-shadow: -4px 0 12px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: right 0.3s ease, background 0.2s ease;
  }

  .analytics-filters-toggle-btn.active {
    right: 380px;
    background: #063d70;
  }

  .analytics-filters-sidebar {
    position: fixed;
    top: 90px;
    right: 0;
    width: 380px;
    max-width: 90vw;
    height: auto;
    max-height: calc(100vh - 130px);
    background: #fff;
    box-shadow: -8px 0 24px rgba(0,0,0,0.18);
    z-index: 1049;
    overflow-y: auto;
    border-radius: 12px 0 0 12px;
    transform: translateX(100%);
    transition: transform 0.3s ease;
    padding: 20px;
  }

  .analytics-filters-sidebar.active {
    transform: translateX(0);
  }

  .analytics-filters-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.35);
    z-index: 1048;
    display: none;
  }

  .analytics-filters-backdrop.active {
    display: block;
  }









  .analytics-summary-panel {
    border: 1px solid rgba(15, 72, 124, 0.18);
    border-radius: 16px;
    overflow: hidden;
    background: linear-gradient(180deg, rgba(252, 253, 255, 0.98) 0%, rgba(246, 250, 255, 0.96) 100%);
    box-shadow: 0 10px 22px rgba(12, 52, 86, 0.12);
  }

  .analytics-summary-panel .card-header {
    background: linear-gradient(140deg, #0f5d8f 0%, #1d87a8 48%, #237886 100%);
    border-bottom: 0;
  }

  .analytics-summary-panel .card-title {
    color: #fff !important;
    letter-spacing: 0.2px;
  }

  .analytics-clarity .card .card-body h2 {
    text-shadow: 0 1px 1px rgba(0, 0, 0, 0.2);
  }

  .module-section-title {
    font-weight: 800;
    letter-spacing: 0.6px;
  }

  .module-showcase .module-kpi-card {
    border: 0;
    border-radius: 18px;
    box-shadow: 0 12px 24px rgba(18, 48, 78, 0.2);
    overflow: hidden;
  }

  .module-showcase .module-kpi-card .card-body {
    position: relative;
  }

  .module-showcase .module-kpi-card .card-body::after {
    content: '';
    position: absolute;
    inset-inline-end: -26px;
    inset-block-start: -26px;
    width: 130px;
    height: 130px;
    border-radius: 999px;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.28) 0%, rgba(255, 255, 255, 0) 74%);
    pointer-events: none;
  }

  .module-showcase .module-kpi-label {
    color: #ffffff !important;
    font-weight: 800;
    letter-spacing: 0.18px;
  }

  .module-showcase .module-kpi-card.module-kpi-light .module-kpi-label,
  .module-showcase .module-kpi-card.module-kpi-light h2,
  .module-showcase .module-kpi-card.module-kpi-light small {
    color: #2f230a !important;
    text-shadow: none !important;
  }

  .module-showcase .module-panel {
    border: 1px solid rgba(15, 72, 124, 0.18) !important;
    border-radius: 16px;
    overflow: hidden;
    background: linear-gradient(180deg, rgba(252, 253, 255, 0.98) 0%, rgba(246, 250, 255, 0.96) 100%);
    box-shadow: 0 10px 22px rgba(12, 52, 86, 0.12);
  }

  .module-showcase .module-panel .card-header {
    border-bottom: 0;
    padding: 0.9rem 1.05rem;
  }

  .module-showcase .module-panel .card-body {
    padding: 1rem 0.95rem 0.85rem;
  }

  .module-showcase .module-panel-header {
    color: #fff !important;
    font-weight: 700;
    letter-spacing: 0.2px;
  }

  .pwr-showcase .module-section-title {
    color: #0a4c86 !important;
  }

  .pwr-showcase .module-kpi-a {
    background: linear-gradient(135deg, #0f4f84 0%, #1f6fa2 100%) !important;
  }

  .pwr-showcase .module-kpi-b {
    background: linear-gradient(135deg, #8e4f19 0%, #d5822f 100%) !important;
  }

  .pwr-showcase .module-kpi-c {
    background: linear-gradient(135deg, #4d5f2b 0%, #7a8f49 100%) !important;
  }

  .pwr-showcase .module-kpi-d {
    background: linear-gradient(135deg, #0f4f3f 0%, #2a8c70 100%) !important;
  }

  .pwr-showcase .module-panel-a .card-header {
    background: linear-gradient(140deg, #0e5a8b 0%, #1f88a7 100%) !important;
  }

  .pwr-showcase .module-panel-b .card-header {
    background: linear-gradient(140deg, #155249 0%, #20836e 100%) !important;
  }

  .psc-showcase .module-section-title {
    color: #125b45 !important;
  }

  .psc-showcase .module-kpi-a {
    background: linear-gradient(135deg, #0f4f84 0%, #1f6fa2 100%) !important;
  }

  .psc-showcase .module-kpi-b {
    background: linear-gradient(135deg, #0f4f3f 0%, #2a8c70 100%) !important;
  }

  .psc-showcase .module-kpi-c {
    background: linear-gradient(135deg, #4d5f2b 0%, #7a8f49 100%) !important;
  }

  .psc-showcase .module-kpi-d {
    background: linear-gradient(135deg, #7a3f24 0%, #be6934 100%) !important;
  }

  .psc-showcase .module-kpi-e {
    background: linear-gradient(135deg, #5d6f35 0%, #7e9350) !important;
  }

  .psc-showcase .module-kpi-f {
    background: linear-gradient(135deg, #91521f 0%, #d57e2d) !important;
  }

  .psc-showcase .module-kpi-g {
    background: linear-gradient(135deg, #145446 0%, #2d8f78) !important;
  }

  .psc-showcase .module-kpi-h {
    background: linear-gradient(135deg, #7d3c25 0%, #bb5c31) !important;
  }

  .psc-showcase .module-kpi-i {
    background: linear-gradient(135deg, #f1ce1d 0%, #ffd75c) !important;
  }

  .psc-showcase .module-panel-a .card-header {
    background: linear-gradient(140deg, #0e5a8b 0%, #1f88a7 100%) !important;
  }

  .psc-showcase .module-panel-b .card-header {
    background: linear-gradient(140deg, #965318 0%, #d98531 100%) !important;
  }

  .psc-showcase .module-panel-c .card-header {
    background: linear-gradient(140deg, #155249 0%, #20836e 100%) !important;
  }

  .psc-showcase .module-panel-d .card-header {
    background: linear-gradient(140deg, #52622d 0%, #738844 100%) !important;
  }

  .psc-showcase .module-panel-e .card-header {
    background: linear-gradient(140deg, #0f4b53 0%, #237886 100%) !important;
  }

  .lip-showcase .module-section-title {
    color: #8a4d16 !important;
  }

  .lip-showcase .module-kpi-a {
    background: linear-gradient(135deg, #0f4f84 0%, #1f6fa2 100%) !important;
  }

  .lip-showcase .module-kpi-b {
    background: linear-gradient(135deg, #965318 0%, #d98531 100%) !important;
  }

  .lip-showcase .module-kpi-c {
    background: linear-gradient(135deg, #4d5f2b 0%, #7a8f49 100%) !important;
  }

  .lip-showcase .module-kpi-d {
    background: linear-gradient(135deg, #0f4f3f 0%, #2a8c70 100%) !important;
  }

  .lip-showcase .module-panel-a .card-header {
    background: linear-gradient(140deg, #0e5a8b 0%, #1f88a7 100%) !important;
  }

  .lip-showcase .module-panel-b .card-header {
    background: linear-gradient(140deg, #965318 0%, #d98531 100%) !important;
  }

  .lip-showcase .module-panel-c .card-header {
    background: linear-gradient(140deg, #52622d 0%, #738844 100%) !important;
  }

  .lip-showcase .module-panel-d .card-header {
    background: linear-gradient(140deg, #155249 0%, #20836e 100%) !important;
  }

  .tvet-showcase .module-section-title {
    color: #0f4f84 !important;
  }

  .tvet-showcase .module-kpi-a {
    background: linear-gradient(135deg, #0f4f84 0%, #1f6fa2 100%) !important;
  }

  .tvet-showcase .module-panel-a .card-header {
    background: linear-gradient(140deg, #0e5a8b 0%, #1f88a7 100%) !important;
  }

  .tvet-showcase .module-panel-b .card-header {
    background: linear-gradient(140deg, #965318 0%, #d98531 100%) !important;
  }

  .tvet-showcase .module-panel-c .card-header {
    background: linear-gradient(140deg, #155249 0%, #20836e 100%) !important;
  }

  .tvet-showcase .module-panel-d .card-header {
    background: linear-gradient(140deg, #52622d 0%, #738844 100%) !important;
  }

  .tvet-showcase .module-panel-e .card-header {
    background: linear-gradient(140deg, #7a3e26 0%, #b85d2f 100%) !important;
  }

  .module-showcase .module-reveal {
    opacity: 0;
    animation: iggFadeUp 420ms ease-out forwards;
  }

  .module-showcase .module-delay-1 { animation-delay: 40ms; }
  .module-showcase .module-delay-2 { animation-delay: 90ms; }
  .module-showcase .module-delay-3 { animation-delay: 140ms; }
  .module-showcase .module-delay-4 { animation-delay: 190ms; }
  .module-showcase .module-delay-5 { animation-delay: 240ms; }
  .module-showcase .module-delay-6 { animation-delay: 290ms; }
  .module-showcase .module-delay-7 { animation-delay: 330ms; }

  .pwr-showcase .card-body > div[id^="analytics_pwr_"],
  .psc-showcase .card-body > div[id^="analytics_psc_"],
  .lip-showcase .card-body > div[id^="analytics_lip_"] {
    opacity: 0;
    animation: iggChartSoftIn 460ms ease-out forwards;
    animation-delay: 210ms;
  }

  .igg-section-title {
    font-weight: 800;
    letter-spacing: 0.6px;
    color: #0a4c86 !important;
  }

  .igg-kpi-card {
    border: 0;
    border-radius: 18px;
    background: linear-gradient(135deg, #114e84 0%, #1f6e99 48%, #2f8ea7 100%);
    box-shadow: 0 12px 26px rgba(17, 78, 132, 0.28);
  }

  .igg-kpi-card .card-body {
    position: relative;
    overflow: hidden;
  }

  .igg-kpi-card .card-body::after {
    content: '';
    position: absolute;
    inset-inline-end: -20px;
    inset-block-start: -20px;
    width: 120px;
    height: 120px;
    border-radius: 999px;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.32) 0%, rgba(255, 255, 255, 0) 72%);
    pointer-events: none;
  }

  .igg-kpi-label {
    color: #ffffff !important;
    font-weight: 800;
    letter-spacing: 0.2px;
    text-shadow: 0 1px 1px rgba(0, 0, 0, 0.2);
  }

  .igg-panel {
    border: 1px solid rgba(16, 76, 132, 0.2) !important;
    border-radius: 16px;
    overflow: hidden;
    background: linear-gradient(180deg, rgba(252, 253, 255, 0.98) 0%, rgba(246, 250, 255, 0.96) 100%);
    box-shadow: 0 10px 22px rgba(12, 52, 86, 0.12);
  }

  .igg-panel .card-header {
    border-bottom: 0;
    padding: 0.9rem 1.05rem;
  }

  .igg-panel .card-body {
    padding: 1rem 0.95rem 0.85rem;
  }

  .igg-panel-header {
    color: #fff;
    font-weight: 700;
    letter-spacing: 0.2px;
  }

  .igg-panel-district .card-header {
    background: linear-gradient(140deg, #0f5d8f 0%, #1d87a8 100%);
  }

  .igg-panel-uc .card-header {
    background: linear-gradient(140deg, #15534f 0%, #21876f 100%);
  }

  .igg-panel-trade .card-header {
    background: linear-gradient(140deg, #965318 0%, #d98531 100%);
  }

  .igg-panel-age .card-header {
    background: linear-gradient(140deg, #52622d 0%, #738844 100%);
  }

  .igg-panel-gender .card-header {
    background: linear-gradient(140deg, #7a3e26 0%, #b85d2f 100%);
  }

  .igg-panel-map .card-header {
    background: linear-gradient(140deg, #0f4b53 0%, #237886 100%);
  }

  @keyframes iggFadeUp {
    from {
      opacity: 0;
      transform: translateY(10px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  @keyframes iggChartSoftIn {
    from {
      opacity: 0;
      transform: translateY(6px) scale(0.995);
    }
    to {
      opacity: 1;
      transform: translateY(0) scale(1);
    }
  }

  .igg-showcase .igg-reveal {
    opacity: 0;
    animation: iggFadeUp 420ms ease-out forwards;
  }

  .igg-showcase .igg-delay-1 {
    animation-delay: 40ms;
  }

  .igg-showcase .igg-delay-2 {
    animation-delay: 90ms;
  }

  .igg-showcase .igg-delay-3 {
    animation-delay: 140ms;
  }

  .igg-showcase .igg-delay-4 {
    animation-delay: 190ms;
  }

  .igg-showcase .igg-delay-5 {
    animation-delay: 240ms;
  }

  .igg-showcase .igg-delay-6 {
    animation-delay: 290ms;
  }

  .igg-showcase .igg-delay-7 {
    animation-delay: 330ms;
  }

  .igg-showcase .igg-delay-8 {
    animation-delay: 370ms;
  }

  .igg-showcase .card-body > div[id^="analytics_igg_"] {
    opacity: 0;
    animation: iggChartSoftIn 460ms ease-out forwards;
    animation-delay: 210ms;
  }

  @media (prefers-reduced-motion: reduce) {
    .igg-showcase .igg-reveal,
    .igg-showcase .card-body > div[id^="analytics_igg_"],
    .module-showcase .module-reveal,
    .pwr-showcase .card-body > div[id^="analytics_pwr_"],
    .psc-showcase .card-body > div[id^="analytics_psc_"],
    .lip-showcase .card-body > div[id^="analytics_lip_"] {
      opacity: 1;
      animation: none;
      transform: none;
    }
  }
</style>

<div class="analytics-clarity">

<button id="analytics_filters_toggle" class="analytics-filters-toggle-btn" type="button">
  <i class="ri ri-filter-3-line"></i> Filters
</button>

<div id="analytics_filters_backdrop" class="analytics-filters-backdrop"></div>

<div id="analytics_filters_sidebar" class="analytics-filters-sidebar">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h5 class="card-title mb-0" style="color:inherit;">Program Analytics Filters</h5>
      <small class="text-muted">Refine the dashboard metrics by location and status.</small>
    </div>
    <button id="analytics_filters_close" class="btn btn-sm btn-icon" type="button">
      <i class="ri ri-close-line"></i>
    </button>
  </div>


  <div class="row g-4">



    <!-- 👇 NEW: Cluster dropdown -->
  <div class="col-12">
    <div class="form-floating form-floating-outline">
      <select id="analytics_cluster_select" class="select2 form-select" data-allow-clear="true">
        <option value="">Select Cluster</option>
        <option value="cluster_1">Cluster 1</option>
        <option value="cluster_2">Cluster 2</option>
      </select>
      <label for="analytics_cluster_select">Cluster</label>
    </div>
  </div>




    <div class="col-12">
      <div class="form-floating form-floating-outline">
        <select id="analytics_district_select" class="select2 form-select" data-allow-clear="true">
          <option value="">Select District</option>
        </select>
        <label for="analytics_district_select">District</label>
      </div>
    </div>



    <div class="col-12">
      <div class="form-floating form-floating-outline">
        <select id="analytics_tehsil_select" class="select2 form-select" data-allow-clear="true" disabled>
          <option value="">Select Tehsil</option>
        </select>
        <label for="analytics_tehsil_select">Tehsil</label>
      </div>
    </div>
    <div class="col-12">
      <div class="form-floating form-floating-outline">
        <select id="analytics_uc_select" class="select2 form-select" data-allow-clear="true" disabled>
          <option value="">Select UC</option>
        </select>
        <label for="analytics_uc_select">UC</label>
      </div>
    </div>
    <div class="col-12">
      <div class="form-floating form-floating-outline">
        <select id="analytics_village_select" class="select2 form-select" data-allow-clear="true" disabled>
          <option value="">Select Village</option>
        </select>
        <label for="analytics_village_select">Village</label>
      </div>
    </div>
    <div class="col-12">
      <div class="form-floating form-floating-outline">
        <select id="analytics_status_select" class="select2 form-select" data-allow-clear="true">
          <option value="">Select Status</option>
          <option value="pending">Pending</option>
          <option value="forwarded">Forwarded</option>
          <option value="under_review">Under Review</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
          <option value="draft">Draft</option>
        </select>
        <label for="analytics_status_select">Status</label>
      </div>
    </div>
    <div class="col-12">
      <div class="form-floating form-floating-outline">
        <select id="analytics_wealth_select" class="select2 form-select" data-allow-clear="true">
          <option value="">Select Wealth Ranking</option>
          <option value="Ultra_Poor">Ultra Poor</option>
          <option value="Vulnerale_Poor">Vulnerable Poor</option>
          <option value="Transitory_Poor">Transitory Poor</option>
          <option value="Non_Poor">Non Poor</option>
        </select>
        <label for="analytics_wealth_select">Wealth Ranking</label>
      </div>
    </div>
  </div>

  <div class="row mt-4">
    <div class="col text-end">
      <button id="analytics_reset" class="btn btn-outline-secondary">Reset</button>
      <button id="analytics_apply" class="btn btn-primary">Apply Filters</button>
    </div>
  </div>
</div>








<section id="rise-summary" class="igg-showcase">
 <div class="col-12">
    <h4 class="mb-3 text-uppercase igg-section-title">Program Summary</h4>
  </div>
<div class="row g-4 mb-6">
  

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 igg-kpi-card igg-reveal igg-delay-1" style="color:#fff;cursor:pointer;" onclick="window.location.href='/igg'">
      <div class="card-body pb-5">
        <p class="text-heading mb-1 igg-kpi-label">Total IGGs</p>
        <h2 id="analytics_igg_total" class="mb-2 text-white">0</h2>

        <div class="d-flex flex-wrap gap-2 mt-2" style="font-size:.72rem;">
          <a href="/igg?status=forwarded" onclick="event.stopPropagation()" class="text-white text-decoration-none px-2 py-1 rounded" style="background:rgba(255,255,255,.18);">
            Acc/Trade <b id="analytics_igg_account_trade">0</b>
          </a>
          <a href="/igg?status=under_review" onclick="event.stopPropagation()" class="text-white text-decoration-none px-2 py-1 rounded" style="background:rgba(255,255,255,.18);">
            Proc/Distribution <b id="analytics_igg_procurement">0</b>
          </a>
          <a href="/igg?status=igg_under_review" onclick="event.stopPropagation()" class="text-white text-decoration-none px-2 py-1 rounded" style="background:rgba(255,255,255,.18);">
            Forwarded <b id="analytics_igg_forwarded">0</b>
          </a>
          <a href="/igg?status=approved" onclick="event.stopPropagation()" class="text-white text-decoration-none px-2 py-1 rounded" style="background:rgba(255,255,255,.18);">
            Approved <b id="analytics_igg_approved">0</b>
          </a>
        </div>

        <span class="card-hover-hint">Click to view IGG module</span>
      </div>
    </div>
  </div>




 <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-d module-reveal module-delay-4" style="background-color:#004226;color:#fff;cursor:pointer;" onclick="window.location.href='/tvet?status=approved'">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Total TVET Under Training</p>
        <h2 id="analytics_tvet_under_training_summary" class="mb-2 text-white">0</h2>
	<span class="card-hover-hint">Click to view TVET Module</span>
      </div>
    </div>
  </div>
<div class="col-sm-6 col-xl-3">
     <div class="card h-100 module-kpi-card module-kpi-f module-reveal module-delay-2" style="background-color:#e67825;color:#fff;" onclick="window.location.href='modules-analytics'">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Total SMEs</p>
        <h2 id="analytics_smes" class="mb-2 text-white">0</h2>
	<span class="card-hover-hint">Call for Applications in process</span>
      </div>
    </div>
  </div>




<div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-e module-reveal module-delay-1" style="background-color:#5d6a32;color:#fff;cursor:pointer;" onclick="window.location.href='/social-engagement'">
      <div class="card-body pb-5">
        <p class="text-heading text-white mb-1 module-kpi-label">Total Social Engagement Events</p>
        <h2 id="analytics_cpis" class="mb-2 text-white">0</h2>

        <div class="d-flex flex-wrap gap-2 mt-2" style="font-size:.72rem;">
          <span class="text-white px-2 py-1 rounded" style="background:rgba(255,255,255,.18);">
            Participants <b id="analytics_se_participants">0</b>
            (<span id="analytics_se_male">0</span> M / <span id="analytics_se_female">0</span> F)
          </span>
          <a href="/social-engagement?status=forwarded" onclick="event.stopPropagation()" class="text-white text-decoration-none px-2 py-1 rounded" style="background:rgba(255,255,255,.18);">
            Forwarded / Under Review <b><span id="analytics_se_forwarded">0</span> / <span id="analytics_se_under_review">0</span></b>
          </a>
          <a href="/social-engagement?status=approved" onclick="event.stopPropagation()" class="text-white text-decoration-none px-2 py-1 rounded" style="background:rgba(255,255,255,.18);">
            Approved <b id="analytics_se_approved">0</b>
          </a>
        </div>

        <span class="card-hover-hint">Click to view Social Engagement</span>
      </div>
    </div>
  </div>








</div>
</div>
</section>

<!-- ADD THIS NEW SECTION HERE -->
{{--<section id="location-summary" class="igg-showcase">
  <div class="col-12">
   <h4 class="mb-3 text-uppercase igg-section-title">Geographic Coverage</h4> 
  </div>
  <div class="row g-4 mb-6">
    
    <div class="col-sm-6 col-xl-3">
      <div class="card h-100 igg-kpi-card igg-reveal igg-delay-1" style="color:#fff;">
        <div class="card-body">
          <p class="text-heading mb-1 igg-kpi-label">Total Districts</p>
          <h2 id="analytics_total_districts" class="mb-2 text-white">6</h2>
        </div>
      </div>
    </div>

    <div class="col-sm-6 col-xl-3">
      <div class="card h-100 module-kpi-card module-kpi-d module-reveal module-delay-4" style="background-color:#004226;color:#fff;" >
        <div class="card-body">
          <p class="text-heading mb-1 igg-kpi-label">Total Tehsils</p>
          <h2 id="analytics_total_tehsils" class="mb-2 text-white">16</h2>
          
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card h-100 module-kpi-card module-kpi-f module-reveal module-delay-2" style="background-color:#e67825;color:#fff;">
        <div class="card-body">
          <p class="text-heading mb-1 igg-kpi-label">Total UCs</p>
          <h2 id="analytics_total_ucs" class="mb-2 text-white">60</h2>
          <span class="card-hover-hint">Click to view UCs</span>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card h-100 module-kpi-card module-kpi-e module-reveal module-delay-1" style="background-color:#5d6a32;color:#fff;">
        <div class="card-body">
          <p class="text-heading mb-1 igg-kpi-label">Total Villages</p>
          <h2 id="analytics_total_villages" class="mb-2 text-white">377</h2>
        </div>
      </div>
    </div>
  </div>
</section>--}}







<section id="igg-section" class="igg-showcase">

{{-- @include('layouts.sections.sidebar.sections-cards') --}}

<section class="igg-showcase">
 <div class="col-12">
    <h4 class="mb-3 text-uppercase igg-section-title">IGG - Income Generating Grant</h4>
  </div>



<div class="row g-4 mb-6">
  <div class="col-6 col-lg-6">
    <div class="card analytics-summary-panel">
      <div class="card-header">
        <h5 class="card-title mb-0">Summary</h5>
      </div>
      <div class="card-body">
        <div id="analytics_program_funnel"></div>
      </div>
    </div>
  </div>

  <div class="col-6 col-lg-6">
    <div class="card h-100 igg-panel igg-panel-map igg-reveal igg-delay-7">
      <div class="card-header">
        <h5 class="card-title mb-0 igg-panel-header">IGG Beneficiaries Map</h5>
      </div>
      <div class="card-body">
        <div id="analytics_igg_map" class="leaflet-map" style="height:370px;min-height:370px;"></div>
      </div>
    </div>
  </div>
</div>




<div class="row g-4 mb-6">
  <div class="col-lg-4">
    <div class="card h-100 igg-panel igg-panel-district igg-reveal igg-delay-2">
      <div class="card-header d-flex justify-content-between align-items-center">
  <h5 class="card-title mb-0 igg-panel-header">District wise</h5>
  <span id="analytics_igg_district_wise_count" class="badge rounded-pill" style="background:rgba(255,255,255,.92);color:#0f5d8f;font-size:.8rem;">0/0</span>
</div>
      <div class="card-body">
        <div id="analytics_igg_district_wise"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card h-100 igg-panel igg-panel-uc igg-reveal igg-delay-3">
      <div class="card-header d-flex justify-content-between align-items-center">
  <h5 class="card-title mb-0 igg-panel-header">UC wise</h5>
  <span id="analytics_igg_uc_wise_count" class="badge rounded-pill" style="background:rgba(255,255,255,.92);color:#15534f;font-size:.8rem;">0/0</span>
</div>
      <div class="card-body">
        <div id="analytics_igg_uc_wise"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card h-100 igg-panel igg-panel-trade igg-reveal igg-delay-4">
      <div class="card-header">
        <h5 class="card-title mb-0 igg-panel-header">Trade</h5>
      </div>
      <div class="card-body">
        <div id="analytics_igg_trade"></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-6">
  <div class="col-lg-6">
    <div class="card h-100 igg-panel igg-panel-age igg-reveal igg-delay-5">
      <div class="card-header">
        <h5 class="card-title mb-0 igg-panel-header">Age</h5>
      </div>
      <div class="card-body">
        <div id="analytics_igg_age_groups"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100 igg-panel igg-panel-gender igg-reveal igg-delay-6">
      <div class="card-header">
        <h5 class="card-title mb-0 igg-panel-header">Gender</h5>
      </div>
      <div class="card-body">
        <div id="analytics_igg_gender"></div>
      </div>
    </div>
  </div>
</div>


</section>


<section id="tvet-section" class="module-showcase tvet-showcase">
<div class="row g-4 mb-4">
  <div class="col-12">
    <h4 class="mb-3 text-uppercase module-section-title">TVET - Training, Vocational & Educational Trainning</h4>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-a module-reveal module-delay-1" style="background-color:#0b5ba2;color:#fff;cursor:pointer;" onclick="window.location.href='/tvet?status=forwarded'">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Total Applications</p>
        <h2 id="analytics_tvet_total" class="mb-2 text-white">0</h2>
	<span class="card-hover-hint">Click to view TVET Module</span>
      </div>
    </div>
  </div>
  


  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-d module-reveal module-delay-4" style="background-color:#004226;color:#fff;cursor:pointer;" onclick="window.location.href='/tvet?status=approved'">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Under Training</p>
        <h2 id="analytics_tvet_approved" class="mb-2 text-white">0</h2>
	<span class="card-hover-hint">Click to view TVET Module</span>

      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-6">
  <div class="col-lg-4">
    <div class="card h-100 module-panel module-panel-a module-reveal module-delay-5" style="border:1px solid #0b5ba2;">
      <div class="card-header" style="background-color:#0b5ba2;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">District wise</h5>
      </div>
      <div class="card-body">
        <div id="analytics_tvet_district_wise"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card h-100 module-panel module-panel-b module-reveal module-delay-6" style="border:1px solid #e67825;">
      <div class="card-header" style="background-color:#e67825;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">Training trade</h5>
      </div>
      <div class="card-body">
        <div id="analytics_tvet_training_trade"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card h-100 module-panel module-panel-c module-reveal module-delay-7" style="border:1px solid #004226;">
      <div class="card-header" style="background-color:#004226;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">Education level</h5>
      </div>
      <div class="card-body">
        <div id="analytics_tvet_education_level"></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-6">
  <div class="col-lg-6">
    <div class="card h-100 module-panel module-panel-d module-reveal module-delay-8" style="border:1px solid #5d6a32;">
      <div class="card-header" style="background-color:#5d6a32;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">Age</h5>
      </div>
      <div class="card-body">
        <div id="analytics_tvet_age_groups"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100 module-panel module-panel-e module-reveal module-delay-9" style="border:1px solid #a45026;">
      <div class="card-header" style="background-color:#a45026;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">Gender</h5>
      </div>
      <div class="card-body">
        <div id="analytics_tvet_sex"></div>
      </div>
    </div>
  </div>
</div>
</section>







</div>





<script>
  document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('analytics_filters_toggle');
    const sidebar = document.getElementById('analytics_filters_sidebar');
    const backdrop = document.getElementById('analytics_filters_backdrop');
    const closeBtn = document.getElementById('analytics_filters_close');

    // Move these three elements to be direct children of <body>.
    // This escapes any ancestor with transform/filter/backdrop-filter that
    // would otherwise break `position: fixed` and make it act like `absolute`.
    document.body.appendChild(toggleBtn);
    document.body.appendChild(backdrop);
    document.body.appendChild(sidebar);

    function openFilters() {
      toggleBtn.classList.add('active');
      sidebar.classList.add('active');
      backdrop.classList.add('active');
    }

    function closeFilters() {
      toggleBtn.classList.remove('active');
      sidebar.classList.remove('active');
      backdrop.classList.remove('active');
    }

    toggleBtn.addEventListener('click', function () {
      sidebar.classList.contains('active') ? closeFilters() : openFilters();
    });

    closeBtn.addEventListener('click', closeFilters);
    backdrop.addEventListener('click', closeFilters);
  });
</script>



@endsection
