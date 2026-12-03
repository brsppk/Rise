@php
  use Illuminate\Support\Facades\Route;
  $configData = Helper::appClasses();
@endphp




<style>
  /* Sidebar 3D styling with white background */
  .layout-menu {
    background: linear-gradient(180deg, #ffffff 0%, #f8f9fa 50%, #f1f3f5 100%) !important;
    box-shadow:
      5px 0 15px rgba(0, 0, 0, 0.1),
      10px 0 30px rgba(0, 0, 0, 0.08),
      inset -2px 0 10px rgba(0, 0, 0, 0.02);
    border-right: 1px solid rgba(0, 0, 0, 0.06);
    transform: perspective(1000px) rotateY(0deg);
    transition: all 0.3s ease;
  }

  .layout-menu:hover {
    box-shadow:
      8px 0 25px rgba(0, 0, 0, 0.15),
      15px 0 40px rgba(0, 0, 0, 0.1),
      inset -2px 0 15px rgba(0, 0, 0, 0.03);
  }

  /* Logo styling */
  .app-brand {
    padding: 10px 0;
  }

  .app-brand img {
    filter: drop-shadow(0 2px 10px rgba(46, 204, 113, 0.2));
    transition: all 0.3s ease;
  }

  .app-brand img:hover {
    filter: drop-shadow(0 4px 20px rgba(46, 204, 113, 0.3));
    transform: scale(1.05);
  }

  /* Menu items styling */
  .menu-item .menu-link {
    color: rgba(0, 0, 0, 0.75) !important;
    transition: all 0.3s ease;
    border-radius: 8px;
    margin: 2px 8px;
    padding: 10px 16px;
    position: relative;
    overflow: hidden;
  }

  .menu-item .menu-link::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    width: 3px;
    height: 100%;
    background: linear-gradient(180deg, #2ecc71, #27ae60);
    transform: scaleY(0);
    transition: transform 0.3s ease;
  }

  /* Green hover effect */
  .menu-item .menu-link:hover {
    background: rgba(46, 204, 113, 0.08) !important;
    color: #27ae60 !important;
    transform: translateX(5px);
    box-shadow: 0 4px 15px rgba(46, 204, 113, 0.1);
  }

  .menu-item .menu-link:hover::before {
    transform: scaleY(1);
  }

  .menu-item .menu-link:hover i {
    color: #27ae60 !important;
  }

  /* Green active state */
  .menu-item.active > .menu-link {
    background: rgba(46, 204, 113, 0.12) !important;
    color: #27ae60 !important;
    box-shadow: 0 4px 20px rgba(46, 204, 113, 0.15);
    transform: translateX(5px);
    border: 1px solid rgba(46, 204, 113, 0.2);
  }

  .menu-item.active > .menu-link::before {
    transform: scaleY(1);
    background: linear-gradient(180deg, #2ecc71, #27ae60);
    width: 4px;
  }

  .menu-item.active > .menu-link i {
    color: #27ae60 !important;
  }

  .menu-item.active > .menu-link .badge {
    background: #2ecc71 !important;
    color: #ffffff !important;
  }

  /* Menu icons */
  .menu-item .menu-link i {
    font-size: 1.2rem;
    margin-right: 10px;
    color: rgba(0, 0, 0, 0.5);
    transition: all 0.3s ease;
  }

  .menu-item .menu-link:hover i {
    color: #27ae60;
    transform: scale(1.1);
  }

  .menu-item.active > .menu-link i {
    color: #27ae60 !important;
  }

  /* Menu header styling */
  .menu-header {
    color: rgba(0, 0, 0, 0.4) !important;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
    padding: 15px 20px 8px;
    font-size: 0.75rem;
  }

  .menu-header::after {
    content: '';
    display: block;
    width: 30px;
    height: 2px;
    background: linear-gradient(90deg, #2ecc71, transparent);
    margin-top: 5px;
  }

  /* Submenu styling */
  .menu-sub {
    background: rgba(0, 0, 0, 0.02) !important;
    border-radius: 8px;
    margin: 2px 8px;
    padding: 4px 0;
    box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.03);
  }

  .menu-sub .menu-link {
    padding-left: 30px !important;
    color: rgba(0, 0, 0, 0.65) !important;
  }

  .menu-sub .menu-item .menu-link:hover {
    background: rgba(46, 204, 113, 0.08) !important;
    color: #27ae60 !important;
    transform: translateX(8px);
  }

  .menu-sub .menu-item.active > .menu-link {
    background: rgba(46, 204, 113, 0.1) !important;
    border-left: 3px solid #2ecc71;
    color: #27ae60 !important;
    box-shadow: 0 2px 10px rgba(46, 204, 113, 0.1);
  }

  .menu-sub .menu-item.active > .menu-link i {
    color: #27ae60 !important;
  }

  /* Menu toggle arrow */
  .menu-link .menu-toggle::after {
    color: rgba(0, 0, 0, 0.3);
    transition: all 0.3s ease;
  }

  .menu-link .menu-toggle:hover::after {
    color: #27ae60;
  }

  .menu-item.active > .menu-link .menu-toggle::after {
    color: #27ae60;
  }

  /* Badge styling */
  .badge {
    font-size: 0.7rem !important;
    padding: 3px 8px !important;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
  }

  .menu-item .menu-link:hover .badge {
    background: #2ecc71 !important;
    color: #ffffff !important;
    transform: scale(1.05);
  }

  /* Scrollbar styling */
  .layout-menu::-webkit-scrollbar {
    width: 5px;
  }

  .layout-menu::-webkit-scrollbar-track {
    background: rgba(0, 0, 0, 0.03);
    border-radius: 10px;
  }

  .layout-menu::-webkit-scrollbar-thumb {
    background: linear-gradient(180deg, #2ecc71, #27ae60);
    border-radius: 10px;
  }

  .layout-menu::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(180deg, #27ae60, #1e8449);
  }

  /* Menu inner padding */
  .menu-inner {
    padding: 10px 0 !important;
    position: relative;
  }

  .logout-menu-item {
    position: sticky;
    bottom: 0;
    background: linear-gradient(180deg, rgba(255,255,255,0.95) 0%, rgba(248,249,250,0.95) 100%);
    backdrop-filter: blur(6px);
    border-top: 1px solid rgba(0, 0, 0, 0.06);
    margin-top: 12px;
    z-index: 2;
  }

  /* Smooth transition for collapse */
  .menu-sub {
    transition: all 0.3s ease;
  }

  /* Green glow effect on active */
  .menu-item.active > .menu-link {
    animation: greenGlow 2s ease-in-out infinite;
  }

  @keyframes greenGlow {
    0%, 100% {
      box-shadow: 0 4px 20px rgba(46, 204, 113, 0.15);
    }
    50% {
      box-shadow: 0 4px 30px rgba(46, 204, 113, 0.25);
    }
  }

  /* Hover glow effect */
  .menu-item .menu-link:hover {
    animation: hoverGlow 1s ease-in-out infinite;
  }

  @keyframes hoverGlow {
    0%, 100% {
      box-shadow: 0 4px 15px rgba(46, 204, 113, 0.08);
    }
    50% {
      box-shadow: 0 4px 25px rgba(46, 204, 113, 0.15);
    }
  }

  /* Menu divider */
  .menu-divider {
    border-color: rgba(0, 0, 0, 0.06) !important;
    margin: 10px 20px;
  }

  /* Responsive adjustments */
  @media (max-width: 768px) {
    .layout-menu {
      box-shadow: 5px 0 30px rgba(0, 0, 0, 0.15) !important;
    }
  }

  /* Animation for menu items */
  .menu-item {
    animation: fadeInLeft 0.5s ease forwards;
    opacity: 0;
  }

  .menu-item:nth-child(1) { animation-delay: 0.05s; }
  .menu-item:nth-child(2) { animation-delay: 0.1s; }
  .menu-item:nth-child(3) { animation-delay: 0.15s; }
  .menu-item:nth-child(4) { animation-delay: 0.2s; }
  .menu-item:nth-child(5) { animation-delay: 0.25s; }
  .menu-item:nth-child(6) { animation-delay: 0.3s; }
  .menu-item:nth-child(7) { animation-delay: 0.35s; }
  .menu-item:nth-child(8) { animation-delay: 0.4s; }
  .menu-item:nth-child(9) { animation-delay: 0.45s; }
  .menu-item:nth-child(10) { animation-delay: 0.5s; }

  @keyframes fadeInLeft {
    from {
      opacity: 0;
      transform: translateX(-20px);
    }
    to {
      opacity: 1;
      transform: translateX(0);
    }
  }

  /* Green pulse animation for menu toggle icon on hover */
  .layout-menu-toggle:hover svg {
    color: #2ecc71 !important;
    filter: drop-shadow(0 0 10px rgba(46, 204, 113, 0.3));
    transform: rotate(180deg);
    transition: all 0.5s ease;
  }

  /* Custom green color variables for white theme */
  :root {
    --menu-green: #2ecc71;
    --menu-green-dark: #27ae60;
    --menu-green-light: rgba(46, 204, 113, 0.08);
    --menu-green-glow: rgba(46, 204, 113, 0.15);
    --menu-bg-white: #ffffff;
    --menu-bg-offwhite: #f8f9fa;
    --menu-text-dark: #2c3e50;
    --menu-text-light: rgba(0, 0, 0, 0.65);
  }

  /* Additional white theme refinements */
  .app-brand {
    border-bottom: 1px solid rgba(0, 0, 0, 0.06);
  }

  .menu-item .menu-link {
    font-weight: 500;
  }

  .menu-item .menu-link .badge {
    font-weight: 600;
  }

  /* Active state text weight */
  .menu-item.active > .menu-link {
    font-weight: 600;
  }

  /* Hover state for submenu items in white theme */
  .menu-sub .menu-item .menu-link:hover {
    background: rgba(46, 204, 113, 0.08) !important;
  }

  /* Custom scrollbar for white theme */
  .layout-menu::-webkit-scrollbar-track {
    background: rgba(0, 0, 0, 0.02);
  }

  /* Divider color for white theme */
  .menu-divider {
    border-color: rgba(0, 0, 0, 0.05) !important;
  }
</style>
<aside id="layout-menu" class="layout-menu menu-vertical menu"
  @foreach ($configData['menuAttributes'] as $attribute => $value)
  {{ $attribute }}="{{ $value }}" @endforeach>

  <!-- ! Hide app brand if navbar-full -->
  @if (!isset($navbarFull))
   <div class="app-brand demo mt-4">
  <a href="#" class="app-brand-link gap-xl-0 gap-2 d-flex justify-content-center w-100">
    <img src="{{ asset('assets/img/illustrations/RISE.png') }}" alt="Logo" height="70" width="160">
  </a>

  <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
      <path
        d="M8.47365 11.7183C8.11707 12.0749 8.11707 12.6531 8.47365 13.0097L12.071 16.607C12.4615 16.9975 12.4615 17.6305 12.071 18.021C11.6805 18.4115 11.0475 18.4115 10.657 18.021L5.83009 13.1941C5.37164 12.7356 5.37164 11.9924 5.83009 11.5339L10.657 6.707C11.0475 6.31653 11.6805 6.31653 12.071 6.707C12.4615 7.09747 12.4615 7.73053 12.071 8.121L8.47365 11.7183Z"
        fill-opacity="0.9" />
      <path
        d="M14.3584 11.8336C14.0654 12.1266 14.0654 12.6014 14.3584 12.8944L18.071 16.607C18.4615 16.9975 18.4615 17.6305 18.071 18.021C17.6805 18.4115 17.0475 18.4115 16.657 18.021L11.6819 13.0459C11.3053 12.6693 11.3053 12.0587 11.6819 11.6821L16.657 6.707C17.0475 6.31653 17.6805 6.31653 18.071 6.707C18.4615 7.09747 18.4615 7.73053 18.071 8.121L14.3584 11.8336Z"
        fill-opacity="0.4" />
    </svg>
  </a>
</div>  
  @endif

  <div class="menu-inner-shadow"></div>

  <ul class="menu-inner py-1">
    @foreach ($menuData[0]->menu as $menu)

  @php
    $hasVisibleSubmenu = true;

    if (isset($menu->submenu)) {
      $hasVisibleSubmenu = collect($menu->submenu)->contains(function ($sub) {
        return !isset($sub->permission) || auth()->user()->can($sub->permission);
      });
    }
  @endphp

  @if(
    (!isset($menu->permission) || auth()->user()->can($menu->permission)) &&
    $hasVisibleSubmenu
  )
      {{-- adding active and open class if child is active --}}

      {{-- menu headers --}}
      @if (isset($menu->menuHeader))
        <li class="menu-header small mt-5">
          <span class="menu-header-text">{{ __($menu->menuHeader) }}</span>
        </li>
      @else
        {{-- active menu method --}}
        @php
          $activeClass = null;
          $currentRouteName = Route::currentRouteName();

          if ($currentRouteName === $menu->slug) {
              $activeClass = 'active';
          } elseif (isset($menu->submenu)) {
              if (gettype($menu->slug) === 'array') {
                  foreach ($menu->slug as $slug) {
                      if (str_contains($currentRouteName, $slug) and strpos($currentRouteName, $slug) === 0) {
                          $activeClass = 'active open';
                      }
                  }
              } else {
                  if (str_contains($currentRouteName, $menu->slug) and strpos($currentRouteName, $menu->slug) === 0) {
                      $activeClass = 'active open';
                  }
              }
          }
        @endphp

        {{-- main menu --}}
        <li class="menu-item {{ $activeClass }}">
          <a href="{{ isset($menu->url) ? url($menu->url) : 'javascript:void(0);' }}"
            class="{{ isset($menu->submenu) ? 'menu-link menu-toggle' : 'menu-link' }}"
            @if (isset($menu->target) and !empty($menu->target)) target="_blank" @endif>
            @isset($menu->icon)
              <i class="{{ $menu->icon }}"></i>
            @endisset
            <div>{{ isset($menu->name) ? __($menu->name) : '' }}</div>
            @isset($menu->badge)
              <div class="badge bg-{{ $menu->badge[0] }} rounded-pill ms-auto">{{ $menu->badge[1] }}</div>
            @endisset
          </a>

          {{-- submenu --}}
          @isset($menu->submenu)
            @include('layouts.sections.menu.submenu', ['menu' => $menu->submenu])
          @endisset
        </li>
      @endif
        @endif
    @endforeach

	
    <li class="menu-item logout-menu-item">
      <a href="{{ route('logout') }}" class="menu-link" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
        <i class="menu-icon icon-base ri ri-logout-box-r-line"></i>
        <div>Logout</div>
      </a>
      <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
        @csrf
      </form>
    </li>

  </ul>

</aside>
