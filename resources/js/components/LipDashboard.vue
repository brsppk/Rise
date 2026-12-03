<template>
  <div class="lip-dashboard">
    <!-- Filters Section -->
    <div class="card mb-4">
      <div class="card-header d-flex align-items-center">
        <i class="ri-filter-3-line me-2" style="color: #696cff;"></i>
        <h5 class="card-title mb-0">LIP Dashboard Filters</h5>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="lip_districts_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select District</option>
                <option v-for="district in districts" :key="district.id" :value="district.id">
                  {{ district.name }}
                </option>
              </select>
              <label for="lip_districts_select">
                <i class="ri-map-pin-line me-1"></i> District
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="lip_tehsils_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedDistrict">
                <option value="">Select Tehsil</option>
                <option v-for="tehsil in filteredTehsils" :key="tehsil.id" :value="tehsil.id">
                  {{ tehsil.name }}
                </option>
              </select>
              <label for="lip_tehsils_select">
                <i class="ri-building-line me-1"></i> Tehsil
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="lip_ucs_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedTehsil">
                <option value="">Select UC</option>
                <option v-for="uc in filteredUcs" :key="uc.id" :value="uc.id">
                  {{ uc.name }}
                </option>
              </select>
              <label for="lip_ucs_select">
                <i class="ri-community-line me-1"></i> UC
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="lip_villages_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedUc">
                <option value="">Select Village</option>
                <option v-for="village in filteredVillages" :key="village.id" :value="village.id">
                  {{ village.name }}
                </option>
              </select>
              <label for="lip_villages_select">
                <i class="ri-home-4-line me-1"></i> Village
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="lip_status_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select Status</option>
                <option v-for="(label, value) in lipStatuses" :key="value" :value="value">
                  {{ label }}
                </option>
              </select>
              <label for="lip_status_select">
                <i class="ri-checkbox-circle-line me-1"></i> Status
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="lip_gender_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select Gender</option>
                <option v-for="(label, value) in genders" :key="value" :value="value">
                  {{ label }}
                </option>
              </select>
              <label for="lip_gender_select">
                <i class="ri-user-line me-1"></i> Gender
              </label>
            </div>
          </div>
          
          <div class="col-12">
            <div class="d-flex justify-content-end gap-2">
              <button type="button" @click="resetFilters" class="btn btn-outline-secondary">
                <i class="ri-refresh-line me-1"></i> Reset
              </button>
              <button type="button" @click="applyFilters" class="btn btn-primary">
                <i class="ri-search-line me-1"></i> Apply Filters
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Stats Cards - Status Focus -->
    <div class="row g-4 mb-4">
      <div class="col-sm-6 col-xl-3">
        <div class="card card-hover">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0 me-3">
                <div class="avatar avatar-lg bg-primary bg-opacity-10 rounded-3 p-2">
                  <i class="ri-file-list-3-line text-primary" style="font-size: 2rem;"></i>
                </div>
              </div>
              <div class="flex-grow-1">
                <p class="text-muted mb-0 small">Total Applications</p>
                <h3 class="mb-0 fw-bold">{{ formatNumber(totalSubmissions) }}</h3>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-3">
        <div class="card card-hover">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0 me-3">
                <div class="avatar avatar-lg bg-success bg-opacity-10 rounded-3 p-2">
                  <i class="ri-check-double-line text-success" style="font-size: 2rem;"></i>
                </div>
              </div>
              <div class="flex-grow-1">
                <p class="text-muted mb-0 small">Approved</p>
                <h3 class="mb-0 fw-bold">{{ formatNumber(approvedCount) }}</h3>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-3">
        <div class="card card-hover">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0 me-3">
                <div class="avatar avatar-lg bg-info bg-opacity-10 rounded-3 p-2">
                  <i class="ri-send-plane-line text-info" style="font-size: 2rem;"></i>
                </div>
              </div>
              <div class="flex-grow-1">
                <p class="text-muted mb-0 small">Forwarded</p>
                <h3 class="mb-0 fw-bold">{{ formatNumber(forwardedCount) }}</h3>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-3">
        <div class="card card-hover">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0 me-3">
                <div class="avatar avatar-lg bg-danger bg-opacity-10 rounded-3 p-2">
                  <i class="ri-eye-line text-danger" style="font-size: 2rem;"></i>
                </div>
              </div>
              <div class="flex-grow-1">
                <p class="text-muted mb-0 small">Under Review</p>
                <h3 class="mb-0 fw-bold">{{ formatNumber(underReviewCount) }}</h3>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Business Analysis Table -->
    <div class="row g-4 mb-4">
      <div class="col-12">
        <div class="card">
          <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">
              <i class="ri-store-2-line me-2 text-primary"></i>
              Top Businesses by Applications
            </h5>
            <span class="badge bg-primary bg-opacity-10 text-primary">{{ topBusinesses.length }} Businesses</span>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover table-striped mb-0">
                <thead class="table-light">
                  <tr>
                    <th class="ps-4">#</th>
                    <th>Business Name</th>
                    <th class="text-center">Applications</th>
                    <th class="text-center">Approved</th>
                    <th class="text-center">Forwarded</th>
                    <th class="text-center">Under Review</th>
                    <th class="text-center">Pending</th>
                    <th class="text-center">Rejected</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(business, i) in topBusinesses" :key="i">
                    <td class="ps-4">{{ i+1 }}</td>
                    <td>
                      <i class="ri-store-line me-2 text-primary"></i>
                      <strong>{{ business.business_name || 'N/A' }}</strong>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-primary">{{ business.applications }}</span>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-success">{{ business.approved_count || 0 }}</span>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-info">{{ business.forwarded_count || 0 }}</span>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-danger">{{ business.under_review_count || 0 }}</span>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-warning">{{ business.pending_count || 0 }}</span>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-dark">{{ business.rejected_count || 0 }}</span>
                    </td>
                  </tr>
                  <tr v-if="!topBusinesses.length">
                    <td colspan="8" class="text-center py-4 text-muted">
                      <i class="ri-inbox-line me-2"></i> No business data available
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Gender & Age Charts -->
    <div class="row g-4 mb-4">
      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-user-line me-2 text-primary"></i>
              Gender Distribution
            </h5>
          </div>
          <div class="card-body">
            <div v-if="showGenderChart" style="height: 300px;">
              <canvas :key="genderChartKey" id="genderChart"></canvas>
            </div>
            <div v-else class="text-center py-5">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <p class="text-muted mt-2">Loading gender data...</p>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-pie-chart-2-line me-2 text-primary"></i>
              Age Distribution
            </h5>
          </div>
          <div class="card-body">
            <div v-if="showAgeChart" style="height: 300px;">
              <canvas :key="ageChartKey" id="ageChart"></canvas>
            </div>
            <div v-else class="text-center py-5">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <p class="text-muted mt-2">Loading age data...</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Skills & Materials Charts -->
    <div class="row g-4 mb-4">
      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-tools-line me-2 text-primary"></i>
              Skills Analysis
            </h5>
          </div>
          <div class="card-body">
            <div v-if="showSkillsChart" style="height: 300px;">
              <canvas :key="skillsChartKey" id="skillsChart"></canvas>
            </div>
            <div v-else class="text-center py-5">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <p class="text-muted mt-2">Loading skills data...</p>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-package-line me-2 text-primary"></i>
              Materials Required
            </h5>
          </div>
          <div class="card-body">
            <div v-if="showMaterialsChart" style="height: 300px;">
              <canvas :key="materialsChartKey" id="materialsChart"></canvas>
            </div>
            <div v-else class="text-center py-5">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <p class="text-muted mt-2">Loading materials data...</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Status Overview & Location Stats -->
    <div class="row g-4 mb-4">
      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-checkbox-circle-line me-2 text-success"></i>
              Status Overview
            </h5>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-4">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Approved</p>
                  <h4 class="mb-0 fw-bold text-success">{{ formatNumber(approvedCount) }}</h4>
                </div>
              </div>
              <div class="col-4">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Forwarded</p>
                  <h4 class="mb-0 fw-bold text-info">{{ formatNumber(forwardedCount) }}</h4>
                </div>
              </div>
              <div class="col-4">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Under Review</p>
                  <h4 class="mb-0 fw-bold text-danger">{{ formatNumber(underReviewCount) }}</h4>
                </div>
              </div>
              <div class="col-4">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Pending</p>
                  <h4 class="mb-0 fw-bold text-warning">{{ formatNumber(pendingCount) }}</h4>
                </div>
              </div>
              <div class="col-4">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Rejected</p>
                  <h4 class="mb-0 fw-bold text-dark">{{ formatNumber(rejectedCount) }}</h4>
                </div>
              </div>
              <div class="col-4">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Draft</p>
                  <h4 class="mb-0 fw-bold text-secondary">{{ formatNumber(draftCount) }}</h4>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-map-pin-2-fill me-2 text-primary"></i>
              Location Coverage
            </h5>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-6">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Districts</p>
                  <h4 class="mb-0 fw-bold text-primary">{{ formatNumber(locationCounts.districts) }}</h4>
                </div>
              </div>
              <div class="col-6">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Tehsils</p>
                  <h4 class="mb-0 fw-bold text-success">{{ formatNumber(locationCounts.tehsils) }}</h4>
                </div>
              </div>
              <div class="col-6">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">UCs</p>
                  <h4 class="mb-0 fw-bold text-info">{{ formatNumber(locationCounts.ucs) }}</h4>
                </div>
              </div>
              <div class="col-6">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Villages</p>
                  <h4 class="mb-0 fw-bold text-warning">{{ formatNumber(locationCounts.villages) }}</h4>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Top Districts Table -->
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">
              <i class="ri-trophy-line me-2 text-primary"></i>
              Top Districts
            </h5>
            <span class="badge bg-primary bg-opacity-10 text-primary">{{ topDistricts.length }} Districts</span>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover table-striped mb-0">
                <thead class="table-light">
                  <tr>
                    <th class="ps-4">#</th>
                    <th>District Name</th>
                    <th class="text-end pe-4">Applications</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(d, i) in topDistricts" :key="i">
                    <td class="ps-4">
                      <span class="badge" :class="i === 0 ? 'bg-warning' : i === 1 ? 'bg-secondary' : i === 2 ? 'bg-danger' : 'bg-light text-dark'">
                        {{ i+1 }}
                      </span>
                    </td>
                    <td>
                      <i class="ri-map-pin-line me-2 text-primary"></i>
                      {{ d.name }}
                    </td>
                    <td class="text-end pe-4 fw-bold">{{ formatNumber(d.total) }}</td>
                  </tr>
                  <tr v-if="!topDistricts.length">
                    <td colspan="3" class="text-center py-4 text-muted">
                      <i class="ri-inbox-line me-2"></i> No data available
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import Chart from 'chart.js/auto'

