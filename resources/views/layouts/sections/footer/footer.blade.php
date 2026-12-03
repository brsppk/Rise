@php
  $containerFooter =
      isset($configData['contentLayout']) && $configData['contentLayout'] === 'compact'
          ? 'container-xxl'
          : 'container-fluid';

  $creatorUrl = config('variables.creatorUrl', 'https://brsp.org.pk');
  if (! preg_match('/^https?:\/\//i', $creatorUrl)) {
      $creatorUrl = 'https://' . ltrim($creatorUrl, '/');
  }
@endphp

<!-- Footer-->
<footer class="content-footer footer bg-footer-theme">
  <div class="{{ $containerFooter }}">
    <div class="footer-container d-flex align-items-center justify-content-between py-4 flex-md-row flex-column">
      <div class="mb-2 mb-md-0">
        &#169;
        <script>
          document.write(new Date().getFullYear());
        </script>
        , Designed & Developed by <a href="https://brsp.org.pk" target="_blank" rel="noopener noreferrer" class="footer-link fw-medium">BRSP</a>        ICT Team
      </div>
        </div>
  </div>
</footer>
<!-- / Footer -->
