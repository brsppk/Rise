import Highcharts from 'highcharts';
import 'highcharts/modules/funnel';

(function () {
  const cardColor = config.colors.cardColor;
  const headingColor = config.colors.headingColor;
  const labelColor = config.colors.bodyColor;
  const borderColor = config.colors.borderColor;
  const bodyColor = config.colors.bodyColor;
  const fontFamily = config.fontFamily;

  let allTehsils = [];
  let allUcs = [];
  let allVillages = [];
  let allDistricts = [];
  let funnelChart = null;
  let trendChart = null;
  let pwrStatusChart = null;
  let pscStatusChart = null;
  let lipStatusChart = null;
  let tvetStatusChart = null;
  let statusBarChart = null;
  let wealthChart = null;
  let pscMap = null;
  let pscMapMarkersLayer = null;
  let pscDistrictBoundaryLayer = null;
  let iggMap = null;
  let iggMapMarkersLayer = null;
  let iggDistrictBoundaryLayer = null;
  let pscAdmin2GeoJson = null;
  let moduleDistributionChart = null;
  let conversionRadialChart = null;
  let chartInstances = {};
  let highchartsInstances = {};

  const BALOCHISTAN_BOUNDS = [
    [24.35, 60.8],
    [32.8, 71.3]
  ];
  const ADMIN2_GEOJSON_URL = '/geo/pak_admin2.geojson';
  const CLUSTER_DISTRICTS = { cluster_1: [3, 4, 5], cluster_2: [1, 2, 6] };

  const selectors = {
    district: '#analytics_district_select',
    cluster: '#analytics_cluster_select',
    tehsil: '#analytics_tehsil_select',
    uc: '#analytics_uc_select',
    village: '#analytics_village_select',
    status: '#analytics_status_select',
    wealth: '#analytics_wealth_select',
    apply: '#analytics_apply',
    reset: '#analytics_reset'
  };

  const CHART_SOFT_SHADOW = {
    enabled: true,
    top: 2,
    left: 0,
    blur: 6,
    opacity: 0.16,
    color: '#1f2937'
  };

  const MODULE_PALETTE = {
    blue: '#1d87a8',
    green: '#21876f',
    orange: '#d98531',
    olive: '#738844',
    rust: '#b85d2f',
    teal: '#237886'
  };

  document.addEventListener('DOMContentLoaded', function () {
    initSelect2();
    fetchFilters();
    fetchAnalyticsData();
  });

  function initSelect2() {
    setTimeout(() => {
      $(selectors.district).select2({ placeholder: 'Select District', allowClear: true, width: '100%' });
      $(selectors.cluster).select2({ placeholder: 'Select Cluster', allowClear: true, width: '100%' });  
      $(selectors.tehsil).select2({ placeholder: 'Select Tehsil', allowClear: true, width: '100%' });
      $(selectors.uc).select2({ placeholder: 'Select UC', allowClear: true, width: '100%' });
      $(selectors.village).select2({ placeholder: 'Select Village', allowClear: true, width: '100%' });
      $(selectors.status).select2({ placeholder: 'Select Status', allowClear: true, width: '100%' });
      $(selectors.wealth).select2({ placeholder: 'Select Wealth Ranking', allowClear: true, width: '100%' });

      $(selectors.district).on('change', onDistrictChange);
      $(selectors.cluster).on('change', onClusterChange);
      $(selectors.tehsil).on('change', onTehsilChange);
      $(selectors.uc).on('change', onUcChange);
      $(selectors.village).on('change', fetchAnalyticsData);
      $(selectors.status).on('change', fetchAnalyticsData);
      $(selectors.wealth).on('change', fetchAnalyticsData);
      $(selectors.apply).on('click', fetchAnalyticsData);
      $(selectors.reset).on('click', resetFilters);
    }, 100);
  }

  async function fetchFilters() {
    try {
      const response = await fetch('/dashboard/modules-analytics/filters');
      const result = await response.json();
      if (result.districts) {
        populateSelect(selectors.district, result.districts);
        allDistricts = result.districts || [];
        allTehsils = result.tehsils || [];
        allUcs = result.ucs || [];
        allVillages = result.villages || [];
      }
    } catch (error) {
      console.error('Filter loading failed', error);
    }
  }

  function populateSelect(selector, items) {
    const select = document.querySelector(selector);
    if (!select) {
      return;
    }
    select.innerHTML =
      '<option value="">Select option</option>' +
      items.map(item => `<option value="${item.id}">${item.name}</option>`).join('');
    $(selector).trigger('change.select2');
  }

  function onDistrictChange() {
    const districtId = document.querySelector(selectors.district).value;
    const tehsils = districtId ? allTehsils.filter(t => t.parent_id == districtId) : [];
    populateSelect(selectors.tehsil, tehsils);
    populateSelect(selectors.uc, []);
    populateSelect(selectors.village, []);
    document.querySelector(selectors.tehsil).disabled = tehsils.length === 0;
    document.querySelector(selectors.uc).disabled = true;
    document.querySelector(selectors.village).disabled = true;
    fetchAnalyticsData();
  }
  function onClusterChange() {
    const cluster = document.querySelector(selectors.cluster).value;
    const ids = CLUSTER_DISTRICTS[cluster];
    const districts = ids ? allDistricts.filter(d => ids.includes(Number(d.id))) : allDistricts;
    populateSelect(selectors.district, districts);
    populateSelect(selectors.tehsil, []);
    populateSelect(selectors.uc, []);
    populateSelect(selectors.village, []);
    document.querySelector(selectors.tehsil).disabled = true;
    document.querySelector(selectors.uc).disabled = true;
    document.querySelector(selectors.village).disabled = true;
    fetchAnalyticsData();
  }

  function onTehsilChange() {
    const tehsilId = document.querySelector(selectors.tehsil).value;
    const ucs = tehsilId ? allUcs.filter(u => u.parent_id == tehsilId) : [];
    populateSelect(selectors.uc, ucs);
    populateSelect(selectors.village, []);
    document.querySelector(selectors.uc).disabled = ucs.length === 0;
    document.querySelector(selectors.village).disabled = true;
    fetchAnalyticsData();
  }

  function onUcChange() {
    const ucId = document.querySelector(selectors.uc).value;
    const villages = ucId ? allVillages.filter(v => v.parent_id == ucId) : [];
    populateSelect(selectors.village, villages);
    document.querySelector(selectors.village).disabled = villages.length === 0;
    fetchAnalyticsData();
  }

  function getQueryString() {
    const params = new URLSearchParams();
    const districtId = document.querySelector(selectors.district).value;
    const clusterId = document.querySelector(selectors.cluster).value; 
    const tehsilId = document.querySelector(selectors.tehsil).value;
    const ucId = document.querySelector(selectors.uc).value;
    const villageId = document.querySelector(selectors.village).value;
    const status = document.querySelector(selectors.status).value;
    const wealth = document.querySelector(selectors.wealth).value;

    if (districtId) params.append('districts', districtId);
    if (clusterId) params.append('clusters', clusterId);  
    if (tehsilId) params.append('tehsils', tehsilId);
    if (ucId) params.append('ucs', ucId);
    if (villageId) params.append('villages', villageId);
    if (status) params.append('statuses', status);
    if (wealth) params.append('wealth_rankings', wealth);

    return params.toString();
  }

  async function fetchAnalyticsData() {
    try {
      const query = getQueryString();
      const response = await fetch(`/dashboard/modules-analytics/data${query ? `?${query}` : ''}`);
      const result = await response.json();
      if (!result.success) {
        return;
      }
      const data = result.data;

      const setText = (id, value) => {
        const el = document.getElementById(id);
        if (el) {
          el.textContent = value;
        }
      };

      setText('analytics_pwr_total', data.pwr.total?.toLocaleString() ?? '0');
      setText('analytics_pwr_pending', data.pwr.status?.pending?.toLocaleString() ?? '0');
      setText('analytics_pwr_forwarded', data.pwr.status?.forwarded?.toLocaleString() ?? '0');
      setText('analytics_pwr_approved', data.pwr.status?.approved?.toLocaleString() ?? '0');

      setText('analytics_psc_total', data.psc.total?.toLocaleString() ?? '0');
      setText('analytics_psc_households', data.psc.households?.toLocaleString() ?? '0');
      setText('analytics_psc_beneficiaries', data.psc.beneficiaries?.toLocaleString() ?? '0');
      setText('analytics_psc_avg_family_size', Number(data.psc.avg_family_size ?? 0).toFixed(1));
      setText('analytics_psc_male', data.psc.males?.toLocaleString() ?? '0');
      setText('analytics_psc_female', data.psc.females?.toLocaleString() ?? '0');
      setText('analytics_psc_children', data.psc.children?.toLocaleString() ?? '0');
      setText('analytics_psc_elderly', data.psc.elderly?.toLocaleString() ?? '0');
      setText('analytics_psc_female_headed', data.psc.female_headed?.toLocaleString() ?? '0');
      setText('analytics_psc_pwd', data.psc.pwds?.toLocaleString() ?? '0');

      setText('analytics_lip_total', data.lip.total?.toLocaleString() ?? '0');
      setText('analytics_lip_pending', data.lip.status?.under_review?.toLocaleString() ?? '0');
      setText('analytics_lip_forwarded', data.lip.status?.forwarded?.toLocaleString() ?? '0');
      setText('analytics_lip_approved', data.lip.status?.approved?.toLocaleString() ?? '0');

      setText('analytics_igg_total', data.igg?.total_beneficiaries?.toLocaleString() ?? '0');
      setText('analytics_igg_account_trade', data.igg?.status?.forwarded?.toLocaleString() ?? '0');
      setText('analytics_igg_procurement', data.igg?.status?.under_review?.toLocaleString() ?? '0');
      setText('analytics_igg_forwarded', data.igg?.status?.igg_under_review?.toLocaleString() ?? '0');
      setText('analytics_igg_approved', data.igg?.status?.approved?.toLocaleString() ?? '0');

      setText('analytics_cpis', data.social?.total?.toLocaleString() ?? '0');
      setText('analytics_se_participants', data.social?.participants?.toLocaleString() ?? '0');
      setText('analytics_se_male', data.social?.males?.toLocaleString() ?? '0');
      setText('analytics_se_female', data.social?.females?.toLocaleString() ?? '0');
      setText('analytics_se_forwarded', data.social?.forwarded?.toLocaleString() ?? '0');
      setText('analytics_se_under_review', data.social?.under_review?.toLocaleString() ?? '0');
      setText('analytics_se_approved', data.social?.approved?.toLocaleString() ?? '0');


      renderModuleStatusHighChart('analytics_pwr_status', data.pwr.status, [
        'pending',
        'forwarded',
        'under_review',
        'approved'
      ]);
      renderModuleStatusHighChart('analytics_psc_status', data.psc.status, [
        'pending',
        'forwarded',
        'under_review',
        'approved'
      ]);
      renderModuleStatusHighChart('analytics_lip_status', data.lip.status, [
        'draft',
        'pending',
        'forwarded',
        'under_review',
        'approved',
        'rejected'
      ]);

      renderSummaryFunnelHighChart('analytics_program_funnel', {
        pwr: data.pwr.wealth_breakdown?.Ultra_Poor || 0,
        psc: data.module_totals?.psc || 0,
        lip: data.module_totals?.lip || 0,
        igg: data.module_totals?.igg || 0
      });

      renderModuleDonutHighChart('analytics_pwr_wealth', data.pwr.wealth_breakdown || {});
      renderModuleBarHighChart(
        'analytics_psc_poverty_category',
        'Wealth Ranking',
        Object.keys(data.psc.wealth_breakdown || {}).map(key => key.replace(/_/g, ' ')),
        Object.values(data.psc.wealth_breakdown || {}),
        false,
        MODULE_PALETTE.orange
      );
      renderModuleDonutHighChart('analytics_psc_head_education', data.psc.head_education || {});
      renderModuleBarHighChart(
        'analytics_psc_age_groups',
        'Age Groups',
        Object.keys(data.psc.age_groups || {}),
        Object.values(data.psc.age_groups || {}),
        false,
        MODULE_PALETTE.olive
      );
      renderModuleBarHighChart(
        'analytics_lip_business_categories',
        'Business Categories',
        (data.lip.business_categories || []).map(item => item.name),
        (data.lip.business_categories || []).map(item => item.total),
        true,
        MODULE_PALETTE.orange
      );
      renderModuleBarHighChart(
        'analytics_lip_age_groups',
        'Age Groups',
        Object.keys(data.lip.age_groups || {}),
        Object.values(data.lip.age_groups || {}),
        false,
        MODULE_PALETTE.olive
      );
      renderModuleDonutHighChart('analytics_lip_business_exists', data.lip.business_exists || {});

      setText('analytics_tvet_total', data.tvet?.total?.toLocaleString() ?? '0');
      setText('analytics_tvet_forwarded', data.tvet?.status?.forwarded?.toLocaleString() ?? '0');
      setText('analytics_tvet_under_review', data.tvet?.status?.under_review?.toLocaleString() ?? '0');
      setText('analytics_tvet_approved', data.tvet?.status?.approved?.toLocaleString() ?? '0');
      setText('analytics_tvet_under_training_summary', data.tvet?.status?.approved?.toLocaleString() ?? '0');

      renderModuleBarHighChart(
        'analytics_tvet_district_wise',
        'District Wise',
        (data.tvet?.district_wise || []).map(item => item.name),
        (data.tvet?.district_wise || []).map(item => item.total),
        true,
        MODULE_PALETTE.blue
      );
      renderModuleBarHighChart(
        'analytics_tvet_training_trade',
        'Training Trade',
        (data.tvet?.training_trade || []).map(item => item.name),
        (data.tvet?.training_trade || []).map(item => item.total),
        true,
        MODULE_PALETTE.orange
      );
      renderModuleBarHighChart(
        'analytics_tvet_education_level',
        'Education Level',
        (data.tvet?.education_level || []).map(item => item.name),
        (data.tvet?.education_level || []).map(item => item.total),
        true,
        MODULE_PALETTE.green
      );

      renderPopulationPyramidHighChart('analytics_tvet_age_groups', data.tvet?.age_groups_by_gender || {});

      renderModuleDonutHighChart(
        'analytics_tvet_sex',
        Object.fromEntries(Object.entries(data.tvet?.sex || {}).filter(([key]) => key.toLowerCase() !== 'unknown'))
      );

setCoverageBadge('analytics_igg_district_wise_count', data.igg?.coverage?.district);
      setCoverageBadge('analytics_igg_uc_wise_count', data.igg?.coverage?.uc);

      renderIggBarHighChart(
        'analytics_igg_district_wise',
        'District wise',
        (data.igg?.district_wise || []).map(item => item.name),
        (data.igg?.district_wise || []).map(item => item.total)
      );
      renderIggBarHighChart(
        'analytics_igg_uc_wise',
        'UC wise',
        (data.igg?.uc_wise || []).map(item => item.name),
        (data.igg?.uc_wise || []).map(item => item.total)
      );

      renderPopulationPyramidHighChart('analytics_igg_age_groups', data.igg?.age_groups_by_gender || {});

      renderIggGenderHighChart('analytics_igg_gender', data.igg?.gender || {});
      renderIggBarHighChart(
        'analytics_igg_trade',
        'Trade',
        (data.igg?.trade || []).map(item => item.name),
        (data.igg?.trade || []).map(item => item.total)
      );

      await renderPscMap(data.psc.map_points || []);
      await renderIggMap(data.igg?.map_points || []);
    } catch (error) {
      console.error('Analytics load failed', error);
    }
  }

  async function renderPscMap(points, preserveView = false) {
    const mapElement = document.getElementById('analytics_psc_map');
    const Leaflet = window.leaFlet || window.L;

    if (!mapElement || !Leaflet) {
      return;
    }

    if (!pscMap) {
      pscMap = Leaflet.map(mapElement, {
        maxBounds: BALOCHISTAN_BOUNDS,
        maxBoundsViscosity: 1.0,
        minZoom: 6
      }).setView([28.6, 66.6], 7);
      Leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
      }).addTo(pscMap);
      pscMapMarkersLayer = Leaflet.layerGroup().addTo(pscMap);
      pscDistrictBoundaryLayer = Leaflet.layerGroup().addTo(pscMap);

      // Leaflet can render a blank area when initialized before layout settles.
      setTimeout(() => pscMap.invalidateSize(), 120);
    }

    pscMapMarkersLayer.clearLayers();
    pscDistrictBoundaryLayer.clearLayers();

    const validPoints = points.filter(
      point =>
        Number.isFinite(Number(point.lat)) &&
        Number.isFinite(Number(point.lng)) &&
        Number(point.lat) >= -90 &&
        Number(point.lat) <= 90 &&
        Number(point.lng) >= -180 &&
        Number(point.lng) <= 180 &&
        isWithinBalochistan(Number(point.lat), Number(point.lng))
    );

    const displayPoints = await filterPointsBySelectedDistrict(validPoints);

    if (!displayPoints.length) {
      pscMap.fitBounds(BALOCHISTAN_BOUNDS, { padding: [12, 12] });
      await drawDistrictBoundaries(Leaflet, [], pscDistrictBoundaryLayer);
      setTimeout(() => pscMap.invalidateSize(), 80);
      return;
    }

    const clusters = buildSimpleClusters(displayPoints, getClusterCellSize(pscMap.getZoom() || 7));

    clusters.forEach(cluster => {
      if (cluster.points.length === 1) {
        const point = cluster.points[0];
        Leaflet.marker([point.lat, point.lng]).bindPopup(buildPointPopup(point)).addTo(pscMapMarkersLayer);
        return;
      }

      const clusterIcon = Leaflet.divIcon({
        className: 'psc-cluster-icon',
        html: `<div style="background:#0b5ba2;color:#fff;border:2px solid #fff;border-radius:999px;width:34px;height:34px;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;box-shadow:0 2px 8px rgba(0,0,0,.35);">${cluster.points.length}</div>`,
        iconSize: [34, 34],
        iconAnchor: [17, 17]
      });

      const clusterMarker = Leaflet.marker([cluster.lat, cluster.lng], { icon: clusterIcon });
      clusterMarker.bindPopup(buildClusterPopup(cluster));
      clusterMarker.bindTooltip('Double click to split cluster', { direction: 'top' });
      clusterMarker.on('dblclick', () => {
        const nextZoom = Math.min((pscMap.getZoom() || 7) + 2, 13);
        pscMap.setView([cluster.lat, cluster.lng], nextZoom);
        setTimeout(() => {
          renderPscMap(displayPoints, true);
        }, 120);
      });
      clusterMarker.addTo(pscMapMarkersLayer);
    });

    if (!preserveView) {
      const bounds = Leaflet.latLngBounds(displayPoints.map(point => [Number(point.lat), Number(point.lng)]));
      pscMap.fitBounds(bounds, { padding: [20, 20], maxZoom: 13 });
    }

    const pscRenderedPositions = clusters.map(cluster => ({ lat: cluster.lat, lng: cluster.lng }));
    await drawDistrictBoundaries(Leaflet, pscRenderedPositions, pscDistrictBoundaryLayer);

    setTimeout(() => pscMap.invalidateSize(), 80);
  }

  async function renderIggMap(points, preserveView = false) {
    const mapElement = document.getElementById('analytics_igg_map');
    const Leaflet = window.leaFlet || window.L;

    if (!mapElement || !Leaflet) {
      return;
    }

    if (!iggMap) {
      iggMap = Leaflet.map(mapElement, {
        maxBounds: BALOCHISTAN_BOUNDS,
        maxBoundsViscosity: 1.0,
        minZoom: 6
      }).setView([28.6, 66.6], 7);
      Leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
      }).addTo(iggMap);
      iggMapMarkersLayer = Leaflet.layerGroup().addTo(iggMap);
      iggDistrictBoundaryLayer = Leaflet.layerGroup().addTo(iggMap);

      // Leaflet can render a blank area when initialized before layout settles.
      setTimeout(() => iggMap.invalidateSize(), 120);
    }

    iggMapMarkersLayer.clearLayers();
    iggDistrictBoundaryLayer.clearLayers();

    const validPoints = points.filter(
      point =>
        Number.isFinite(Number(point.lat)) &&
        Number.isFinite(Number(point.lng)) &&
        Number(point.lat) >= -90 &&
        Number(point.lat) <= 90 &&
        Number(point.lng) >= -180 &&
        Number(point.lng) <= 180 &&
        isWithinBalochistan(Number(point.lat), Number(point.lng))
    );

    const displayPoints = await filterPointsBySelectedDistrict(validPoints);

    if (!displayPoints.length) {
      iggMap.fitBounds(BALOCHISTAN_BOUNDS, { padding: [12, 12] });
      await drawDistrictBoundaries(Leaflet, [], iggDistrictBoundaryLayer);
      setTimeout(() => iggMap.invalidateSize(), 80);
      return;
    }

    const clusters = buildSimpleClusters(displayPoints, getClusterCellSize(iggMap.getZoom() || 7));

    clusters.forEach(cluster => {
      if (cluster.points.length === 1) {
        const point = cluster.points[0];
        Leaflet.marker([point.lat, point.lng]).bindPopup(buildIggPointPopup(point)).addTo(iggMapMarkersLayer);
        return;
      }

      const clusterIcon = Leaflet.divIcon({
        className: 'igg-cluster-icon',
        html: `<div style="background:#004226;color:#fff;border:2px solid #fff;border-radius:999px;width:34px;height:34px;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;box-shadow:0 2px 8px rgba(0,0,0,.35);">${cluster.points.length}</div>`,
        iconSize: [34, 34],
        iconAnchor: [17, 17]
      });

      const clusterMarker = Leaflet.marker([cluster.lat, cluster.lng], { icon: clusterIcon });
      clusterMarker.bindPopup(buildClusterPopup(cluster));
      clusterMarker.bindTooltip('Double click to split cluster', { direction: 'top' });
      clusterMarker.on('dblclick', () => {
        const nextZoom = Math.min((iggMap.getZoom() || 7) + 2, 13);
        iggMap.setView([cluster.lat, cluster.lng], nextZoom);
        setTimeout(() => {
          renderIggMap(displayPoints, true);
        }, 120);
      });
      clusterMarker.addTo(iggMapMarkersLayer);
    });

    if (!preserveView) {
      const bounds = Leaflet.latLngBounds(displayPoints.map(point => [Number(point.lat), Number(point.lng)]));
      iggMap.fitBounds(bounds, { padding: [20, 20], maxZoom: 13 });
    }
    const iggRenderedPositions = clusters.map(cluster => ({ lat: cluster.lat, lng: cluster.lng }));
    await drawDistrictBoundaries(Leaflet, iggRenderedPositions, iggDistrictBoundaryLayer);
    setTimeout(() => iggMap.invalidateSize(), 80);
  }

  async function filterPointsBySelectedDistrict(points) {
    const selectedDistrictName = getSelectedDistrictName();
    if (!selectedDistrictName) {
      return points;
    }

    await ensureAdmin2GeoJsonLoaded();
    const selectedFeature = findSelectedDistrictFeature(selectedDistrictName);

    const fallbackByName = points.filter(
      point => normalizeText(point.district_name) === normalizeText(selectedDistrictName)
    );

    if (!selectedFeature) {
      return fallbackByName;
    }

    const polygonMatches = points.filter(point =>
      isPointInFeature(Number(point.lat), Number(point.lng), selectedFeature)
    );

    // For selected districts, prefer strict geometry matching to avoid mislabeled points
    // being displayed in the wrong district (e.g., Awaran selection showing Khuzdar area).
    return polygonMatches;
  }

  async function drawDistrictBoundaries(Leaflet, points, boundaryLayer) {
    await ensureAdmin2GeoJsonLoaded();
    if (!pscAdmin2GeoJson || !Array.isArray(pscAdmin2GeoJson.features)) {
      return;
    }

    if (!boundaryLayer) {
      return;
    }

    const selectedDistrictName = getSelectedDistrictName();

    const balochistanFeatures = pscAdmin2GeoJson.features.filter(feature => {
      const adm1Name = normalizeText(feature?.properties?.adm1_name);
      return adm1Name === 'balochistan';
    });

    let selectedFeatures = [];

    if (selectedDistrictName) {
      // A district is explicitly chosen in the filter sidebar � show only that one.
      selectedFeatures = balochistanFeatures.filter(feature => {
        const districtName = normalizeText(feature?.properties?.adm2_name);
        return districtName === normalizeText(selectedDistrictName);
      });
    } else {
      // No filter selected � show ONLY districts that geometrically contain
      // at least one of the currently displayed points. No name-based fallback,
      // no "show everything" fallback � those caused empty districts (e.g. Khuzdar)
      // to render when a point's district_name field was stale/mislabeled.
      selectedFeatures = balochistanFeatures.filter(feature =>
        points.some(point => isPointInFeature(Number(point.lat), Number(point.lng), feature))
      );
    }
    console.log('[DEBUG] Points passed to boundary check:', points);

    balochistanFeatures.forEach(feature => {
      const name = feature?.properties?.adm2_name;
      const matchedPoints = points.filter(point => isPointInFeature(Number(point.lat), Number(point.lng), feature));
      if (matchedPoints.length > 0) {
        console.log(`[DEBUG] District "${name}" matched by:`, matchedPoints);
      }
    });

    console.log(
      '[DEBUG] Districts matched:',
      selectedFeatures.map(f => f?.properties?.adm2_name)
    );
    selectedFeatures.forEach((feature, index) => {
      const color = ['#0b5ba2', '#004226', '#e67825', '#5d6a32', '#a45026', '#f1ce1d'][index % 6];
      Leaflet.geoJSON(feature, {
        style: {
          color,
          weight: 2,
          fillColor: color,
          fillOpacity: 0.08
        },
        onEachFeature: (item, layer) => {
          layer.bindTooltip(escapeHtml(item?.properties?.adm2_name || 'District boundary'), { sticky: true });
        }
      }).addTo(boundaryLayer);
    });
  }

  function getClusterCellSize(zoomLevel) {
    if (zoomLevel >= 12) return 0.01;
    if (zoomLevel >= 10) return 0.02;
    if (zoomLevel >= 9) return 0.04;
    if (zoomLevel >= 8) return 0.06;
    return 0.09;
  }

  async function ensureAdmin2GeoJsonLoaded() {
    if (pscAdmin2GeoJson) {
      return;
    }

    try {
      const response = await fetch(ADMIN2_GEOJSON_URL);
      if (!response.ok) {
        return;
      }
      pscAdmin2GeoJson = await response.json();
    } catch (error) {
      console.error('GeoJSON loading failed', error);
    }
  }

  function normalizeText(value) {
    return String(value || '')
      .trim()
      .toLowerCase()
      .replace(/[^a-z0-9\s]/g, '')
      .replace(/\s+/g, ' ');
  }

  function getSelectedDistrictName() {
    const selectedDistrictId = document.querySelector(selectors.district)?.value;
    if (!selectedDistrictId) {
      return '';
    }

    return allDistricts.find(item => String(item.id) === String(selectedDistrictId))?.name || '';
  }

  function findSelectedDistrictFeature(selectedDistrictName) {
    if (!pscAdmin2GeoJson || !Array.isArray(pscAdmin2GeoJson.features) || !selectedDistrictName) {
      return null;
    }

    const normalizedDistrictAliases = getDistrictNameAliases(selectedDistrictName);

    return (
      pscAdmin2GeoJson.features.find(feature => {
        const adm1Name = normalizeText(feature?.properties?.adm1_name);
        const adm2Name = normalizeText(feature?.properties?.adm2_name);
        return adm1Name === 'balochistan' && normalizedDistrictAliases.includes(adm2Name);
      }) || null
    );
  }

  function getDistrictNameAliases(name) {
    const base = normalizeText(name);
    const aliases = new Set([base]);

    // Common naming variations between local location tables and admin GeoJSON files.
    aliases.add(base.replace(/ district$/g, ''));
    aliases.add(`${base} district`);
    aliases.add(base.replace(/\s+/g, ''));

    const knownAliases = {
      awaran: ['awaran', 'awaraan', 'awaran district', 'district awaran'],
      khuzdar: ['khuzdar', 'khuzdar district', 'district khuzdar'],
      panjgur: ['panjgur', 'panjgoor', 'panjgur district'],
      kech: ['kech', 'turbat', 'kech district'],
      gwadar: ['gwadar', 'gawadar', 'gwadar district'],
      washuk: ['washuk', 'wasuk', 'washuk district']
    };

    if (knownAliases[base]) {
      knownAliases[base].forEach(alias => aliases.add(normalizeText(alias)));
    }

    return Array.from(aliases).filter(Boolean);
  }

  function isPointInFeature(lat, lng, feature) {
    const geometry = feature?.geometry;
    if (!geometry) {
      return false;
    }

    if (geometry.type === 'Polygon') {
      return isPointInPolygonCoordinates(lat, lng, geometry.coordinates);
    }

    if (geometry.type === 'MultiPolygon') {
      return geometry.coordinates.some(polygon => isPointInPolygonCoordinates(lat, lng, polygon));
    }

    return false;
  }

  function isPointInPolygonCoordinates(lat, lng, polygonCoordinates) {
    if (!Array.isArray(polygonCoordinates) || polygonCoordinates.length === 0) {
      return false;
    }

    const outerRing = polygonCoordinates[0] || [];
    if (!isRingContainsPoint(lng, lat, outerRing)) {
      return false;
    }

    for (let index = 1; index < polygonCoordinates.length; index += 1) {
      if (isRingContainsPoint(lng, lat, polygonCoordinates[index] || [])) {
        return false;
      }
    }

    return true;
  }

  function isRingContainsPoint(x, y, ring) {
    if (!Array.isArray(ring) || ring.length < 3) {
      return false;
    }

    let inside = false;
    for (let index = 0, previous = ring.length - 1; index < ring.length; previous = index, index += 1) {
      const xi = Number(ring[index]?.[0]);
      const yi = Number(ring[index]?.[1]);
      const xj = Number(ring[previous]?.[0]);
      const yj = Number(ring[previous]?.[1]);

      const intersects = yi > y !== yj > y && x < ((xj - xi) * (y - yi)) / (yj - yi || 1e-12) + xi;
      if (intersects) {
        inside = !inside;
      }
    }

    return inside;
  }

  function buildPointPopup(point) {
    return `
      <div style="min-width:220px;">
        <strong>Beneficiary:</strong> ${escapeHtml(point.beneficiary_name || 'N/A')}<br>
        <strong>CNIC:</strong> ${escapeHtml(point.cnic || 'N/A')}<br>
        <strong>Head:</strong> ${escapeHtml(point.head_name || 'N/A')}<br>
        <strong>Head CNIC:</strong> ${escapeHtml(point.head_cnic || 'N/A')}
      </div>
    `;
  }

  function buildIggPointPopup(point) {
    return `
      <div style="min-width:220px;">
        <strong>Beneficiary:</strong> ${escapeHtml(point.beneficiary_name || 'N/A')}<br>
        <strong>CNIC:</strong> ${escapeHtml(point.cnic || 'N/A')}<br>
        <strong>Trade:</strong> ${escapeHtml(point.trade || 'N/A')}<br>
        <strong>Head:</strong> ${escapeHtml(point.head_name || 'N/A')}<br>
        <strong>Head CNIC:</strong> ${escapeHtml(point.head_cnic || 'N/A')}
      </div>
    `;
  }

  function buildClusterPopup(cluster) {
    const sample = cluster.points;
    const districts = Array.from(
      new Set(
        cluster.points
          .map(point => (point.district_name ? point.district_name : ''))
          .map(name => String(name).trim())
          .filter(name => name && normalizeText(name) !== 'unknown')
      )
    );
    const sampleRows = sample
      .map(point => `<li>${escapeHtml(point.beneficiary_name || 'N/A')} (${escapeHtml(point.cnic || 'N/A')})</li>`)
      .join('');

    return `
      <div style="min-width:260px;">
        <strong>${cluster.points.length}</strong> beneficiaries in this area<br>
        <small>Single click shows meta, double click splits cluster</small>
        ${districts.length ? `<br><small>District(s): ${escapeHtml(districts.join(', '))}</small>` : ''}
        <div style="max-height:240px;overflow:auto;margin-top:8px;">
          <ul style="margin:0 0 0 18px;padding:0;">${sampleRows}</ul>
        </div>
      </div>
    `;
  }

  function buildSimpleClusters(points, cellSize) {
    const buckets = new Map();

    points.forEach(rawPoint => {
      const point = {
        ...rawPoint,
        lat: Number(rawPoint.lat),
        lng: Number(rawPoint.lng)
      };
      const latKey = Math.floor(point.lat / cellSize);
      const lngKey = Math.floor(point.lng / cellSize);
      const key = `${latKey}:${lngKey}`;

      if (!buckets.has(key)) {
        buckets.set(key, {
          latTotal: 0,
          lngTotal: 0,
          points: []
        });
      }

      const bucket = buckets.get(key);
      bucket.latTotal += point.lat;
      bucket.lngTotal += point.lng;
      bucket.points.push(point);
    });

    return Array.from(buckets.values()).map(bucket => ({
      lat: bucket.latTotal / bucket.points.length,
      lng: bucket.lngTotal / bucket.points.length,
      points: bucket.points
    }));
  }

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function isWithinBalochistan(lat, lng) {
    return (
      lat >= BALOCHISTAN_BOUNDS[0][0] &&
      lat <= BALOCHISTAN_BOUNDS[1][0] &&
      lng >= BALOCHISTAN_BOUNDS[0][1] &&
      lng <= BALOCHISTAN_BOUNDS[1][1]
    );
  }

  function renderFunnelChart(totals) {
    const el = document.querySelector('#analytics_funnel_chart');
    if (!el) return;

    if (funnelChart) {
      funnelChart.destroy();
    }

    const chartConfig = {
      chart: {
        height: 350,
        type: 'bar',
        toolbar: { show: false },
        dropShadow: CHART_SOFT_SHADOW
      },
      series: [{ name: 'Records', data: [totals.pwr, totals.psc, totals.lip, totals.tvet] }],
      plotOptions: {
        bar: { borderRadius: 10, horizontal: false, columnWidth: '55%' }
      },
      colors: ['#0b5ba2'],
      dataLabels: { enabled: false },
      xaxis: {
        categories: ['PWR', 'PSC', 'LIP', 'TVET'],
        labels: { style: { colors: [labelColor, labelColor, labelColor, labelColor], fontFamily, fontSize: '13px' } }
      },
      yaxis: { labels: { style: { colors: labelColor, fontFamily, fontSize: '13px' } } },
      grid: { borderColor, strokeDashArray: 4 }
    };

    funnelChart = new ApexCharts(el, chartConfig);
    funnelChart.render();
  }

  function renderTrendChart(labels, trendData) {
    const el = document.querySelector('#analytics_trend_chart');
    if (!el) return;

    if (trendChart) {
      trendChart.destroy();
    }

    const series = [
      { name: 'PWR', type: 'column', data: trendData.pwr },
      { name: 'PSC', type: 'column', data: trendData.psc },
      { name: 'LIP', type: 'line', data: trendData.lip },
      { name: 'TVET', type: 'line', data: trendData.tvet }
    ];

    const configOptions = {
      chart: { height: 360, type: 'line', toolbar: { show: false }, dropShadow: CHART_SOFT_SHADOW },
      stroke: { width: [0, 0, 3, 3], curve: 'smooth' },
      series,
      colors: ['#0b5ba2', '#004226', '#e67825', '#0b5ba2'],
      plotOptions: { bar: { columnWidth: '45%' } },
      xaxis: {
        categories: labels,
        labels: { style: { colors: Array(labels.length).fill(labelColor), fontFamily, fontSize: '13px' } }
      },
      yaxis: [
        {
          axisTicks: { show: false },
          axisBorder: { show: false },
          labels: { style: { colors: labelColor, fontFamily, fontSize: '13px' } }
        }
      ],
      markers: { size: 4, hover: { size: 6 } },
      grid: { borderColor, strokeDashArray: 4 }
    };

    trendChart = new ApexCharts(el, configOptions);
    trendChart.render();
  }

  function renderStatusDonut(containerId, label, counts, labels) {
    const el = document.querySelector(`#${containerId}`);
    if (!el) return;

    let chart = null;
    if (label === 'PWR') chart = pwrStatusChart;
    if (label === 'PSC') chart = pscStatusChart;
    if (label === 'LIP') chart = lipStatusChart;
    if (label === 'TVET') chart = tvetStatusChart;

    if (chart) {
      chart.destroy();
    }

    const values = labels.map(status => counts[status] || 0);
    const names = labels.map(status => status.replace('_', ' '));
    const colors = ['#0b5ba2', '#e67825', '#004226', '#0b5ba2', '#004226', '#e67825'];

    const chartOptions = {
      chart: { height: 320, type: 'donut', dropShadow: CHART_SOFT_SHADOW },
      series: values,
      labels: names,
      colors: colors.slice(0, names.length),
      legend: { position: 'bottom', labels: { colors: headingColor, useSeriesColors: false } },
      dataLabels: { enabled: true, style: { colors: ['#ffffff'], fontFamily } },
      tooltip: { y: { formatter: val => val.toLocaleString() } }
    };

    const newChart = new ApexCharts(el, chartOptions);
    newChart.render();

    if (label === 'PWR') pwrStatusChart = newChart;
    if (label === 'PSC') pscStatusChart = newChart;
    if (label === 'LIP') lipStatusChart = newChart;
    if (label === 'TVET') tvetStatusChart = newChart;
  }

  function renderDonutChart(containerId, data, customColors = []) {
    const el = document.querySelector(`#${containerId}`);
    if (!el) return;

    if (chartInstances[containerId]) {
      chartInstances[containerId].destroy();
    }

    const labels = Object.keys(data).map(key => key.replace(/_/g, ' '));
    const values = Object.values(data);
    const colors = customColors.length
      ? customColors
      : ['#0b5ba2', '#004226', '#e67825', '#0b5ba2', '#004226', '#e67825'];

    chartInstances[containerId] = new ApexCharts(el, {
      chart: { height: 320, type: 'donut', dropShadow: CHART_SOFT_SHADOW },
      series: values,
      labels,
      colors: colors.slice(0, values.length),
      legend: { position: 'bottom', labels: { colors: headingColor, useSeriesColors: true } },
      dataLabels: { enabled: true, style: { colors: ['#ffffff'], fontFamily } },
      tooltip: { y: { formatter: val => val.toLocaleString() } }
    });
    chartInstances[containerId].render();
  }

  function renderBarChart(containerId, labels, values, customColors = []) {
    const el = document.querySelector(`#${containerId}`);
    if (!el) return;

    if (chartInstances[containerId]) {
      chartInstances[containerId].destroy();
    }

    const colors = customColors.length
      ? customColors
      : labels.map((_, idx) => ['#0b5ba2', '#004226', '#e67825', '#0b5ba2', '#004226', '#e67825'][idx % 6]);

    const isLipBusinessCategories = containerId === 'analytics_lip_business_categories';
    const isIggTrade = containerId === 'analytics_igg_trade';
    const useHorizontalBars = isLipBusinessCategories || isIggTrade;
    const chartHeight = isIggTrade ? Math.max(320, labels.length * 42) : 320;
    const shortenedLabels = labels.map(label => {
      const text = String(label || '');
      if (isIggTrade) {
        return text;
      }
      return text.length > 26 ? `${text.slice(0, 26)}...` : text;
    });

    chartInstances[containerId] = new ApexCharts(el, {
      chart: { height: chartHeight, type: 'bar', toolbar: { show: false }, dropShadow: CHART_SOFT_SHADOW },
      series: [{ name: 'Count', data: values }],
      plotOptions: {
        bar: {
          borderRadius: 10,
          horizontal: useHorizontalBars,
          columnWidth: useHorizontalBars ? '70%' : '60%',
          barHeight: useHorizontalBars ? '62%' : undefined
        }
      },
      dataLabels: { enabled: false },
      xaxis: {
        categories: useHorizontalBars ? labels : shortenedLabels,
        labels: {
          rotate: useHorizontalBars ? 0 : -25,
          hideOverlappingLabels: true,
          trim: !isIggTrade,
          style: { colors: Array(labels.length).fill(labelColor), fontFamily, fontSize: '13px' }
        }
      },
      yaxis: {
        labels: {
          maxWidth: isIggTrade ? 300 : isLipBusinessCategories ? 190 : 140,
          formatter: value => {
            const text = String(value || '');
            if (isIggTrade) {
              return text;
            }
            return text.length > 26 ? `${text.slice(0, 26)}...` : text;
          },
          style: { colors: labelColor, fontFamily, fontSize: '13px' }
        }
      },
      colors,
      tooltip: { y: { formatter: val => val.toLocaleString() } },
      grid: { borderColor, strokeDashArray: 4 }
    });
    chartInstances[containerId].render();
  }

  function destroyContainerCharts(containerId) {
    if (chartInstances[containerId]) {
      chartInstances[containerId].destroy();
      delete chartInstances[containerId];
    }

    if (highchartsInstances[containerId]) {
      highchartsInstances[containerId].destroy();
      delete highchartsInstances[containerId];
    }
  }

