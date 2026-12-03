<div id="sections-sticky-panel" class="sections-sticky-panel" aria-hidden="true">
  <div class="sections-card-panel shadow-sm">
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-gradient-primary text-white" style="background:linear-gradient(135deg,#0b5ba2,#1f6fa2);">
      <strong>Rise Program Summary</strong>
      <button id="sections-toggle" class="btn btn-sm btn-icon btn-flat text-white" aria-label="Hide sections">
        <i id="sections-toggle-icon" class="ri-close-line"></i>
      </button>
    </div>

    <div class="p-3">
      <a href="#rise-summary" class="text-decoration-none sections-card-link">
        <div class="card mb-2 sections-card px-2 py-2" style="background:linear-gradient(90deg,#eef7ff,#d8ecff);">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <small class="text-muted">Total IGG Distributed</small>
              <div id="side_igg_total" class="h5 mb-0">0</div>
            </div>
            <i class="ri-hand-heart-line fs-4 text-primary"></i>
          </div>
        </div>
      </a>

      <a href="#tvet-section" class="text-decoration-none sections-card-link">
        <div class="card mb-2 sections-card px-2 py-2" style="background:linear-gradient(90deg,#e6fff2,#dcffe6);">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <small class="text-muted">Total TVET Under Training</small>
              <div id="side_tvet_total" class="h5 mb-0">0</div>
            </div>
            <i class="ri-briefcase-line fs-4 text-success"></i>
          </div>
        </div>
      </a>

      <a href="#rise-summary" class="text-decoration-none sections-card-link">
        <div class="card mb-2 sections-card px-2 py-2" style="background:linear-gradient(90deg,#fff7ea,#fff4d9);">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <small class="text-muted">Total SMEs</small>
              <div id="side_smes_total" class="h5 mb-0">0</div>
            </div>
            <i class="ri-building-line fs-4 text-warning"></i>
          </div>
        </div>
      </a>

      <a href="#rise-summary" class="text-decoration-none sections-card-link">
        <div class="card mb-0 sections-card px-2 py-2" style="background:linear-gradient(90deg,#eef6ff,#e9f1ff);">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <small class="text-muted">Total CPIs</small>
              <div id="side_cpis_total" class="h5 mb-0">0</div>
            </div>
            <i class="ri-stack-line fs-4 text-info"></i>
          </div>
        </div>
      </a>
    </div>
  </div>
</div>

<!-- Open handle (visible when panel hidden) -->
<button id="sections-open-handle" class="sections-open-handle" aria-label="Open sections" title="Open sections">
  <i class="ri-layout-grid-line"></i>
</button>

<style>
/* Sticky panel fixed to the right, hidden by default on page load */
#sections-sticky-panel { position: fixed; right: 1.25rem; top: 120px; width: 280px; z-index: 1060; display: none; }
@media (max-width: 1199px) { #sections-sticky-panel, .sections-open-handle { display: none !important; } }
.sections-card-panel { background: #fff; border-radius: 12px; overflow: hidden; }
.sections-card { cursor: pointer; transition: transform .12s ease, box-shadow .12s ease; }
.sections-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(16,24,40,.08); }
.sections-card .h5 { font-weight: 800; }
.btn-flat { background: transparent; border: none; }

</* open handle */>
.sections-open-handle { position: fixed; right: 0.75rem; top: 50%; transform: translateY(-50%); z-index: 1070; width:48px; height:48px; border-radius:10px; border:0; background: linear-gradient(135deg,#0b5ba2,#1f6fa2); color:#fff; display:flex; align-items:center; justify-content:center; box-shadow:0 10px 26px rgba(8,34,61,.14); }
</style>

<!--
<style>
.sections-mini-handle { position: fixed; z-index: 1075; width:40px; height:40px; border-radius:8px; border:0; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#a71d1d,#f05d5d); box-shadow:0 8px 22px rgba(160,24,24,.14); right:0.9rem; top:calc(50% + 64px); }
@media (max-width:1199px) { .sections-mini-handle { display:none !important; } }
</style>
-->

<script>
document.addEventListener('DOMContentLoaded', function() {
  const panel = document.getElementById('sections-sticky-panel');
  const toggle = document.getElementById('sections-toggle');
  const toggleIcon = document.getElementById('sections-toggle-icon');
  const openHandle = document.getElementById('sections-open-handle');

  // position the open handle below the theme customizer icon (#nav-theme)
  function positionOpenHandle() {
    const themeBtn = document.getElementById('nav-theme');
    if (!themeBtn || !openHandle) return;
    const rect = themeBtn.getBoundingClientRect();
    const scrollY = window.scrollY || window.pageYOffset || 0;
    const rightOffset = Math.max(12, Math.round(window.innerWidth - rect.right) + 12);
    openHandle.style.top = (rect.bottom + scrollY + 6) + 'px';
    openHandle.style.right = rightOffset + 'px';
    openHandle.style.zIndex = 1075;
  }

  function showPanel() {
    panel.style.display = '';
    panel.setAttribute('aria-hidden','false');
    openHandle.style.display = 'none';
  }

  function hidePanel() {
    panel.style.display = 'none';
    panel.setAttribute('aria-hidden','true');
    openHandle.style.display = '';
  }

  // open handle click
  openHandle.addEventListener('click', function(e){ e.preventDefault(); showPanel(); });

  // reposition on load and resize/scroll
  positionOpenHandle();
  window.addEventListener('resize', positionOpenHandle);
  window.addEventListener('scroll', positionOpenHandle);

  // close toggle
  toggle.addEventListener('click', function(e) { e.preventDefault(); hidePanel(); });

  /*
  // overlapping mini-handle below theme customizer: hide cards and persist preference
  const miniHandle = document.createElement('button');
  miniHandle.setAttribute('aria-label','Hide sections');
  miniHandle.className = 'sections-mini-handle';
  miniHandle.innerHTML = '<i class="ri-delete-bin-6-line" style="font-size:18px;color:#fff"></i>';
  document.body.appendChild(miniHandle);

  function positionMiniHandle() {
    const themeBtn = document.getElementById('nav-theme');
    if (!themeBtn || !miniHandle) return;
    const rect = themeBtn.getBoundingClientRect();
    const scrollY = window.scrollY || window.pageYOffset || 0;
    const rightOffset = Math.max(12, Math.round(window.innerWidth - rect.right) + 12);
    miniHandle.style.top = (rect.bottom + scrollY + 54) + 'px';
    miniHandle.style.right = rightOffset + 'px';
    miniHandle.style.zIndex = 1076;
  }

  miniHandle.addEventListener('click', function(e) {
    e.preventDefault();
    // hide the panel (do not remove from DOM) and persist preference
    hidePanel();
    try { localStorage.setItem('sections_panel_hidden', '1'); } catch (err) {}
  });

  // restore state on load: if user hid panel earlier, keep it hidden
  try {
    if (localStorage.getItem('sections_panel_hidden') === '1') {
      panel.style.display = 'none';
      openHandle.style.display = '';
    }
  } catch (err) {}

  // ensure handles reposition correctly
  positionMiniHandle();
  window.addEventListener('resize', positionMiniHandle);
  window.addEventListener('scroll', positionMiniHandle);
  */

  // when opening panel, clear persisted hidden flag
  openHandle.addEventListener('click', function(e){ e.preventDefault(); try { localStorage.removeItem('sections_panel_hidden'); } catch (err) {} showPanel(); });

  // smooth scroll for anchor links
  document.querySelectorAll('.sections-card-link').forEach(function(link) {
    link.addEventListener('click', function(e) {
      const href = this.getAttribute('href');
      if (href && href.startsWith('#')) {
        const target = document.querySelector(href);
        if (target) {
          e.preventDefault();
          window.scrollTo({ top: target.getBoundingClientRect().top + window.scrollY - 90, behavior: 'smooth' });
        }
      }
    });
  });

  // update side KPI values from page KPIs (if available)
  function copyKpi(idFrom, idTo) {
    const elFrom = document.getElementById(idFrom);
    const elTo = document.getElementById(idTo);
    if (elFrom && elTo) elTo.textContent = elFrom.textContent || '0';
  }

  const syncKpis = function() {
    copyKpi('analytics_igg_total','side_igg_total');
    copyKpi('analytics_tvet_under_training_summary','side_tvet_total');
    copyKpi('analytics_smes','side_smes_total');
    copyKpi('analytics_cpis','side_cpis_total');
  };

  // initial sync and on interval (for pages that update via JS)
  syncKpis();
  setInterval(syncKpis, 1500);
});
</script>
