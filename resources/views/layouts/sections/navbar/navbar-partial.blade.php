@php
  use Illuminate\Support\Facades\Auth;
  use Illuminate\Support\Facades\Route;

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

<style>
  .analytics-clarity {
    margin: 0;
  }

  .analytics-brand-header {
    z-index: 1;
    overflow: hidden;
    border-radius: 18px;
    border: 1px solid rgba(11, 91, 162, 0.18);
    background: linear-gradient(130deg, rgba(11, 91, 162, 0.1) 0%, rgba(0, 66, 38, 0.08) 46%, rgba(230, 120, 37, 0.1) 100%);
    box-shadow: 0 10px 30px rgba(8, 34, 61, 0.1);
    margin: 0.5rem 0 1rem;
    width: 100%;
  }

  .analytics-brand-header::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 10% 5%, rgba(93, 106, 50, 0.18), transparent 42%),
      radial-gradient(circle at 88% 18%, rgba(164, 80, 38, 0.16), transparent 42%),
      radial-gradient(circle at 48% 0%, rgba(241, 206, 29, 0.14), transparent 34%);
    pointer-events: none;
    z-index: 0;
  }

  .analytics-brand-inner {
    position: relative;
    z-index: 1;
    padding: 0.7rem 0.9rem;
    display: grid;
    grid-template-columns: minmax(80px, 0.6fr) minmax(190px, 1.6fr) minmax(100px, 0.6fr);
    align-items: center;
    gap: 0.7rem;
  }

  .analytics-brand-logo-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 70px;
    padding: 0.35rem 0.6rem;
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
    max-height: 60px;
    filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.14));
  }

  .analytics-brand-title-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 70px;
    padding: 0.4rem 0.65rem;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.82);
    backdrop-filter: blur(2px);
    text-align: center;
  }

  .analytics-brand-title-wrap .title-main {
    margin: 0;
    font-size: 1.3rem;
    line-height: 1.18;
    font-weight: 800;
    letter-spacing: 0.28px;
    color: #077628;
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

  /* ===== Navbar fix: navbar is position:fixed, so grow it to fit the banner
         and push the page content below it ===== */
  nav.layout-navbar.navbar {
    height: auto !important;
    min-height: 0 !important;
    background: var(--bs-body-bg, #f8f7fa) !important;
    backdrop-filter: none !important;
  }

  .layout-page {
    padding-top: 360px !important;   /* desktop: banner ~135px + navbar padding */
  }

  /* ===== Tablet / phone ===== */
  @media (max-width: 992px) {
    .analytics-brand-inner {
      grid-template-columns: 1fr;
      gap: 0.65rem;
      padding: 1rem;
    }

    .analytics-brand-logo-wrap.left,
    .analytics-brand-logo-wrap.right {
      justify-content: center;
    }

    .analytics-brand-logo-wrap img {
      max-height: 72px;
    }

    .analytics-brand-title-wrap .title-main {
      font-size: 1rem;
    }

    .analytics-brand-title-wrap .title-sub {
      font-size: 0.78rem;
    }

    .layout-page {
      padding-top: 340px !important;   /* banner stacks into one column, so it is taller */
    }
  }
</style>

<!--  Brand demo (display only for navbar-full and hide on below xl) -->
<!-- @if (isset($navbarFull))
  <div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-6">
    <a href="{{ url('/') }}" class="app-brand-link gap-2">
      <span class="app-brand-logo demo">@include('_partials.macros')</span>
      <span class="app-brand-text demo menu-text fw-semibold ms-1">{{ config('variables.templateName') }}</span>
    </a>

    @if (isset($menuHorizontal))
      <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-xl-none">
        <i class="icon-base ri ri-close-line icon-sm"></i>
      </a>
    @endif
  </div>
@endif -->

<!-- ! Not required for layout-without-menu -->
<!-- @if (!isset($navbarHideToggle))
  <div
    class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0 {{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ? ' d-xl-none ' : '' }}">
    <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
      <i class="icon-base ri ri-menu-line icon-md"></i>
    </a>
  </div>
@endif -->

<div class="navbar-nav-right d-flex align-items-center justify-content-end" id="navbar-collapse">

  <div class="analytics-clarity">
    <div class="analytics-brand-header">
      <div class="analytics-brand-inner">
        <div class="analytics-brand-logo-wrap left" title="Government of Balochistan">
          <img src="{{ $gobLogoSrc }}" alt="Government of Balochistan logo">
        </div>
        <div class="analytics-brand-title-wrap" title="RISE Balochistan">
          <h1 class="title-main">Resilience, Integration and Socio-Economic Empowerment in Balochistan (RISE Balochistan)</h1>
          {{-- <p class="title-sub">RISE Balochistan</p> --}}
        </div>
        <div class="analytics-brand-logo-wrap right" title="BRSP">
          <img src="{{ $brspLogoSrc }}" alt="RISE logo">
        </div>
      </div>
    </div>
  </div>

  <!-- @if (!isset($menuHorizontal))

    <div class="navbar-nav align-items-center">
      <div class="nav-item navbar-search-wrapper mb-0">
        <a class="nav-item nav-link search-toggler px-0" href="javascript:void(0);">
          <span class="d-inline-block text-body-secondary fw-normal" id="autocomplete"></span>
        </a>
      </div>
    </div>

  @endif -->

  <!-- <ul class="navbar-nav flex-row align-items-center ms-md-auto"> -->
    <!-- ... (all your remaining commented-out language / theme / notifications / user dropdown blocks — unchanged, left as-is) ... -->
  <!-- </ul> -->
</div>