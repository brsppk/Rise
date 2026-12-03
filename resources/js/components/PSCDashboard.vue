<template>
  <div class="psc-dashboard">
    <!-- Filters Section -->
    <div class="card mb-4">
      <div class="card-header d-flex align-items-center">
        <i class="ri-filter-3-line me-2" style="color: #696cff;"></i>
        <h5 class="card-title mb-0">PSC Dashboard Filters</h5>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="psc_districts_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select District</option>
                <option v-for="district in districts" :key="district.id" :value="district.id">
                  {{ district.name }}
                </option>
              </select>
              <label for="psc_districts_select">
                <i class="ri-map-pin-line me-1"></i> District
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="psc_tehsils_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedDistrict">
                <option value="">Select Tehsil</option>
                <option v-for="tehsil in filteredTehsils" :key="tehsil.id" :value="tehsil.id">
                  {{ tehsil.name }}
                </option>
              </select>
              <label for="psc_tehsils_select">
                <i class="ri-building-line me-1"></i> Tehsil
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="psc_ucs_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedTehsil">
                <option value="">Select UC</option>
                <option v-for="uc in filteredUcs" :key="uc.id" :value="uc.id">
                  {{ uc.name }}
                </option>
              </select>
              <label for="psc_ucs_select">
                <i class="ri-community-line me-1"></i> UC
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="psc_villages_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedUc">
                <option value="">Select Village</option>
                <option v-for="village in filteredVillages" :key="village.id" :value="village.id">
                  {{ village.name }}
                </option>
              </select>
              <label for="psc_villages_select">
                <i class="ri-home-4-line me-1"></i> Village
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="psc_poverty_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select Poverty Category</option>
                <option v-for="(label, value) in povertyCategories" :key="value" :value="value">
                  {{ label }}
                </option>
              </select>
              <label for="psc_poverty_select">
                <i class="ri-wallet-3-line me-1"></i> Poverty Category
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="psc_status_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select Status</option>
                <option v-for="(label, value) in pscStatuses" :key="value" :value="value">
                  {{ label }}
                </option>
              </select>
              <label for="psc_status_select">
                <i class="ri-checkbox-circle-line me-1"></i> Status
              </label>
            </div>
          </div>
          
          <div class="col-12">
            <div class="d-flex justify-content-end gap-2">
              <button @click="resetFilters" class="btn btn-outline-secondary">
                <i class="ri-refresh-line me-1"></i> Reset
              </button>
              <button @click="applyFilters" class="btn btn-primary">
                <i class="ri-search-line me-1"></i> Apply Filters
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Stats Cards - Only 3 Statuses -->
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
                <p class="text-muted mb-0 small">Total Submissions</p>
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

    <!-- Poverty Distribution & Status -->
    <div class="row g-4 mb-4">
      <div class="col-lg-8">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-pie-chart-2-line me-2 text-primary"></i>
              Poverty Category Distribution
            </h5>
          </div>
          <div class="card-body">
            <div v-if="showChart" style="height: 350px;">
              <canvas :key="chartKey" id="pscWealthChart"></canvas>
            </div>
            <div v-else class="text-center py-5">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <p class="text-muted mt-2">Loading chart data...</p>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-checkbox-circle-line me-2 text-success"></i>
              Status Overview
            </h5>
          </div>
          <div class="card-body">
            <div class="d-flex flex-column gap-3">
              <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded-3">
                <span><i class="ri-check-double-line text-success me-2"></i> Approved</span>
                <span class="fw-bold">{{ formatNumber(approvedCount) }}</span>
              </div>
              <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded-3">
                <span><i class="ri-send-plane-line text-info me-2"></i> Forwarded</span>
                <span class="fw-bold">{{ formatNumber(forwardedCount) }}</span>
              </div>
              <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded-3">
                <span><i class="ri-eye-line text-danger me-2"></i> Under Review</span>
                <span class="fw-bold">{{ formatNumber(underReviewCount) }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Demographics & Education -->
    <div class="row g-4 mb-4">
      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-group-line me-2 text-primary"></i>
              Demographics Overview
            </h5>
          </div>
          <div class="card-body">
            <div class="row g-2">
              <div class="col-6">
                <div class="p-2 bg-light rounded-3">
                  <p class="text-muted mb-0 small">Total Members</p>
                  <h5 class="mb-0 fw-bold">{{ formatNumber(demographics.total_members) }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 bg-light rounded-3">
                  <p class="text-muted mb-0 small">Total Households</p>
                  <h5 class="mb-0 fw-bold">{{ formatNumber(demographics.total_households) }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 bg-light rounded-3">
                  <p class="text-muted mb-0 small">Males</p>
                  <h5 class="mb-0 fw-bold">{{ formatNumber(demographics.total_males) }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 bg-light rounded-3">
                  <p class="text-muted mb-0 small">Females</p>
                  <h5 class="mb-0 fw-bold">{{ formatNumber(demographics.total_females) }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 bg-light rounded-3">
                  <p class="text-muted mb-0 small">Children (< 18)</p>
                  <h5 class="mb-0 fw-bold">{{ formatNumber(demographics.total_children) }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 bg-light rounded-3">
                  <p class="text-muted mb-0 small">Adults (18-60)</p>
                  <h5 class="mb-0 fw-bold">{{ formatNumber(demographics.total_adults) }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 bg-light rounded-3">
                  <p class="text-muted mb-0 small">Elderly (60+)</p>
                  <h5 class="mb-0 fw-bold">{{ formatNumber(demographics.total_elderly) }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 bg-light rounded-3">
                  <p class="text-muted mb-0 small">PWDs</p>
                  <h5 class="mb-0 fw-bold">{{ formatNumber(demographics.total_pwds) }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 bg-light rounded-3">
                  <p class="text-muted mb-0 small">Female Headed HH</p>
                  <h5 class="mb-0 fw-bold">{{ formatNumber(demographics.female_headed_households) }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 bg-light rounded-3">
                  <p class="text-muted mb-0 small">School Going Children</p>
                  <h5 class="mb-0 fw-bold">{{ formatNumber(demographics.school_going_children) }}</h5>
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
              <i class="ri-graduation-cap-line me-2 text-primary"></i>
              Education Level (Head of Household)
            </h5>
          </div>
          <div class="card-body">
            <div v-if="showEducationChart" style="height: 300px;">
              <canvas :key="educationChartKey" id="educationChart"></canvas>
            </div>
            <div v-else class="text-center py-5">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <p class="text-muted mt-2">Loading education data...</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Age Categories & Location Stats -->
    <div class="row g-4 mb-4">
      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-pie-chart-2-line me-2 text-primary"></i>
              Age Categories Distribution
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
                  <h4 class="mb-0 fw-bold">{{ formatNumber(locationCounts.districts) }}</h4>
                </div>
              </div>
              <div class="col-6">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Tehsils</p>
                  <h4 class="mb-0 fw-bold">{{ formatNumber(locationCounts.tehsils) }}</h4>
                </div>
              </div>
              <div class="col-6">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">UCs</p>
                  <h4 class="mb-0 fw-bold">{{ formatNumber(locationCounts.ucs) }}</h4>
                </div>
              </div>
              <div class="col-6">
                <div class="p-3 bg-light rounded-3 text-center">
                  <p class="text-muted mb-0 small">Villages</p>
                  <h4 class="mb-0 fw-bold">{{ formatNumber(locationCounts.villages) }}</h4>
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
                    <th class="text-end pe-4">Submissions</th>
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
  name: 'PSCDashboard',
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
      selectedPovertyCategory: '',
      selectedStatus: '',
      
      povertyCategories: {},
      pscStatuses: {},
      
      // Dashboard data
      totalSubmissions: 0,
      forwardedCount: 0,
      underReviewCount: 0,
      approvedCount: 0,
      
      demographics: {
        total_members: 0,
        total_households: 0,
        total_males: 0,
        total_females: 0,
        total_children: 0,
        total_adults: 0,
        total_elderly: 0,
        total_pwds: 0,
        female_headed_households: 0,
        male_headed_households: 0,
        school_going_children: 0,
        school_not_going_children: 0,
      },
      
      ageCategories: {},
      educationBreakdown: {},
      locationCounts: {},
      topDistricts: [],
      wealthData: {},
      
      // Chart flags
      showChart: false,
      showEducationChart: false,
      showAgeChart: false,
      
      // Chart keys for re-render
      chartKey: 0,
      educationChartKey: 0,
      ageChartKey: 0,
      
      // Chart instances
      wealthChart: null,
      educationChart: null,
      ageChart: null,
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
      if (this.wealthChart) {
        this.wealthChart.destroy()
        this.wealthChart = null
      }
      if (this.educationChart) {
        this.educationChart.destroy()
        this.educationChart = null
      }
      if (this.ageChart) {
        this.ageChart.destroy()
        this.ageChart = null
      }
    },
    
    initSelect2() {
      setTimeout(() => {
        const selectors = '#psc_districts_select, #psc_tehsils_select, #psc_ucs_select, #psc_villages_select, #psc_poverty_select, #psc_status_select'
        $(selectors).select2({
          placeholder: 'Select option',
          allowClear: true,
          width: '100%'
        })

        $('#psc_districts_select').on('change', (e) => {
          this.selectedDistrict = e.target.value
          this.onDistrictChange()
        })
        $('#psc_tehsils_select').on('change', (e) => {
          this.selectedTehsil = e.target.value
          this.onTehsilChange()
        })
        $('#psc_ucs_select').on('change', (e) => {
          this.selectedUc = e.target.value
          this.onUcChange()
        })
        $('#psc_villages_select').on('change', (e) => {
          this.selectedVillage = e.target.value
          this.onVillageChange()
        })
        $('#psc_poverty_select').on('change', (e) => {
          this.selectedPovertyCategory = e.target.value
          this.applyFilters()
        })
        $('#psc_status_select').on('change', (e) => {
          this.selectedStatus = e.target.value
          this.applyFilters()
        })
      }, 300)
    },
    
    async fetchFilters() {
      try {
        const res = await fetch('/dashboard/psc/filters')
        const data = await res.json()
        if (data.success) {
          this.districts = data.districts || []
          this.allTehsils = data.tehsils || []
          this.allUcs = data.ucs || []
          this.allVillages = data.villages || []
          this.povertyCategories = data.poverty_categories || {}
          this.pscStatuses = data.psc_statuses || {}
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
      $('#psc_tehsils_select, #psc_ucs_select, #psc_villages_select').val(null).trigger('change')
      this.applyFilters()
    },
    
    onTehsilChange() {
      this.selectedUc = ''
      this.selectedVillage = ''
      this.filteredUcs = this.selectedTehsil 
        ? this.allUcs.filter(u => u.parent_id == this.selectedTehsil) 
        : []
      this.filteredVillages = []
      $('#psc_ucs_select, #psc_villages_select').val(null).trigger('change')
      this.applyFilters()
    },
    
    onUcChange() {
      this.selectedVillage = ''
      this.filteredVillages = this.selectedUc 
        ? this.allVillages.filter(v => v.parent_id == this.selectedUc) 
        : []
      $('#psc_villages_select').val(null).trigger('change')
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
        if (this.selectedPovertyCategory) params.append('poverty_categories', this.selectedPovertyCategory)
        if (this.selectedStatus) params.append('statuses', this.selectedStatus)

        const res = await fetch(`/dashboard/psc/data?${params.toString()}`)
        const result = await res.json()

        if (result.success) {
          const data = result.data
          
          // Stats - Only 3 statuses
          this.totalSubmissions = data.total_submissions || 0
          this.approvedCount = data.status_breakdown?.approved || 0
          this.forwardedCount = data.status_breakdown?.forwarded || 0
          this.underReviewCount = data.status_breakdown?.under_review || 0
          
          // Demographics
          this.demographics = {
            total_members: data.demographics?.total_members || 0,
            total_households: data.demographics?.total_households || 0,
            total_males: data.demographics?.total_males || 0,
            total_females: data.demographics?.total_females || 0,
            total_children: data.demographics?.total_children || 0,
            total_adults: data.demographics?.total_adults || 0,
            total_elderly: data.demographics?.total_elderly || 0,
            total_pwds: data.demographics?.total_pwds || 0,
            female_headed_households: data.demographics?.female_headed_households || 0,
            male_headed_households: data.demographics?.male_headed_households || 0,
            school_going_children: data.demographics?.school_going_children || 0,
            school_not_going_children: data.demographics?.school_not_going_children || 0,
          }
          
          // Age categories
          this.ageCategories = data.age_categories || {}
          
          // Education breakdown
          this.educationBreakdown = data.education_breakdown || {}
          
          // Location counts
          this.locationCounts = {
            districts: data.location_counts?.districts || 0,
            tehsils: data.location_counts?.tehsils || 0,
            ucs: data.location_counts?.ucs || 0,
            villages: data.location_counts?.villages || 0,
          }
          
          // Top districts
          this.topDistricts = data.top_districts || []
          
          // Wealth data (poverty categories)
          this.wealthData = data.category_breakdown || {}

          // Force chart re-render
          this.showChart = false
          this.showEducationChart = false
          this.showAgeChart = false
          
          this.chartKey++
          this.educationChartKey++
          this.ageChartKey++
          
          this.$nextTick(() => {
            this.showChart = true
            this.showEducationChart = true
            this.showAgeChart = true
            this.$nextTick(() => {
              this.renderWealthChart()
              this.renderEducationChart()
              this.renderAgeChart()
            })
          })
        }
      } catch(e) {
        console.error('Error fetching dashboard data:', e)
      }
    },
    
    renderWealthChart() {
      const canvas = document.getElementById('pscWealthChart')
      if (!canvas) return

      try {
        if (this.wealthChart) {
          this.wealthChart.destroy()
          this.wealthChart = null
        }

        const labels = Object.keys(this.wealthData)
        const values = Object.values(this.wealthData)

        if (labels.length === 0 || values.every(v => v === 0)) {
          this.wealthChart = new Chart(canvas, {
            type: 'bar',
            data: {
              labels: ['No Data'],
              datasets: [{
                label: 'Number of Households',
                data: [0],
                backgroundColor: '#e9ecef',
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

        const colorMap = {
          'Ultra Poor': '#dc3545',
          'Vulnerable Poor': '#ff6b6b',
          'Transitory Poor': '#ffc107',
          'Non Poor': '#0d6efd'
        }

        const backgroundColors = labels.map(label => colorMap[label] || '#696cff')

        this.wealthChart = new Chart(canvas, {
          type: 'bar',
          data: {
            labels: labels,
            datasets: [{
              label: 'Number of Households',
              data: values,
              backgroundColor: backgroundColors,
              borderRadius: 8,
              borderSkipped: false
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                display: false
              },
              tooltip: {
                callbacks: {
                  label: function(context) {
                    return `${context.dataset.label}: ${context.parsed.y.toLocaleString()}`
                  }
                }
              }
            },
            scales: {
              y: {
                beginAtZero: true,
                grid: {
                  color: 'rgba(0, 0, 0, 0.05)'
                },
                ticks: {
                  font: {
                    size: 11
                  }
                }
              },
              x: {
                grid: {
                  display: false
                },
                ticks: {
                  font: {
                    size: 11
                  }
                }
              }
            }
          }
        })
      } catch(e) {
        console.error('Wealth chart error:', e)
      }
    },
    
    renderEducationChart() {
  const canvas = document.getElementById('educationChart')
  if (!canvas) return

  try {
    if (this.educationChart) {
      this.educationChart.destroy()
      this.educationChart = null
    }

    const labels = {
      'never_attended': 'Never Attended',
      'primary': 'Primary',
      'middle': 'Middle',
      'secondary': 'Secondary',
      'higher_secondary': 'Higher Secondary',
      'graduate': 'Graduate',
      'post_graduate': 'Post Graduate',
      'technical': 'Technical'
    }

    const data = Object.keys(this.educationBreakdown).map(key => ({
      label: labels[key] || key,
      value: this.educationBreakdown[key] || 0
    }))

    const chartLabels = data.map(d => d.label)
    const chartValues = data.map(d => d.value)
    const total = chartValues.reduce((sum, val) => sum + val, 0)

    if (chartLabels.length === 0 || chartValues.every(v => v === 0)) {
      this.educationChart = new Chart(canvas, {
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

    const colors = ['#696cff', '#ff9f43', '#00cfe8', '#ff6b6b', '#2ed573', '#ff9ff3', '#54a0ff', '#5f27cd']

    this.educationChart = new Chart(canvas, {
      type: 'doughnut',
      data: {
        labels: chartLabels,
        datasets: [{
          data: chartValues,
          backgroundColor: colors.slice(0, chartLabels.length),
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
                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0
                return `${label}: ${value.toLocaleString()} (${percentage}%)`
              }
            }
          }
        }
      },
      // Custom plugin to show numbers in the chart
      plugins: [{
        id: 'educationLabels',
        afterDraw: function(chart) {
          const ctx = chart.ctx
          const chartArea = chart.chartArea
          const centerX = (chartArea.left + chartArea.right) / 2
          const centerY = (chartArea.top + chartArea.bottom) / 2
          
          if (total === 0) return

          const meta = chart.getDatasetMeta(0)
          const data = chart.data.datasets[0].data
          
          data.forEach((value, index) => {
            if (value === 0) return
            
            const percentage = ((value / total) * 100).toFixed(1)
            const angle = meta.data[index].startAngle + (meta.data[index].endAngle - meta.data[index].startAngle) / 2
            
            const radius = meta.data[index].outerRadius * 0.65
            const x = centerX + Math.cos(angle) * radius
            const y = centerY + Math.sin(angle) * radius
            
            // Show both number and percentage if space allows
            if (parseFloat(percentage) >= 5) {
              ctx.save()
              ctx.textAlign = 'center'
              ctx.textBaseline = 'middle'
              ctx.font = 'bold 12px Inter, sans-serif'
              ctx.fillStyle = '#ffffff'
              ctx.shadowColor = 'rgba(0, 0, 0, 0.4)'
              ctx.shadowBlur = 6
              ctx.fillText(value, x, y - 8)
              ctx.font = '10px Inter, sans-serif'
              ctx.fillText(`${percentage}%`, x, y + 12)
              ctx.restore()
            } else if (parseFloat(percentage) >= 3) {
              // Show just percentage for small slices
              ctx.save()
              ctx.textAlign = 'center'
              ctx.textBaseline = 'middle'
              ctx.font = 'bold 11px Inter, sans-serif'
              ctx.fillStyle = '#ffffff'
              ctx.shadowColor = 'rgba(0, 0, 0, 0.3)'
              ctx.shadowBlur = 4
              ctx.fillText(`${percentage}%`, x, y)
              ctx.restore()
            }
          })
        }
      }]
    })
  } catch(e) {
    console.error('Education chart error:', e)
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
          'below_5': 'Below 5',
          '5_to_12': '5-12',
          '13_to_18': '13-18',
          '19_to_40': '19-40',
          '41_to_60': '41-60',
          'above_60': '60+'
        }

        const data = Object.keys(this.ageCategories).map(key => ({
          label: labels[key] || key,
          value: this.ageCategories[key] || 0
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
              plugins: { legend: { display: false } }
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
            plugins: { legend: { display: false } },
            scales: {
              y: {
                beginAtZero: true,
                grid: { color: 'rgba(0, 0, 0, 0.05)' }
              },
              x: {
                grid: { display: false }
              }
            }
          }
        })
      } catch(e) {
        console.error('Age chart error:', e)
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
      this.selectedPovertyCategory = ''
      this.selectedStatus = ''
      this.filteredTehsils = []
      this.filteredUcs = []
      this.filteredVillages = []
      $('#psc_districts_select, #psc_tehsils_select, #psc_ucs_select, #psc_villages_select, #psc_poverty_select, #psc_status_select')
        .val(null)
        .trigger('change')
      this.fetchDashboardData()
    }
  }
}
</script>

<style scoped>
.psc-dashboard {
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

.bg-info.bg-opacity-10 {
  background-color: rgba(0, 207, 232, 0.1) !important;
}

.bg-danger.bg-opacity-10 {
  background-color: rgba(255, 107, 107, 0.1) !important;
}

/* Select2 styling override for floating labels */
.form-floating-outline .select2-container {
  display: block !important;
}

/* Table enhancements */
.table > :not(caption) > * > * {
  padding: 0.75rem 0.75rem;
}

.table-light {
  background-color: #f8f9fa;
}

/* Badge styling */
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