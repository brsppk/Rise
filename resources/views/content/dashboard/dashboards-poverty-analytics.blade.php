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

$riseLogoSrc = $resolveLogoAsset([
  'assets/img/branding/analytics/rise-logo.png',
  'public/assets/img/branding/analytics/rise-logo.png',
  'assets/img/branding/rise-logo.png',
  'public/assets/img/branding/rise-logo.png',
]);
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Poverty Dashboard')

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
  .analytics-brand-header {
    position: relative;
    overflow: hidden;
    border-radius: 18px;
    border: 1px solid rgba(11, 91, 162, 0.18);
    background: linear-gradient(130deg, rgba(11, 91, 162, 0.1) 0%, rgba(0, 66, 38, 0.08) 46%, rgba(230, 120, 37, 0.1) 100%);
    box-shadow: 0 10px 30px rgba(8, 34, 61, 0.1);
    margin-bottom: 1.5rem;
  }

  .analytics-brand-header::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 10% 5%, rgba(93, 106, 50, 0.18), transparent 42%),
      radial-gradient(circle at 88% 18%, rgba(164, 80, 38, 0.16), transparent 42%),
      radial-gradient(circle at 48% 0%, rgba(241, 206, 29, 0.14), transparent 34%);
    pointer-events: none;
  }

  .analytics-brand-inner {
    position: relative;
    z-index: 1;
    padding: 1.1rem 1.25rem;
    display: grid;
    grid-template-columns: minmax(120px, 1fr) minmax(190px, 1.3fr) minmax(150px, 1fr);
    align-items: center;
    gap: 0.9rem;
  }

  .analytics-brand-logo-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 92px;
    padding: 0.45rem 0.8rem;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(2px);
  }

  .analytics-brand-logo-wrap.left {
    justify-content: flex-start;
  }

  .analytics-brand-logo-wrap.right {
    justify-content: flex-end;
  }

  .analytics-brand-logo-wrap img {
    width: 100%;
    height: auto;
    object-fit: contain;
    max-height: 82px;
    filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.14));
  }

  .analytics-brand-title-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 92px;
    padding: 0.55rem 0.85rem;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.82);
    backdrop-filter: blur(2px);
    text-align: center;
  }

  .analytics-brand-title-wrap .title-main {
    margin: 0;
    font-size: 1.15rem;
    line-height: 1.22;
    font-weight: 800;
    letter-spacing: 0.28px;
    color: #0b5ba2;
    text-transform: uppercase;
  }

  .analytics-brand-title-wrap .title-sub {
    margin: 0.35rem 0 0;
    font-size: 0.82rem;
    line-height: 1.32;
    font-weight: 700;
    color: #004226;
    letter-spacing: 0.18px;
  }

  .analytics-clarity .card-title {
    font-weight: 700;
    letter-spacing: 0.2px;
  }

  .analytics-filters-card {
    border: 1px solid rgba(11, 91, 162, 0.16);
    background: linear-gradient(120deg, rgba(11, 91, 162, 0.06) 0%, rgba(241, 206, 29, 0.08) 50%, rgba(0, 66, 38, 0.05) 100%);
  }

  .module-showcase .module-kpi-card {
    border: 0;
    border-radius: 18px;
    box-shadow: 0 12px 24px rgba(18, 48, 78, 0.2);
    overflow: hidden;
  }

  .module-showcase .module-kpi-label {
    color: #ffffff !important;
    font-weight: 800;
    letter-spacing: 0.18px;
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

  .module-section-title {
    font-weight: 800;
    letter-spacing: 0.6px;
  }

  .psc-showcase .module-section-title,
  .lip-showcase .module-section-title {
    color: #125b45 !important;
  }

  .psc-showcase .module-kpi-a,
  .lip-showcase .module-kpi-a {
    background: linear-gradient(135deg, #0f4f84 0%, #1f6fa2 100%) !important;
  }

  .psc-showcase .module-kpi-b,
  .lip-showcase .module-kpi-b {
    background: linear-gradient(135deg, #8e4f19 0%, #d5822f 100%) !important;
  }

  .psc-showcase .module-kpi-c,
  .lip-showcase .module-kpi-c {
    background: linear-gradient(135deg, #4d5f2b 0%, #7a8f49 100%) !important;
  }

  .psc-showcase .module-kpi-d,
  .lip-showcase .module-kpi-d {
    background: linear-gradient(135deg, #0f4f3f 0%, #2a8c70 100%) !important;
  }

  .psc-showcase .module-kpi-e {
    background: linear-gradient(135deg, #7a3f24 0%, #be6934 100%) !important;
  }

  .psc-showcase .module-kpi-f {
    background: linear-gradient(135deg, #5d6f35 0%, #7e9350) !important;
  }

  .psc-showcase .module-kpi-g {
    background: linear-gradient(135deg, #145446 0%, #2d8f78) !important;
  }

  .psc-showcase .module-kpi-h {
    background: linear-gradient(135deg, #7d3c25 0%, #bb5c31) !important;
  }

  .module-showcase .module-panel-b .card-header {
    background: linear-gradient(140deg, #965318 0%, #d98531 100%) !important;
  }

  .module-showcase .module-panel-d .card-header {
    background: linear-gradient(140deg, #0e5a8b 0%, #1f88a7 100%) !important;
  }

  .module-showcase .module-panel-e .card-header,
  .module-showcase .module-panel-f .card-header {
    background: linear-gradient(140deg, #0f4b53 0%, #237886 100%) !important;
  }
</style>

<div class="analytics-clarity">
<!-- <div class="analytics-brand-header">
  <div class="analytics-brand-inner">
    <div class="analytics-brand-logo-wrap left" title="Government of Balochistan">
      <img src="{{ $gobLogoSrc }}" alt="Government of Balochistan logo">
    </div>
    <div class="analytics-brand-title-wrap" title="RISE Balochistan">
      <h2 class="title-main">RISE Balochistan</h2>
      <p class="title-sub">Resilience, Integration and Socio-Economic Empowerment Balochistan</p>
    </div>
    <div class="analytics-brand-logo-wrap right" title="RISE">
      <img src="{{ $riseLogoSrc }}" alt="RISE logo">
    </div>
  </div>
</div> -->

<div class="row g-6 mb-6 mt-6">
  <div class="col-12">
    <div class="card analytics-filters-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <h5 class="card-title mb-0" style="color:inherit;">Poverty Dashboard Filters</h5>
          <small class="text-muted">Refine the dashboard metrics by location and status.</small>
        </div>
      </div>
      <div class="card-body">
        <div class="row g-4">

          <div class="col-md-4">
            <div class="form-floating form-floating-outline">
              <select id="analytics_district_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select District</option>
              </select>
              <label for="analytics_district_select">District</label>
            </div>
          </div>

           <!-- 👇 NEW: Cluster dropdown -->
        <div class="col-md-4">
          <div class="form-floating form-floating-outline">
            <select id="analytics_cluster_select" class="select2 form-select" data-allow-clear="true">
              <option value="">Select Cluster</option>
              <option value="cluster_1">Cluster 1</option>
              <option value="cluster_2">Cluster 2</option>
            </select>
            <label for="analytics_cluster_select">Cluster</label>
          </div>
        </div>



          <div class="col-md-4">
            <div class="form-floating form-floating-outline">
              <select id="analytics_tehsil_select" class="select2 form-select" data-allow-clear="true" disabled>
                <option value="">Select Tehsil</option>
              </select>
              <label for="analytics_tehsil_select">Tehsil</label>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-floating form-floating-outline">
              <select id="analytics_uc_select" class="select2 form-select" data-allow-clear="true" disabled>
                <option value="">Select UC</option>
              </select>
              <label for="analytics_uc_select">UC</label>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-floating form-floating-outline">
              <select id="analytics_village_select" class="select2 form-select" data-allow-clear="true" disabled>
                <option value="">Select Village</option>
              </select>
              <label for="analytics_village_select">Village</label>
            </div>
          </div>
          <div class="col-md-4">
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
          <div class="col-md-4">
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
    </div>
  </div>
</div>

<section class="module-showcase psc-showcase">
<div class="row g-4 mb-4">
  <div class="col-12">
    <h4 class="mb-3 text-uppercase module-section-title">Poverty Wealth Ranking & PSC Validation</h4>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-a module-reveal module-delay-1" style="background-color:#0b5ba2;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Total PWR Identified</p>
        <h2 id="analytics_pwr_total" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-b module-reveal module-delay-2" style="background-color:#004226;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Total Households Validated</p>
        <h2 id="analytics_psc_households" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-c module-reveal module-delay-3" style="background-color:#5d6a32;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Total Households Members</p>
        <h2 id="analytics_psc_beneficiaries" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-d module-reveal module-delay-4" style="background-color:#a45026;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Avg family size</p>
        <h2 id="analytics_psc_avg_family_size" class="mb-2 text-white">0.0</h2>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-e module-reveal module-delay-1" style="background-color:#5d6a32;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Male</p>
        <h2 id="analytics_psc_male" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-f module-reveal module-delay-2" style="background-color:#e67825;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Female</p>
        <h2 id="analytics_psc_female" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-f module-reveal module-delay-3" style="background-color:#e67825;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Children</p>
        <h2 id="analytics_psc_children" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-h module-reveal module-delay-5" style="background-color:#a45026;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Female headed HH</p>
        <h2 id="analytics_psc_female_headed" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-6">
  <div class="col-lg-4">
    <div class="card h-100 module-panel module-panel-b module-reveal module-delay-6" style="border:1px solid #e67825;">
      <div class="card-header" style="background-color:#e67825;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">Wealth ranking</h5>
      </div>
      <div class="card-body">
        <div id="analytics_psc_poverty_category"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100 module-panel module-panel-d module-reveal module-delay-5" style="border:1px solid #0b5ba2;">
      <div class="card-header" style="background-color:#0b5ba2;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">Age group</h5>
      </div>
      <div class="card-body">
        <div id="analytics_psc_age_groups"></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-6">
  <div class="col-12">
    <div class="card h-100 module-panel module-panel-e module-reveal module-delay-7" style="border:1px solid #0b5ba2;">
      <div class="card-header" style="background-color:#0b5ba2;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">Dynamic Map</h5>
      </div>
      <div class="card-body">
        <div id="analytics_psc_map" class="leaflet-map" style="block-size:560px;"></div>
      </div>
    </div>
  </div>
</div>
</section>

<section class="module-showcase lip-showcase">
<div class="row g-4 mb-4">
  <div class="col-12">
    <h4 class="mb-3 text-uppercase module-section-title">LIP - Livelihood Improvement Plan</h4>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-a module-reveal module-delay-1" style="background-color:#0b5ba2;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Total LIPs Developed</p>
        <h2 id="analytics_lip_total" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-b module-reveal module-delay-2" style="background-color:#e67825;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Under Review</p>
        <h2 id="analytics_lip_pending" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-c module-reveal module-delay-3" style="background-color:#5d6a32;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Forwarded</p>
        <h2 id="analytics_lip_forwarded" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 module-kpi-card module-kpi-d module-reveal module-delay-4" style="background-color:#004226;color:#fff;">
      <div class="card-body">
        <p class="text-heading text-white mb-1 module-kpi-label">Approved</p>
        <h2 id="analytics_lip_approved" class="mb-2 text-white">0</h2>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-6">
  <div class="col-lg-6">
    <div class="card h-100 module-panel module-panel-b module-reveal module-delay-6" style="border:1px solid #e67825;">
      <div class="card-header" style="background-color:#e67825;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">Business categories</h5>
      </div>
      <div class="card-body">
        <div id="analytics_lip_business_categories"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100 module-panel module-panel-d module-reveal module-delay-6" style="border:1px solid #004226;">
      <div class="card-header" style="background-color:#004226;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">Business exists</h5>
      </div>
      <div class="card-body">
        <div id="analytics_lip_business_exists"></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-6">
  <div class="col-lg-6">
    <div class="card h-100 module-panel module-panel-c module-reveal module-delay-5" style="border:1px solid #0b5ba2;">
      <div class="card-header" style="background-color:#0b5ba2;color:#fff;">
        <h5 class="card-title mb-0 module-panel-header" style="color:#fff !important;">Age group</h5>
      </div>
      <div class="card-body">
        <div id="analytics_lip_age_groups"></div>
      </div>
    </div>
  </div>
</div>
</section>

</div>
@endsection
