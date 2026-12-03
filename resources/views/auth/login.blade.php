@php
$configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Login Cover - Pages')

@section('vendor-style')
@vite([
'resources/assets/vendor/libs/@form-validation/form-validation.scss'
])
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&display=swap" rel="stylesheet">
@endsection

@section('page-style')
@vite([
'resources/assets/vendor/scss/pages/page-auth.scss'
])
@endsection

@section('vendor-script')
@vite([
'resources/assets/vendor/libs/@form-validation/popular.js',
'resources/assets/vendor/libs/@form-validation/bootstrap5.js',
'resources/assets/vendor/libs/@form-validation/auto-focus.js'
])
@endsection

@section('page-script')
@vite([
'resources/assets/js/pages-auth.js'
])
@endsection

@section('content')
<style>
  :root {
    --rise-green: #004226;
    --rise-green-dark: #02291a;
    --rise-gold: #f1ce1d;
    --rise-terracotta: #c96a35;
    --rise-cream: #f8f5ec;
    --rise-ink: #16261d;
  }

  body {
    overflow: hidden;
  }

  /* ---------- Full-bleed background stage ---------- */
  .rise-auth-stage {
    position: relative;
    width: 100vw;
    height: 100vh;
    overflow: hidden;
  }

  .rise-auth-bg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    z-index: 1;
  }

  .rise-auth-scrim {
    position: absolute;
    inset: 0;
    z-index: 2;
    background: linear-gradient(90deg, rgba(2, 25, 16, 0.05) 0%, rgba(2, 25, 16, 0.05) 55%, rgba(2, 25, 16, 0.25) 100%);
  }

  /* ---------- Glass login card ---------- */
  .rise-auth-card-wrap {
    position: absolute;
    inset: 0;
    z-index: 3;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding: 2rem 4rem 2rem 2rem;
  }

  .rise-auth-card {
    width: 100%;
    max-width: 400px;
    background: rgba(255, 255, 255, 0.03);
    backdrop-filter: blur(3px);
    -webkit-backdrop-filter: blur(3px);
    border: 1px solid rgba(255, 255, 255, 0.35);
    border-radius: 20px;
    padding: 2.25rem 2rem;
    box-shadow: 0 20px 60px rgba(2, 25, 16, 0.35);
  }

  .rise-auth-welcome {
    color: #ffffff;
    font-weight: 700;
    font-size: 0.95rem;
    margin-bottom: 0.15rem;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
  }

  .rise-auth-title {
    font-family: 'Fraunces', serif;
    font-weight: 600;
    font-size: 1.5rem;
    margin-bottom: 0.75rem;
  }

  .rise-auth-title .rise {
    color: var(--rise-green);
  }

  .rise-auth-title .balochistan {
    color: var(--rise-terracotta);
  }

  .rise-auth-sub {
    color: #ffffff;
    font-weight: 700;
    font-size: 0.85rem;
    margin-bottom: 1.5rem;
    line-height: 1.4;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
  }

  .rise-auth-card label {
    font-size: 0.82rem;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 0.3rem;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
  }

  .rise-auth-card .input-group-text {
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.35);
    border-right: none;
    color: #ffffff;
  }

  .rise-auth-card .form-control {
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.35);
    border-left: none;
    color: #ffffff;
    font-weight: 700;
  }

  .rise-auth-card .form-control::placeholder {
    color: rgba(255, 255, 255, 0.75);
    font-weight: 600;
  }

  .rise-auth-card .form-control:focus {
    border-color: rgba(255, 255, 255, 0.8);
    box-shadow: none;
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
  }

  .rise-auth-card .input-group:focus-within .input-group-text {
    border-color: rgba(255, 255, 255, 0.8);
  }

  .rise-auth-card a {
    color: #ffffff;
    font-weight: 700;
    font-size: 0.82rem;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
  }

  .rise-auth-card .form-check-label {
    font-size: 0.82rem;
    font-weight: 700;
    color: #ffffff;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
  }

  .btn-rise-primary {
    background: linear-gradient(135deg, var(--rise-green) 0%, #0b5c39 100%);
    border: none;
    color: #fff;
    font-weight: 600;
    letter-spacing: 0.3px;
    padding: 0.65rem;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
  }

  .btn-rise-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 18px rgba(0, 66, 38, 0.28);
    color: #fff;
  }

  .rise-auth-divider {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin: 1.25rem 0;
    color: #ffffff;
    font-weight: 700;
    font-size: 0.78rem;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
  }

  .rise-auth-divider::before,
  .rise-auth-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: rgba(255, 255, 255, 0.4);
  }

  .rise-social-row {
    display: flex;
    gap: 0.6rem;
  }

  .rise-social-row .btn {
    flex: 1;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.35);
    color: #ffffff;
    font-size: 0.82rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    padding: 0.55rem;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
  }

  .rise-social-row .btn:hover {
    background: rgba(255, 255, 255, 0.28);
  }

  .rise-feature-row {
    display: flex;
    justify-content: space-between;
    margin-top: 1.5rem;
    padding-top: 1.25rem;
    border-top: 1px solid rgba(255, 255, 255, 0.35);
  }

  .rise-feature-row div {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.3rem;
    color: #ffffff;
    font-size: 0.65rem;
    font-weight: 700;
    text-align: center;
    max-width: 70px;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
  }

  .rise-feature-row i {
    font-size: 1.1rem;
    color: #ffffff;
  }

  @media (max-width: 992px) {
    .rise-auth-card-wrap {
      justify-content: center;
      padding: 1.5rem;
    }
    .rise-auth-card {
      max-width: 420px;
    }
  }
