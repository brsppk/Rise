@php
  $containerNav = $configData['contentLayout'] === 'compact' ? 'container-xxl' : 'container-fluid';
  $navbarDetached = $navbarDetached ?? '';
@endphp

<!-- Navbar -->
{{--@if (isset($navbarDetached) && $navbarDetached == 'navbar-detached')
  <nav
    class="layout-navbar {{ $containerNav }} {{ $navbarDetached }} navbar "
   >
    @include('layouts/sections/navbar/navbar-partial')
  </nav>
@else --}}
  <nav class="layout-navbar navbar  align-items-center" >
    <div class="{{ $containerNav }} ">@include('layouts/sections/navbar/navbar-partial')</div>
  </nav>
{{--@endif --}}
<!-- / Navbar -->