export default {
  name: 'LIPDashboard',
  data() {
    return {
      districts: [],
      allTehsils: [],
      allUcs: [],
      allVillages: [],
      filteredTehsils: [],
      filteredUcs: [],
      filteredVillages: [],
      selectedDistrict: '',
      selectedTehsil: '',
      selectedUc: '',
      selectedVillage: '',
      selectedStatus: '',
      selectedGender: '',
      
      lipStatuses: {},
      genders: {},
      
      // Dashboard data
      totalSubmissions: 0,
      approvedCount: 0,
      pendingCount: 0,
      underReviewCount: 0,
      forwardedCount: 0,
      rejectedCount: 0,
      draftCount: 0,
      
      locationCounts: {},
      topDistricts: [],
      topBusinesses: [],
      skillsData: {},
      materialsData: {},
      genderData: {},
      ageData: {},
      
      // Chart flags
      showGenderChart: false,
      showAgeChart: false,
      showSkillsChart: false,
      showMaterialsChart: false,
      
      // Chart keys for re-render
      genderChartKey: 0,
      ageChartKey: 0,
      skillsChartKey: 0,
      materialsChartKey: 0,
      
      // Chart instances
      genderChart: null,
      ageChart: null,
      skillsChart: null,
      materialsChart: null,
    }
  },
  
  mounted() {
    this.fetchFilters()
    this.fetchDashboardData()
    this.initSelect2()
  },
  
  beforeUnmount() {
    this.destroyCharts()
  },
  
  methods: {
    formatNumber(num) {
      if (!num) return '0'
      return new Intl.NumberFormat().format(num)
    },
    
    destroyCharts() {
      if (this.genderChart) {
        this.genderChart.destroy()
        this.genderChart = null
      }
      if (this.ageChart) {
        this.ageChart.destroy()
        this.ageChart = null
      }
      if (this.skillsChart) {
        this.skillsChart.destroy()
        this.skillsChart = null
      }
      if (this.materialsChart) {
        this.materialsChart.destroy()
        this.materialsChart = null
      }
    },
    
    initSelect2() {
      setTimeout(() => {
        const selectors = '#lip_districts_select, #lip_tehsils_select, #lip_ucs_select, #lip_villages_select, #lip_status_select, #lip_gender_select'
        $(selectors).select2({
          placeholder: 'Select option',
          allowClear: true,
          width: '100%'
        })

        $('#lip_districts_select').on('change', (e) => {
          this.selectedDistrict = e.target.value
          this.onDistrictChange()
        })
        $('#lip_tehsils_select').on('change', (e) => {
          this.selectedTehsil = e.target.value
          this.onTehsilChange()
        })
        $('#lip_ucs_select').on('change', (e) => {
          this.selectedUc = e.target.value
          this.onUcChange()
        })
        $('#lip_villages_select').on('change', (e) => {
          this.selectedVillage = e.target.value
          this.onVillageChange()
        })
        $('#lip_status_select').on('change', (e) => {
          this.selectedStatus = e.target.value
          this.applyFilters()
        })
        $('#lip_gender_select').on('change', (e) => {
          this.selectedGender = e.target.value
          this.applyFilters()
        })
      }, 300)
    },
    
    async fetchFilters() {
      try {
        const res = await fetch('/dashboard/lip/filters')
        const data = await res.json()
        if (data.success) {
          this.districts = data.districts || []
          this.allTehsils = data.tehsils || []
          this.allUcs = data.ucs || []
          this.allVillages = data.villages || []
          this.lipStatuses = data.lip_statuses || {}
          this.genders = data.genders || {}
        }
      } catch(e) {
        console.error('Error fetching filters:', e)
      }
    },
    
    onDistrictChange() {
      this.selectedTehsil = ''
      this.selectedUc = ''
      this.selectedVillage = ''
      this.filteredTehsils = this.selectedDistrict 
        ? this.allTehsils.filter(t => t.parent_id == this.selectedDistrict) 
        : []
      this.filteredUcs = []
      this.filteredVillages = []
      $('#lip_tehsils_select, #lip_ucs_select, #lip_villages_select').val(null).trigger('change')
      this.applyFilters()
    },
    
    onTehsilChange() {
      this.selectedUc = ''
      this.selectedVillage = ''
      this.filteredUcs = this.selectedTehsil 
        ? this.allUcs.filter(u => u.parent_id == this.selectedTehsil) 
        : []
      this.filteredVillages = []
      $('#lip_ucs_select, #lip_villages_select').val(null).trigger('change')
      this.applyFilters()
    },
    
    onUcChange() {
      this.selectedVillage = ''
      this.filteredVillages = this.selectedUc 
        ? this.allVillages.filter(v => v.parent_id == this.selectedUc) 
        : []
      $('#lip_villages_select').val(null).trigger('change')
      this.applyFilters()
    },
    
    onVillageChange() {
      this.applyFilters()
    },
    
    async fetchDashboardData() {
      try {
        const params = new URLSearchParams()
        if (this.selectedDistrict) params.append('districts', this.selectedDistrict)
        if (this.selectedTehsil) params.append('tehsils', this.selectedTehsil)
        if (this.selectedUc) params.append('ucs', this.selectedUc)
        if (this.selectedVillage) params.append('villages', this.selectedVillage)
        if (this.selectedStatus) params.append('statuses', this.selectedStatus)
        if (this.selectedGender) params.append('genders', this.selectedGender)

        const res = await fetch(`/dashboard/lip/data?${params.toString()}`)
        const result = await res.json()

        if (result.success) {
          const data = result.data
          
          // Status counts
          this.totalSubmissions = data.total_submissions || 0
          this.approvedCount = data.status_breakdown?.approved || 0
          this.pendingCount = data.status_breakdown?.pending || 0
          this.underReviewCount = data.status_breakdown?.under_review || 0
          this.forwardedCount = data.status_breakdown?.forwarded || 0
          this.rejectedCount = data.status_breakdown?.rejected || 0
          this.draftCount = data.status_breakdown?.draft || 0
          
          // Location & Districts
          this.locationCounts = data.location_counts || {}
          this.topDistricts = data.top_districts || []
          
          // Business Analysis
          this.topBusinesses = data.top_businesses || []
          
          // Skills
          this.skillsData = data.skills_data || {}
          
          // Materials
          this.materialsData = data.materials_data || {}
          
          // Gender & Age
          this.genderData = data.gender_breakdown || {}
          this.ageData = data.age_categories || {}

          // Force charts re-render
          this.showGenderChart = false
          this.showAgeChart = false
          this.showSkillsChart = false
          this.showMaterialsChart = false
          
          this.genderChartKey++
          this.ageChartKey++
          this.skillsChartKey++
          this.materialsChartKey++
          
          this.$nextTick(() => {
            this.showGenderChart = true
            this.showAgeChart = true
            this.showSkillsChart = true
            this.showMaterialsChart = true
            this.$nextTick(() => {
              this.renderGenderChart()
              this.renderAgeChart()
              this.renderSkillsChart()
              this.renderMaterialsChart()
            })
          })
        }
      } catch(e) {
        console.error('Error fetching dashboard data:', e)
      }
    },
    
    renderGenderChart() {
      const canvas = document.getElementById('genderChart')
      if (!canvas) return

      try {
        if (this.genderChart) {
          this.genderChart.destroy()
          this.genderChart = null
        }

        const labels = {
          'male': 'Male',
          'female': 'Female',
          'other': 'Other'
        }

        const data = Object.keys(this.genderData).map(key => ({
          label: labels[key] || key,
          value: this.genderData[key] || 0
        }))

        const chartLabels = data.map(d => d.label)
        const chartValues = data.map(d => d.value)

        if (chartLabels.length === 0 || chartValues.every(v => v === 0)) {
          this.genderChart = new Chart(canvas, {
            type: 'doughnut',
            data: {
              labels: ['No Data'],
              datasets: [{
                data: [1],
                backgroundColor: ['#e9ecef'],
                borderWidth: 2
              }]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: {
                  position: 'bottom',
                  labels: { font: { size: 10 } }
                }
              }
            }
          })
          return
        }

        const colors = {
          'male': '#0d6efd',
          'female': '#dc3545',
          'other': '#6c757d'
        }

        const backgroundColors = chartLabels.map(label => colors[label.toLowerCase()] || '#696cff')

        this.genderChart = new Chart(canvas, {
          type: 'doughnut',
          data: {
            labels: chartLabels,
            datasets: [{
              data: chartValues,
              backgroundColor: backgroundColors,
              borderWidth: 2,
              borderColor: '#ffffff'
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                position: 'bottom',
                labels: {
                  font: { size: 11 },
                  padding: 12,
                  usePointStyle: true,
                  pointStyle: 'circle'
                }
              },
              tooltip: {
                callbacks: {
                  label: function(context) {
                    const label = context.label || ''
                    const value = context.parsed || 0
                    const total = context.dataset.data.reduce((a, b) => a + b, 0)
                    const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0
                    return `${label}: ${value} (${percentage}%)`
                  }
                }
              }
            }
          }
        })
      } catch(e) {
        console.error('Gender chart error:', e)
      }
    },
    
    renderAgeChart() {
      const canvas = document.getElementById('ageChart')
      if (!canvas) return

      try {
        if (this.ageChart) {
          this.ageChart.destroy()
          this.ageChart = null
        }

        const labels = {
          'below_18': 'Below 18',
          '18_to_25': '18-25',
          '26_to_35': '26-35',
          '36_to_45': '36-45',
          '46_to_55': '46-55',
          'above_55': '55+'
        }

        const data = Object.keys(this.ageData).map(key => ({
          label: labels[key] || key,
          value: this.ageData[key] || 0
        }))

        const chartLabels = data.map(d => d.label)
        const chartValues = data.map(d => d.value)

        if (chartLabels.length === 0 || chartValues.every(v => v === 0)) {
          this.ageChart = new Chart(canvas, {
            type: 'bar',
            data: {
              labels: ['No Data'],
              datasets: [{
                label: 'Number of People',
                data: [0],
                backgroundColor: ['#e9ecef'],
                borderRadius: 8
              }]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: { display: false }
              }
            }
          })
          return
        }

        const colors = ['#ff6b6b', '#ff9f43', '#ffc107', '#2ed573', '#4a7aff', '#696cff']

        this.ageChart = new Chart(canvas, {
          type: 'bar',
          data: {
            labels: chartLabels,
            datasets: [{
              label: 'Number of People',
              data: chartValues,
              backgroundColor: colors.slice(0, chartLabels.length),
              borderRadius: 8,
              borderSkipped: false
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: {
                callbacks: {
                  label: function(context) {
                    return `People: ${context.parsed.y}`
                  }
                }
              }
            },
            scales: {
              y: {
                beginAtZero: true,
                grid: {
                  color: 'rgba(0, 0, 0, 0.05)'
                }
              },
              x: {
                grid: {
                  display: false
                }
              }
            }
          }
        })
      } catch(e) {
        console.error('Age chart error:', e)
      }
    },
    
    renderSkillsChart() {
      const canvas = document.getElementById('skillsChart')
      if (!canvas) return

      try {
        if (this.skillsChart) {
          this.skillsChart.destroy()
          this.skillsChart = null
        }

        const labels = Object.keys(this.skillsData)
        const values = Object.values(this.skillsData)

        if (labels.length === 0 || values.every(v => v === 0)) {
          this.skillsChart = new Chart(canvas, {
            type: 'bar',
            data: {
              labels: ['No Skills Data'],
              datasets: [{
                label: 'Number of People',
                data: [0],
                backgroundColor: ['#e9ecef'],
                borderRadius: 8
              }]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: { display: false }
              }
            }
          })
          return
        }

        const colors = ['#696cff', '#ff9f43', '#00cfe8', '#ff6b6b', '#2ed573', '#ff9ff3', '#54a0ff', '#5f27cd']

        this.skillsChart = new Chart(canvas, {
          type: 'bar',
          data: {
            labels: labels,
            datasets: [{
              label: 'Number of People',
              data: values,
              backgroundColor: colors.slice(0, labels.length),
              borderRadius: 8,
              borderSkipped: false
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: {
                callbacks: {
                  label: function(context) {
                    return `People: ${context.parsed.y}`
                  }
                }
              }
            },
            scales: {
              y: {
                beginAtZero: true,
                grid: {
                  color: 'rgba(0, 0, 0, 0.05)'
                }
              },
              x: {
                grid: {
                  display: false
                }
              }
            }
          }
        })
      } catch(e) {
        console.error('Skills chart error:', e)
      }
    },
    
    renderMaterialsChart() {
      const canvas = document.getElementById('materialsChart')
      if (!canvas) return

      try {
        if (this.materialsChart) {
          this.materialsChart.destroy()
          this.materialsChart = null
        }

        const labels = Object.keys(this.materialsData)
        const values = Object.values(this.materialsData)

        if (labels.length === 0 || values.every(v => v === 0)) {
          this.materialsChart = new Chart(canvas, {
            type: 'bar',
            data: {
              labels: ['No Materials Data'],
              datasets: [{
                label: 'Number of Requests',
                data: [0],
                backgroundColor: ['#e9ecef'],
                borderRadius: 8
              }]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: { display: false }
              }
            }
          })
          return
        }

        const colors = ['#ff6b6b', '#ff9f43', '#ffc107', '#2ed573', '#4a7aff', '#696cff', '#54a0ff', '#00cfe8']

        this.materialsChart = new Chart(canvas, {
          type: 'bar',
          data: {
            labels: labels,
            datasets: [{
              label: 'Number of Requests',
              data: values,
              backgroundColor: colors.slice(0, labels.length),
              borderRadius: 8,
              borderSkipped: false
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: {
                callbacks: {
                  label: function(context) {
                    return `Requests: ${context.parsed.y}`
                  }
                }
              }
            },
            scales: {
              y: {
                beginAtZero: true,
                grid: {
                  color: 'rgba(0, 0, 0, 0.05)'
                }
              },
              x: {
                grid: {
                  display: false
                }
              }
            }
          }
        })
      } catch(e) {
        console.error('Materials chart error:', e)
      }
    },
    
    applyFilters() {
      this.fetchDashboardData()
    },
    
    resetFilters() {
      this.selectedDistrict = ''
      this.selectedTehsil = ''
      this.selectedUc = ''
      this.selectedVillage = ''
      this.selectedStatus = ''
      this.selectedGender = ''
      this.filteredTehsils = []
      this.filteredUcs = []
      this.filteredVillages = []
      $('#lip_districts_select, #lip_tehsils_select, #lip_ucs_select, #lip_villages_select, #lip_status_select, #lip_gender_select')
        .val(null)
        .trigger('change')
      this.fetchDashboardData()
    }
  }
}
</script>