</style>

<div class="rise-auth-stage">
  <img src="{{ asset('assets/img/illustrations/rise_bg1.png') }}" class="rise-auth-bg" alt="Balochistan landscape" />
  <div class="rise-auth-scrim"></div>

  <div class="rise-auth-card-wrap">
    <div class="rise-auth-card">
      <p class="rise-auth-welcome">Welcome to</p>
      <h4 class="rise-auth-title"><span class="rise">RISE</span> <span class="balochistan">BALOCHISTAN</span></h4>
      <p class="rise-auth-sub">Empowering communities, driving growth, and building a prosperous Balochistan.</p>

      <form id="formAuthentication" action="{{ route('login') }}" method="POST">
        @csrf
        <div class="mb-4 form-control-validation">
          <label for="email">Username</label>
          <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="icon-base ri ri-user-line icon-18px"></i></span>
            <input type="text" class="form-control" id="email" name="email"
              value="{{ old('email') }}" placeholder="Enter your username" autofocus />
          </div>
          @error('email')
            <span class="helper-text red-text" style="display:block;">{{ $message }}</span>
          @enderror
        </div>

        <div class="mb-3 form-control-validation">
          <label for="password">Password</label>
          <div class="input-group input-group-merge form-password-toggle">
            <span class="input-group-text"><i class="icon-base ri ri-lock-line icon-18px"></i></span>
            <input type="password" id="password" class="form-control" name="password"
              placeholder="Enter your password" aria-describedby="password" />
            <span class="input-group-text cursor-pointer"><i class="icon-base ri ri-eye-off-line icon-18px"></i></span>
          </div>
        </div>

        <div class="mb-3 d-flex justify-content-between align-items-center">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="remember-me" />
            <label class="form-check-label" for="remember-me">Remember me</label>
          </div>
          <a href="{{ url('auth/forgot-password-cover') }}">Forgot Password?</a>
        </div>

        <button class="btn btn-rise-primary d-grid w-100">
          <span><i class="icon-base ri ri-lock-unlock-line me-1"></i> Login</span>
        </button>
      </form>

      <div class="rise-auth-divider">or continue with</div>

      <div class="rise-social-row">
        <a href="https://www.facebook.com/p/Resilience-Integration-Socio-Economic-Empowerment-RISE-Programme-61585573460016/" class="btn" target="_blank" rel="noopener">
          <i class="icon-base ri ri-facebook-fill icon-16px"></i> Facebook
        </a>
        <a href="https://www.youtube.com/watch?v=yxABV8peWdo" class="btn" target="_blank" rel="noopener">
          <i class="icon-base ri ri-youtube-fill icon-16px"></i> YouTube
        </a>
      </div>

      <div class="rise-feature-row">
        <div><i class="icon-base ri ri-team-line"></i> Empowering Communities</div>
        <div><i class="icon-base ri ri-line-chart-line"></i> Driving Growth</div>
        <div><i class="icon-base ri ri-briefcase-line"></i> Creating Opportunities</div>
        <div><i class="icon-base ri ri-leaf-line"></i> Building Prosperity</div>
      </div>
    </div>
  </div>
</div>
@endsection