function setCoverageBadge(id, meta) {
  const el = document.getElementById(id);
  if (!el) return;
  const total = Number(meta?.total ?? 0);
  const shown = Number(meta?.shown ?? 0);
  const covered = Number(meta?.covered ?? 0);
  el.textContent = `${total}/${covered}`;
  el.title = `${total} total in selection, ${covered} covered (with data), top ${shown} shown in chart`;
}


  function renderIggBarHighChart(containerId, title, labels, values, horizontal = true) {
    const el = document.getElementById(containerId);
    if (!el) return;

    destroyContainerCharts(containerId);

    const categories = (labels || []).map(label => String(label || 'N/A'));
    const seriesData = (values || []).map(value => Number(value || 0));
    const height = horizontal ? Math.max(320, categories.length * 44) : 320;
    const seriesColorsByContainer = {
      analytics_igg_district_wise: '#1d87a8',
      analytics_igg_uc_wise: '#21876f',
      analytics_igg_trade: '#d98531',
      analytics_igg_age_groups: '#738844'
    };
    const seriesColor = seriesColorsByContainer[containerId] || '#1d87a8';

    highchartsInstances[containerId] = Highcharts.chart(containerId, {
      chart: {
        type: 'bar',
        backgroundColor: 'transparent',
        height,
        style: {
          fontFamily
        }
      },
      title: { text: null },
      credits: { enabled: false },
      legend: { enabled: false },
      xAxis: {
        categories,
        lineColor: borderColor,
        tickLength: 0,
        labels: {
          style: {
            color: labelColor,
            fontSize: '12px',
            fontWeight: '500'
          },
          useHTML: true,
          formatter: function () {
            return `<span style="white-space:normal;display:inline-block;max-width:280px;line-height:1.2">${escapeHtml(this.value)}</span>`;
          }
        }
      },
      yAxis: {
        title: { text: null },
        gridLineColor: 'rgba(60, 82, 104, 0.14)',
        labels: {
          style: {
            color: labelColor,
            fontSize: '12px',
            fontWeight: '500'
          }
        }
      },
      tooltip: {
        shared: true,
        useHTML: true,
        backgroundColor: '#ffffff',
        borderColor: 'rgba(24, 70, 104, 0.2)',
        borderRadius: 10,
        shadow: false,
        pointFormatter: function () {
	  return `<span style="color:${this.color}">&#9679;</span> Count: <b>${Number(this.y || 0).toLocaleString()}</b><br/>`;
        }
      },
      plotOptions: {
        series: {
          borderRadius: 7,
          pointPadding: 0.08,
          groupPadding: 0.13,
          animation: false
        }
      },
      colors: [seriesColor],
      series: [
        {
          name: title,
          data: seriesData
        }
      ]
    });
  }

  function renderIggGenderHighChart(containerId, genderData) {
    const el = document.getElementById(containerId);
    if (!el) return;

    destroyContainerCharts(containerId);

    const male = Number(genderData?.male || 0);
    const female = Number(genderData?.female || 0);

    highchartsInstances[containerId] = Highcharts.chart(containerId, {
      chart: {
        type: 'pie',
        backgroundColor: 'transparent',
        height: 320,
        style: {
          fontFamily
        }
      },
      title: { text: null },
      credits: { enabled: false },
      tooltip: {
        backgroundColor: '#ffffff',
        borderColor: 'rgba(24, 70, 104, 0.2)',
        borderRadius: 10,
        shadow: false,
        pointFormat: '<b>{point.y:,.0f}</b> ({point.percentage:.1f}%)'
      },
      plotOptions: {
        pie: {
          innerSize: '62%',
          allowPointSelect: true,
          cursor: 'pointer',
          borderWidth: 2,
          borderColor: '#ffffff',
          dataLabels: {
            enabled: true,
            format: '{point.name}: {point.y:,.0f}',
            style: {
              color: headingColor,
              fontSize: '12px',
              fontWeight: '600',
              textOutline: 'none'
            }
          }
        }
      },
      legend: {
        itemStyle: {
          color: headingColor,
          fontWeight: '500'
        }
      },
      series: [
        {
          name: 'Beneficiaries',
          data: [
            { name: 'Male', y: male, color: '#0b5ba2' },
            { name: 'Female', y: female, color: '#e67825' }
          ]
        }
      ]
    });
  }

  function renderPopulationPyramidHighChart(containerId, ageGroupsByGender) {
    const el = document.getElementById(containerId);
    if (!el) return;

    destroyContainerCharts(containerId);

    const categories = Object.keys(ageGroupsByGender || {});
    const maleData = categories.map(age => -Number(ageGroupsByGender[age]?.male || 0));
    const femaleData = categories.map(age => Number(ageGroupsByGender[age]?.female || 0));
    const maxAbsValue = Math.max(1, ...maleData.map(v => Math.abs(v)), ...femaleData.map(v => Math.abs(v)));

    highchartsInstances[containerId] = Highcharts.chart(containerId, {
      chart: {
        type: 'bar',
        backgroundColor: 'transparent',
        height: Math.max(320, categories.length * 42),
        style: { fontFamily }
      },
      title: { text: null },
      credits: { enabled: false },
      xAxis: [
        {
          categories,
          reversed: false,
          labels: { style: { color: labelColor, fontSize: '12px', fontWeight: '500' } },
          lineColor: borderColor,
          tickLength: 0
        },
        {
          opposite: true,
          reversed: false,
          categories,
          linkedTo: 0,
          labels: { style: { color: labelColor, fontSize: '12px', fontWeight: '500' } }
        }
      ],
      yAxis: {
        title: { text: null },
        min: -maxAbsValue,
        max: maxAbsValue,
        gridLineColor: 'rgba(60, 82, 104, 0.14)',
        labels: {
          formatter: function () {
            return Math.abs(this.value).toLocaleString();
          },
          style: { color: labelColor, fontSize: '12px', fontWeight: '500' }
        }
      },
      plotOptions: {
        series: {
          stacking: 'normal',
          borderRadius: 4,
          animation: false
        }
      },
      tooltip: {
        shared: false,
        useHTML: true,
        backgroundColor: '#ffffff',
        borderColor: 'rgba(24, 70, 104, 0.2)',
        borderRadius: 10,
        shadow: false,
        formatter: function () {
          return `<b>${this.series.name}</b><br/>${this.point.category}: <b>${Math.abs(this.point.y).toLocaleString()}</b>`;
        }
      },
      legend: {
        itemStyle: { color: headingColor, fontWeight: '500' }
      },
      series: [
        { name: 'Male', data: maleData, color: '#1d87a8' },
        { name: 'Female', data: femaleData, color: '#e67825' }
      ]
    });
  }

  function renderModuleBarHighChart(
    containerId,
    title,
    labels,
    values,
    horizontal = true,
    seriesColor = MODULE_PALETTE.blue
  ) {
    const el = document.getElementById(containerId);
    if (!el) return;

    destroyContainerCharts(containerId);

    const categories = (labels || []).map(label => String(label || 'N/A'));
    const seriesData = (values || []).map(value => Number(value || 0));
    const height = horizontal ? Math.max(320, categories.length * 42) : 320;

    highchartsInstances[containerId] = Highcharts.chart(containerId, {
      chart: {
        type: horizontal ? 'bar' : 'column',
        backgroundColor: 'transparent',
        height,
        style: {
          fontFamily
        }
      },
      title: { text: null },
      credits: { enabled: false },
      legend: { enabled: false },
      xAxis: {
        categories,
        lineColor: borderColor,
        tickLength: 0,
        labels: {
          style: {
            color: labelColor,
            fontSize: '12px',
            fontWeight: '500'
          },
          useHTML: true,
          formatter: function () {
            return `<span style="white-space:normal;display:inline-block;max-width:260px;line-height:1.2">${escapeHtml(this.value)}</span>`;
          }
        }
      },
      yAxis: {
        title: { text: null },
        gridLineColor: 'rgba(60, 82, 104, 0.14)',
        labels: {
          style: {
            color: labelColor,
            fontSize: '12px',
            fontWeight: '500'
          }
        }
      },
      tooltip: {
        shared: true,
        useHTML: true,
        backgroundColor: '#ffffff',
        borderColor: 'rgba(24, 70, 104, 0.2)',
        borderRadius: 10,
        shadow: false,
        pointFormatter: function () {
	  return `<span style="color:${this.color}">&#9679;</span> Count: <b>${Number(this.y || 0).toLocaleString()}</b><br/>`;
        }
      },
      plotOptions: {
        series: {
          borderRadius: 7,
          pointPadding: 0.08,
          groupPadding: 0.13,
          animation: false
        }
      },
      colors: [seriesColor],
      series: [
        {
          name: title,
          data: seriesData
        }
      ]
    });
  }

  function renderModuleDonutHighChart(containerId, data) {
    const el = document.getElementById(containerId);
    if (!el) return;

    destroyContainerCharts(containerId);

    const entries = Object.entries(data || {});
    const palette = [
      MODULE_PALETTE.blue,
      MODULE_PALETTE.green,
      MODULE_PALETTE.orange,
      MODULE_PALETTE.olive,
      MODULE_PALETTE.rust,
      MODULE_PALETTE.teal
    ];

    const seriesData = entries.map(([label, value], index) => ({
      name: String(label).replace(/_/g, ' '),
      y: Number(value || 0),
      color: palette[index % palette.length]
    }));

    highchartsInstances[containerId] = Highcharts.chart(containerId, {
      chart: {
        type: 'pie',
        backgroundColor: 'transparent',
        height: 320,
        style: {
          fontFamily
        }
      },
      title: { text: null },
      credits: { enabled: false },
      tooltip: {
        backgroundColor: '#ffffff',
        borderColor: 'rgba(24, 70, 104, 0.2)',
        borderRadius: 10,
        shadow: false,
        pointFormat: '<b>{point.y:,.0f}</b> ({point.percentage:.1f}%)'
      },
      plotOptions: {
        pie: {
          innerSize: '62%',
          allowPointSelect: true,
          cursor: 'pointer',
          borderWidth: 2,
          borderColor: '#ffffff',
          dataLabels: {
            enabled: true,
            format: '{point.name}: {point.y:,.0f}',
            style: {
              color: headingColor,
              fontSize: '12px',
              fontWeight: '600',
              textOutline: 'none'
            }
          }
        }
      },
      legend: {
        itemStyle: {
          color: headingColor,
          fontWeight: '500'
        }
      },
      series: [
        {
          name: 'Count',
          data: seriesData
        }
      ]
    });
  }

  function renderModuleStatusHighChart(containerId, counts, statuses) {
    const statusMap = {};
    (statuses || []).forEach(status => {
      statusMap[status] = Number(counts?.[status] || 0);
    });
    renderModuleDonutHighChart(containerId, statusMap);
  }

  function renderSummaryFunnelHighChart(containerId, totals) {
    const el = document.getElementById(containerId);
    if (!el) return;

    destroyContainerCharts(containerId);

    if (funnelChart) {
      funnelChart.destroy();
      funnelChart = null;
    }

    const steps = [
      { name: 'Ultra Poor Identified', value: Number(totals?.pwr || 0), color: MODULE_PALETTE.blue },
      { name: 'Ultra Poor Validated', value: Number(totals?.psc || 0), color: MODULE_PALETTE.orange },
      { name: 'LIPs Developed', value: Number(totals?.lip || 0), color: MODULE_PALETTE.teal },
      { name: 'IGG Distributed', value: Number(totals?.igg || 0), color: MODULE_PALETTE.green }
    ];

    const maxValue = Math.max(...steps.map(s => s.value), 1);
    const MIN_WIDTH_PCT = 45;
    const MAX_WIDTH_PCT = 100;
    const BAND_HEIGHT = 78;
    const GAP = 3;

    let previousWidth = MAX_WIDTH_PCT;
    const widths = steps.map(step => {
      const ratio = step.value / maxValue;
      let width = MIN_WIDTH_PCT + ratio * (MAX_WIDTH_PCT - MIN_WIDTH_PCT);
      width = Math.min(width, previousWidth);
      previousWidth = width;
      return width;
    });

    // Pair each step with its own width, then reverse the pairs together
    // so IGG (last/smallest) renders at top and PWR (first/largest) renders at bottom,
    // while each box keeps its own original width.
    const orderedPairs = steps.map((step, index) => ({ step, width: widths[index] })).reverse();

    let html = `<div style="text-align:center;font-family:${fontFamily};font-weight:700;color:${headingColor};font-size:15px;margin-bottom:14px;"></div>`;
    html += `<div style="display:flex;flex-direction:column;align-items:center;gap:${GAP}px;width:100%;">`;

    orderedPairs.forEach((pair, index) => {
      const topWidth = index === 0 ? pair.width : orderedPairs[index - 1].width;
      const bottomWidth = pair.width;
      const topInset = (100 - topWidth) / 2;
      const bottomInset = (100 - bottomWidth) / 2;
      const clipPath = `polygon(${topInset}% 0%, ${100 - topInset}% 0%, ${100 - bottomInset}% 100%, ${bottomInset}% 100%)`;

      html += `
      <div style="
        position:relative;
        width:100%;
        height:${BAND_HEIGHT}px;
        background:${pair.step.color};
        clip-path:${clipPath};
        display:flex;
        align-items:center;
        justify-content:center;
      ">
        <div style="text-align:center;line-height:1.3;">
          <div style="font-size:19px;font-weight:800;color:#ffffff;">${pair.step.value.toLocaleString()}</div>
          <div style="font-size:12px;font-weight:600;color:#ffffff;opacity:0.92;">${pair.step.name}</div>
        </div>
      </div>
    `;
    });

    html += `</div>`;

    el.innerHTML = `<div style="width:100%;display:flex;flex-direction:column;align-items:center;padding:10px 0;">${html}</div>`;
  }

  function renderModuleDistributionChart(totals) {
    const el = document.querySelector('#analytics_module_distribution');
    if (!el) return;

    if (moduleDistributionChart) {
      moduleDistributionChart.destroy();
    }

    const labels = ['PWR', 'PSC', 'LIP', 'TVET'];
    const values = [totals.pwr, totals.psc, totals.lip, totals.tvet];
    moduleDistributionChart = new ApexCharts(el, {
      chart: { height: 320, type: 'donut', dropShadow: CHART_SOFT_SHADOW },
      series: values,
      labels,
      colors: ['#0b5ba2', '#004226', '#e67825', '#0b5ba2'],
      legend: { position: 'bottom', labels: { colors: headingColor, useSeriesColors: true } },
      dataLabels: { enabled: true, style: { colors: ['#ffffff'], fontFamily } },
      tooltip: { y: { formatter: val => val.toLocaleString() } }
    });
    moduleDistributionChart.render();
  }

  function renderConversionRadial(conversion, totals) {
    const el = document.querySelector('#analytics_conversion_radial');
    if (!el) return;

    if (conversionRadialChart) {
      conversionRadialChart.destroy();
    }

    conversionRadialChart = new ApexCharts(el, {
      chart: { height: 320, type: 'radialBar', dropShadow: CHART_SOFT_SHADOW },
      series: [
        percentValue(conversion.pwr_with_psc, totals.pwr),
        percentValue(conversion.psc_with_lip, totals.psc),
        percentValue(conversion.pwr_with_lip, totals.pwr)
      ],
      labels: ['PWR?PSC', 'PSC?LIP', 'PWR?LIP'],
      colors: ['#0b5ba2', '#004226', '#e67825'],
      plotOptions: {
        radialBar: {
          hollow: { size: '35%' },
          dataLabels: {
            value: { fontSize: '1rem', color: headingColor, formatter: val => `${val.toFixed(0)}%` },
            name: { fontSize: '0.85rem', color: headingColor }
          }
        }
      },
      legend: {
        position: 'bottom',
        labels: { colors: headingColor, useSeriesColors: true }
      }
    });
    conversionRadialChart.render();
  }

  function percentValue(value, total) {
    if (!total || total === 0) {
      return 0;
    }
    return Math.round((value / total) * 100);
  }

  function renderStatusStackedBar(statusBreakdown) {
    const el = document.querySelector('#analytics_status_bar');
    if (!el) return;

    if (statusBarChart) {
      statusBarChart.destroy();
    }

    const modules = ['PWR', 'PSC', 'LIP', 'TVET'];
    const statusKeys = ['draft', 'pending', 'forwarded', 'under_review', 'approved', 'rejected'];
    const statusColors = ['#0b5ba2', '#e67825', '#004226', '#0b5ba2', '#004226', '#e67825'];
    const series = statusKeys.map((status, index) => {
      return {
        name: status.replace('_', ' '),
        data: [
          statusBreakdown.pwr[status] || 0,
          statusBreakdown.psc[status] || 0,
          statusBreakdown.lip[status] || 0,
          statusBreakdown.tvet[status] || 0
        ],
        color: statusColors[index]
      };
    });

    statusBarChart = new ApexCharts(el, {
      chart: { height: 320, type: 'bar', stacked: true, toolbar: { show: false }, dropShadow: CHART_SOFT_SHADOW },
      plotOptions: { bar: { horizontal: false, borderRadius: 6, columnWidth: '60%' } },
      stroke: { width: 1, colors: ['transparent'] },
      series,
      xaxis: {
        categories: modules,
        labels: { style: { colors: [labelColor, labelColor, labelColor, labelColor], fontFamily, fontSize: '13px' } }
      },
      yaxis: { labels: { style: { colors: labelColor, fontFamily, fontSize: '13px' } } },
      legend: { position: 'bottom', labels: { colors: headingColor, useSeriesColors: true } },
      tooltip: { y: { formatter: val => val.toLocaleString() } },
      grid: { borderColor, strokeDashArray: 4 }
    });
    statusBarChart.render();
  }

  function renderWealthChart(data) {
    const el = document.querySelector('#analytics_wealth_breakdown');
    if (!el) return;

    if (wealthChart) {
      wealthChart.destroy();
    }

    const labels = Object.keys(data).map(key => key.replace('_', ' '));
    const values = Object.values(data);
    const colors = ['#0b5ba2', '#004226', '#e67825', '#0b5ba2'];

    wealthChart = new ApexCharts(el, {
      chart: { height: 320, type: 'pie', dropShadow: CHART_SOFT_SHADOW },
      series: values,
      labels,
      colors,
      legend: { position: 'bottom', labels: { colors: headingColor, useSeriesColors: true } },
      dataLabels: { enabled: true, style: { colors: ['#ffffff'], fontFamily }, formatter: val => `${val.toFixed(1)}%` },
      tooltip: { y: { formatter: val => val.toLocaleString() } }
    });

    wealthChart.render();
  }

  function formatPercent(value, total) {
    if (!total || total === 0) {
      return '0%';
    }
    return `${Math.round((value / total) * 100)}%`;
  }

  function renderTopDistricts(list) {
    const tbody = document.getElementById('analytics_top_districts');
    if (!tbody) return;

    if (!list.length) {
      tbody.innerHTML = '<tr><td colspan="3" class="text-center py-4">No data available</td></tr>';
      return;
    }

    tbody.innerHTML = list
      .map(
        (item, index) => `
      <tr>
        <td>${index + 1}</td>
        <td>${item.name}</td>
        <td class="text-end">${item.total.toLocaleString()}</td>
      </tr>
    `
      )
      .join('');
  }

  function resetFilters() {
    $(selectors.district).val(null).trigger('change');
     $(selectors.cluster).val(null).trigger('change'); 
    $(selectors.tehsil).val(null).trigger('change');
    $(selectors.uc).val(null).trigger('change');
    $(selectors.village).val(null).trigger('change');
    $(selectors.status).val(null).trigger('change');
    $(selectors.wealth).val(null).trigger('change');
    document.querySelector(selectors.tehsil).disabled = true;
    document.querySelector(selectors.uc).disabled = true;
    document.querySelector(selectors.village).disabled = true;
    fetchAnalyticsData();
  }
})();
