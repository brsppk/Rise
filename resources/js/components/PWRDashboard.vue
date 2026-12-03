<template>
  <div class="pwr-dashboard">
    <!-- Filters Section -->
    <div class="card mb-4">
      <div class="card-header d-flex align-items-center">
        <i class="ri-filter-3-line me-2" style="color: #696cff;"></i>
        <h5 class="card-title mb-0">Filters</h5>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="districts_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select District</option>
                <option v-for="district in districts" :key="district.id" :value="district.id">
                  {{ district.name }}
                </option>
              </select>
              <label for="districts_select">
                <i class="ri-map-pin-line me-1"></i> District
              </label>
            </div>
          </div>

           <!-- Cluster filter with static options -->
<div class="col-md-4 col-lg-3">
  <div class="form-floating form-floating-outline">
    <select id="clusters_select" class="select2 form-select" data-allow-clear="true">
      <option value="">Select Cluster</option>
      <option value="cluster_1">Cluster 1</option>
      <option value="cluster_2">Cluster 2</option>
    </select>
    <label for="clusters_select">
      <i class="ri-group-line me-1"></i> Cluster
    </label>
  </div>
</div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="tehsils_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedDistrict">
                <option value="">Select Tehsil</option>
                <option v-for="tehsil in filteredTehsils" :key="tehsil.id" :value="tehsil.id">
                  {{ tehsil.name }}
                </option>
              </select>
              <label for="tehsils_select">
                <i class="ri-building-line me-1"></i> Tehsil
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="ucs_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedTehsil">
                <option value="">Select UC</option>
                <option v-for="uc in filteredUcs" :key="uc.id" :value="uc.id">
                  {{ uc.name }}
                </option>
              </select>
              <label for="ucs_select">
                <i class="ri-community-line me-1"></i> UC
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="villages_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedUc">
                <option value="">Select Village</option>
                <option v-for="village in filteredVillages" :key="village.id" :value="village.id">
                  {{ village.name }}
                </option>
              </select>
              <label for="villages_select">
                <i class="ri-home-4-line me-1"></i> Village
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="wealth_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select Wealth Ranking</option>
                <option v-for="ranking in wealthRankings" :key="ranking" :value="ranking">
                  {{ ranking.replace('_', ' ') }}
                </option>
              </select>
              <label for="wealth_select">
                <i class="ri-wallet-3-line me-1"></i> Wealth Ranking
              </label>
            </div>
          </div>

          <div class="col-md-4 col-lg-3">
            <div class="form-floating form-floating-outline">
              <select id="status_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select Status</option>
                <option v-for="status in statuses" :key="status" :value="status">
                  {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                </option>
              </select>
              <label for="status_select">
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

    <!-- Stats Cards - Row 1 -->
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
                <div class="avatar avatar-lg bg-warning bg-opacity-10 rounded-3 p-2">
                  <i class="ri-time-line text-warning" style="font-size: 2rem;"></i>
                </div>
              </div>
              <div class="flex-grow-1">
                <p class="text-muted mb-0 small">Pending</p>
                <h3 class="mb-0 fw-bold">{{ formatNumber(pendingCount) }}</h3>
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
                <p class="text-muted mb-0 small">Forwarded</p>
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
                <div class="avatar avatar-lg bg-danger bg-opacity-10 rounded-3 p-2">
                  <i class="ri-eye-line text-danger" style="font-size: 2rem;"></i>
                </div>
              </div>
              <div class="flex-grow-1">
                <p class="text-muted mb-0 small">Under Review</p>
                <h3 class="mb-0 fw-bold">{{ formatNumber(rejectedCount) }}</h3>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Stats Cards - Row 2 + Chart -->
    <div class="row g-4 mb-4">
      <div class="col-lg-8">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">
              <i class="ri-pie-chart-2-line me-2 text-primary"></i>
              Wealth Ranking Distribution
            </h5>
          </div>
          <div class="card-body">
            <div v-if="showChart" style="height: 350px;">
              <canvas :key="chartKey" id="wealthChart"></canvas>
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
                <span class="fw-bold">{{ formatNumber(archivedCount) }}</span>
              </div>
              <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded-3">
                <span><i class="ri-time-line text-warning me-2"></i> Pending</span>
                <span class="fw-bold">{{ formatNumber(pendingCount) }}</span>
              </div>
              <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded-3">
                <span><i class="ri-eye-line text-danger me-2"></i> Under Review</span>
                <span class="fw-bold">{{ formatNumber(rejectedCount) }}</span>
              </div>
              <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded-3">
                <span><i class="ri-send-plane-line text-info me-2"></i> Forwarded</span>
                <span class="fw-bold">{{ formatNumber(approvedCount) }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Location Stats -->
    <div class="row g-4 mb-4">
      <div class="col-md-3 col-sm-6">
        <div class="card card-hover border-start border-4 border-primary">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <p class="text-muted mb-0 small">Districts</p>
                <h4 class="mb-0 fw-bold">{{ formatNumber(districtCount) }}</h4>
              </div>
              <i class="ri-map-pin-2-fill text-primary" style="font-size: 2.5rem; opacity: 0.3;"></i>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6">
        <div class="card card-hover border-start border-4 border-success">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <p class="text-muted mb-0 small">Tehsils</p>
                <h4 class="mb-0 fw-bold">{{ formatNumber(tehsilCount) }}</h4>
              </div>
              <i class="ri-building-2-fill text-success" style="font-size: 2.5rem; opacity: 0.3;"></i>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6">
        <div class="card card-hover border-start border-4 border-info">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <p class="text-muted mb-0 small">UCs</p>
                <h4 class="mb-0 fw-bold">{{ formatNumber(ucCount) }}</h4>
              </div>
              <i class="ri-community-fill text-info" style="font-size: 2.5rem; opacity: 0.3;"></i>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6">
        <div class="card card-hover border-start border-4 border-warning">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <p class="text-muted mb-0 small">Villages</p>
                <h4 class="mb-0 fw-bold">{{ formatNumber(villageCount) }}</h4>
              </div>
              <i class="ri-home-3-fill text-warning" style="font-size: 2.5rem; opacity: 0.3;"></i>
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
  name: 'PWRDashboard',
  data() {
    return {
      districts: [],
      allTehsils: [],
      allUcs: [],
      allVillages: [],
      wealthRankings: ['Ultra_Poor', 'Vulnerale_Poor', 'Transitory_Poor', 'Non_Poor'],
      statuses: ['pending', 'forwarded', 'under_review', 'approved'],
      filteredTehsils: [],
      filteredUcs: [],
      filteredVillages: [],
      selectedDistrict: '',
      selectedCluster: '', 
      selectedTehsil: '',
      selectedUc: '',
      selectedVillage: '',
      selectedWealth: '',
      selectedStatus: '',
      totalSubmissions: 0,
      pendingCount: 0,
      approvedCount: 0,
      rejectedCount: 0,
      archivedCount: 0,
      districtCount: 0,
      tehsilCount: 0,
      ucCount: 0,
      villageCount: 0,
      topDistricts: [],
      wealthData: {},
      wealthChart: null,
      showChart: false,
      chartKey: 0
    }
  },
  mounted() {
    this.fetchFilters()
    this.fetchDashboardData()
    this.initSelect2()
  },
  methods: {
    formatNumber(num) {
      if (!num) return '0'
      return new Intl.NumberFormat().format(num)
    },

    initSelect2() {
      setTimeout(() => {
        const selectors = '#districts_select,  #clusters_select,#tehsils_select, #ucs_select, #villages_select, #wealth_select, #status_select'
        $(selectors).select2({
          placeholder: 'Select option',
          allowClear: true,
          width: '100%'
        })

        $('#districts_select').on('change', (e) => {
          this.selectedDistrict = e.target.value
          this.onDistrictChange()
        })

        $('#clusters_select').on('change', (e) => {
      this.selectedCluster = e.target.value
      this.applyFilters()
    })


        $('#tehsils_select').on('change', (e) => {
          this.selectedTehsil = e.target.value
          this.onTehsilChange()
        })
        $('#ucs_select').on('change', (e) => {
          this.selectedUc = e.target.value
          this.onUcChange()
        })
        $('#villages_select').on('change', (e) => {
          this.selectedVillage = e.target.value
          this.onVillageChange()
        })
        $('#wealth_select').on('change', (e) => {
          this.selectedWealth = e.target.value
          this.applyFilters()
        })
        $('#status_select').on('change', (e) => {
          this.selectedStatus = e.target.value
          this.applyFilters()
        })
      }, 300)
    },

    async fetchFilters() {
      try {
        const res = await fetch('/dashboard/pwr/filters')
        const data = await res.json()
        this.districts = data.districts || []
        this.allTehsils = data.tehsils || []
        this.allUcs = data.ucs || []
        this.allVillages = data.villages || []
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
      $('#tehsils_select, #ucs_select, #villages_select').val(null).trigger('change')
      this.applyFilters()
    },

    onTehsilChange() {
      this.selectedUc = ''
      this.selectedVillage = ''
      this.filteredUcs = this.selectedTehsil 
        ? this.allUcs.filter(u => u.parent_id == this.selectedTehsil) 
        : []
      this.filteredVillages = []
      $('#ucs_select, #villages_select').val(null).trigger('change')
      this.applyFilters()
    },

    onUcChange() {
      this.selectedVillage = ''
      this.filteredVillages = this.selectedUc 
        ? this.allVillages.filter(v => v.parent_id == this.selectedUc) 
        : []
      $('#villages_select').val(null).trigger('change')
      this.applyFilters()
    },

    onVillageChange() {
      this.applyFilters()
    },

    async fetchDashboardData() {
      try {
        const params = new URLSearchParams()
        if (this.selectedDistrict) params.append('districts', this.selectedDistrict)
        if (this.selectedCluster)  params.append('clusters',  this.selectedCluster) 
        if (this.selectedTehsil) params.append('tehsils', this.selectedTehsil)
        if (this.selectedUc) params.append('ucs', this.selectedUc)
        if (this.selectedVillage) params.append('villages', this.selectedVillage)
        if (this.selectedWealth) params.append('wealth_rankings', this.selectedWealth)
        if (this.selectedStatus) params.append('statuses', this.selectedStatus)

        const res = await fetch(`/dashboard/pwr/data?${params.toString()}`)
        const result = await res.json()

        if (result.success) {
          this.totalSubmissions = result.data.total_submissions || 0
          this.pendingCount = result.data.status_breakdown?.pending || 0
          this.approvedCount = result.data.status_breakdown?.forwarded || 0
          this.rejectedCount = result.data.status_breakdown?.under_review || 0
          this.archivedCount = result.data.status_breakdown?.approved || 0
          this.districtCount = result.data.location_counts?.districts || 0
          this.tehsilCount = result.data.location_counts?.tehsils || 0
          this.ucCount = result.data.location_counts?.ucs || 0
          this.villageCount = result.data.location_counts?.villages || 0
          this.topDistricts = result.data.top_districts || []
          this.wealthData = result.data.wealth_breakdown || {}

          // Force chart re-render
          this.showChart = false
          this.chartKey++
          this.$nextTick(() => {
            this.showChart = true
            this.$nextTick(() => {
              this.renderWealthChart()
            })
          })
        }
      } catch(e) {
        console.error('Error fetching dashboard data:', e)
      }
    },

    renderWealthChart() {
      const canvas = document.getElementById('wealthChart')
      if (!canvas) return

      try {
        if (this.wealthChart) {
          this.wealthChart.destroy()
          this.wealthChart = null
        }

        const labels = Object.keys(this.wealthData).map(k => k.replace('_', ' '))
        const values = Object.values(this.wealthData)

        if (labels.length === 0) {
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

        // Define specific colors for wealth rankings
        const colorMap = {
          'Ultra Poor': '#dc3545',      // Red
          'Vulnerale Poor': '#ff6b6b',  // Light Red
          'Transitory Poor': '#ffc107', // Yellow
          'Non Poor': '#0d6efd'         // Blue
        }

        // Map labels to colors
        const backgroundColors = labels.map(label => {
          return colorMap[label] || '#696cff' // default color if not found
        })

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
        console.error('Chart error:', e)
      }
    },

    applyFilters() {
      this.fetchDashboardData()
    },

    resetFilters() {
      this.selectedDistrict = ''
      this.selectedTehsil = ''
      this.selectedCluster  = ''
      this.selectedUc = ''
      this.selectedVillage = ''
      this.selectedWealth = ''
      this.selectedStatus = ''
      this.filteredTehsils = []
      this.filteredUcs = []
      this.filteredVillages = []
      $('#districts_select, #clusters_select, #tehsils_select, #ucs_select, #villages_select, #wealth_select, #status_select')
        .val(null)
        .trigger('change')
      this.fetchDashboardData()
    }
  }
}
</script>

<style scoped>
.pwr-dashboard {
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

.bg-warning.bg-opacity-10 {
  background-color: rgba(255, 159, 67, 0.1) !important;
}

.bg-success.bg-opacity-10 {
  background-color: rgba(45, 213, 115, 0.1) !important;
}

.bg-danger.bg-opacity-10 {
  background-color: rgba(255, 107, 107, 0.1) !important;
}

.bg-info.bg-opacity-10 {
  background-color: rgba(0, 207, 232, 0.1) !important;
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