<style scoped>
.lip-dashboard {
  padding: 0;
}

.card-hover {
  transition: all 0.3s ease;
}

.card-hover:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
}

.avatar {
  display: flex;
  align-items: center;
  justify-content: center;
}

.avatar-lg {
  width: 60px;
  height: 60px;
}

.bg-primary.bg-opacity-10 {
  background-color: rgba(105, 108, 255, 0.1) !important;
}

.bg-success.bg-opacity-10 {
  background-color: rgba(45, 213, 115, 0.1) !important;
}

.bg-warning.bg-opacity-10 {
  background-color: rgba(255, 159, 67, 0.1) !important;
}

.bg-danger.bg-opacity-10 {
  background-color: rgba(255, 107, 107, 0.1) !important;
}

.bg-info.bg-opacity-10 {
  background-color: rgba(0, 207, 232, 0.1) !important;
}

.table > :not(caption) > * > * {
  padding: 0.75rem 0.75rem;
}

.table-light {
  background-color: #f8f9fa;
}

.badge.bg-warning {
  background-color: #ffc107 !important;
  color: #000 !important;
}

.badge.bg-secondary {
  background-color: #6c757d !important;
  color: #fff !important;
}

.badge.bg-danger {
  background-color: #dc3545 !important;
  color: #fff !important;
}

.badge.bg-light {
  background-color: #e9ecef !important;
  color: #212529 !important;
}
</style>