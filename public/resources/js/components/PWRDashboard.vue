<template>
  <div class="container-fluid">
    <!-- Filters Section -->
    <div class="card mb-6">
      <div class="card-header">
        <h5 class="card-title mb-0">Filters</h5>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <div class="form-floating form-floating-outline">
              <select id="districts_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select District</option>
                <option v-for="district in districts" :key="district.id" :value="district.id">
                  {{ district.name }}
                </option>
              </select>
              <label for="districts_select">District</label>
            </div>
          </div>

          <div class="col-md-4">
            <div class="form-floating form-floating-outline">
              <select id="tehsils_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedDistrict">
                <option value="">Select Tehsil</option>
                <option v-for="tehsil in filteredTehsils" :key="tehsil.id" :value="tehsil.id">
                  {{ tehsil.name }}
                </option>
              </select>
              <label for="tehsils_select">Tehsil</label>
            </div>
          </div>

          <div class="col-md-4">
            <div class="form-floating form-floating-outline">
              <select id="ucs_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedTehsil">
                <option value="">Select UC</option>
                <option v-for="uc in filteredUcs" :key="uc.id" :value="uc.id">
                  {{ uc.name }}
                </option>
              </select>
              <label for="ucs_select">UC</label>
            </div>
          </div>

          <div class="col-md-4">
            <div class="form-floating form-floating-outline">
              <select id="villages_select" class="select2 form-select" data-allow-clear="true" :disabled="!selectedUc">
                <option value="">Select Village</option>
                <option v-for="village in filteredVillages" :key="village.id" :value="village.id">
                  {{ village.name }}
                </option>
              </select>
              <label for="villages_select">Village</label>
            </div>
          </div>

          <div class="col-md-4">
            <div class="form-floating form-floating-outline">
              <select id="wealth_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select Wealth Ranking</option>
                <option v-for="ranking in wealthRankings" :key="ranking" :value="ranking">
                  {{ ranking.replace('_', ' ') }}
                </option>
              </select>
              <label for="wealth_select">Wealth Ranking</label>
            </div>
          </div>

          <div class="col-md-4">
            <div class="form-floating form-floating-outline">
              <select id="status_select" class="select2 form-select" data-allow-clear="true">
                <option value="">Select Status</option>
                <option v-for="status in statuses" :key="status" :value="status">
                  {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                </option>
              </select>
              <label for="status_select">Status</label>
            </div>
          </div>
        </div>
        <div class="row mt-4">
          <div class="col-12 text-end">
            <button @click="resetFilters" class="btn btn-secondary me-2">Reset</button>
            <button @click="applyFilters" class="btn btn-primary">Apply Filters</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-6 mb-6">
      <div class="col-sm-6 col-xl-4">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">Total Submissions</p>
                <h2 class="mb-1">{{ totalSubmissions }}</h2>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-primary rounded-3">
                  <div class="icon-base ri ri-file-list-line icon-26px"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-sm-6 col-xl-2">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">Pending</p>
                <h4 class="mb-1">{{ pendingCount }}</h4>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-warning rounded-3">
                  <div class="icon-base ri ri-time-line icon-26px"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-sm-6 col-xl-2">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">Forwarded</p>
                <h4 class="mb-1">{{ approvedCount }}</h4>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-success rounded-3">
                  <div class="icon-base ri ri-check-line icon-26px"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-sm-6 col-xl-2">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">Under Review</p>
                <h4 class="mb-1">{{ rejectedCount }}</h4>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-danger rounded-3">
                  <div class="icon-base ri ri-close-line icon-26px"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-sm-6 col-xl-2">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">Approved</p>
                <h4 class="mb-1">{{ archivedCount }}</h4>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-secondary rounded-3">
                  <div class="icon-base ri ri-archive-line icon-26px"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Location Stats -->
    <div class="row g-6 mb-6">
      <div class="col-sm-6 col-xl-3">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">Districts</p>
                <h4 class="mb-1">{{ districtCount }}</h4>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-info rounded-3">
                  <div class="icon-base ri ri-map-pin-line icon-26px"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-sm-6 col-xl-3">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">Tehsils</p>
                <h4 class="mb-1">{{ tehsilCount }}</h4>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-info rounded-3">
                  <div class="icon-base ri ri-building-line icon-26px"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-sm-6 col-xl-3">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">UCs</p>
                <h4 class="mb-1">{{ ucCount }}</h4>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-info rounded-3">
                  <div class="icon-base ri ri-government-line icon-26px"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-sm-6 col-xl-3">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">Villages</p>
                <h4 class="mb-1">{{ villageCount }}</h4>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-info rounded-3">
                  <div class="icon-base ri ri-community-line icon-26px"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Wealth Ranking Chart - Using key to force re-render -->
    <div class="row g-6 mt-6">
      <div class="col-12">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">Wealth Ranking Distribution</h5>
          </div>
          <div class="card-body">
            <div v-if="showChart">
              <canvas :key="chartKey" id="wealthChart" style="height: 400px; width: 100%;"></canvas>
            </div>
            <div v-else class="text-center py-5">
              <p class="text-muted">Loading chart...</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Top Districts Table -->
    <div class="row g-6 mt-6">
      <div class="col-12">
        <div class="card">
          <div class="card-header">
            <h5 class="card-title mb-0">Top Districts</h5>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-bordered">
                <thead>
                  <tr><th>#</th><th>District</th><th>Submissions</th></tr>
                </thead>
                <tbody>
                  <tr v-for="(d, i) in topDistricts" :key="i">
                    <td>{{ i+1 }}</td>
                    <td>{{ d.name }}</td>
                    <td>{{ d.total }}</td>
                  </tr>
                  <tr v-if="!topDistricts.length">
                    <td colspan="3" class="text-center">No data</td>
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
    initSelect2() {
      setTimeout(() => {
        $('#districts_select, #tehsils_select, #ucs_select, #villages_select, #wealth_select, #status_select').select2({
          placeholder: 'Select option',
          allowClear: true,
          width: '100%'
        })
        $('#districts_select').on('change', (e) => { this.selectedDistrict = e.target.value; this.onDistrictChange() })
        $('#tehsils_select').on('change', (e) => { this.selectedTehsil = e.target.value; this.onTehsilChange() })
        $('#ucs_select').on('change', (e) => { this.selectedUc = e.target.value; this.onUcChange() })
        $('#villages_select').on('change', (e) => { this.selectedVillage = e.target.value; this.onVillageChange() })
        $('#wealth_select').on('change', (e) => { this.selectedWealth = e.target.value; this.applyFilters() })
        $('#status_select').on('change', (e) => { this.selectedStatus = e.target.value; this.applyFilters() })
      }, 200)
    },
    async fetchFilters() {
      try {
        const res = await fetch('/dashboard/pwr/filters')
        const data = await res.json()
        this.districts = data.districts || []
        this.allTehsils = data.tehsils || []
        this.allUcs = data.ucs || []
        this.allVillages = data.villages || []
      } catch(e) { console.error(e) }
    },
    onDistrictChange() {
      this.selectedTehsil = ''; this.selectedUc = ''; this.selectedVillage = ''
      this.filteredTehsils = this.selectedDistrict ? this.allTehsils.filter(t => t.parent_id == this.selectedDistrict) : []
      this.filteredUcs = []; this.filteredVillages = []
      $('#tehsils_select, #ucs_select, #villages_select').val(null).trigger('change')
      this.applyFilters()
    },
    onTehsilChange() {
      this.selectedUc = ''; this.selectedVillage = ''
      this.filteredUcs = this.selectedTehsil ? this.allUcs.filter(u => u.parent_id == this.selectedTehsil) : []
      this.filteredVillages = []
      $('#ucs_select, #villages_select').val(null).trigger('change')
      this.applyFilters()
    },
    onUcChange() {
      this.selectedVillage = ''
      this.filteredVillages = this.selectedUc ? this.allVillages.filter(v => v.parent_id == this.selectedUc) : []
      $('#villages_select').val(null).trigger('change')
      this.applyFilters()
    },
    onVillageChange() { this.applyFilters() },
    async fetchDashboardData() {
      try {
        const params = new URLSearchParams()
        if (this.selectedDistrict) params.append('districts', this.selectedDistrict)
        if (this.selectedTehsil) params.append('tehsils', this.selectedTehsil)
        if (this.selectedUc) params.append('ucs', this.selectedUc)
        if (this.selectedVillage) params.append('villages', this.selectedVillage)
        if (this.selectedWealth) params.append('wealth_rankings', this.selectedWealth)
        if (this.selectedStatus) params.append('statuses', this.selectedStatus)

        const res = await fetch(`/dashboard/pwr/data?${params.toString()}`)
        const result = await res.json()

        if (result.success) {
          this.totalSubmissions = result.data.total_submissions
          this.pendingCount = result.data.status_breakdown.pending
          this.approvedCount = result.data.status_breakdown.forwarded
          this.rejectedCount = result.data.status_breakdown.under_review
          this.archivedCount = result.data.status_breakdown.approved
          this.districtCount = result.data.location_counts.districts
          this.tehsilCount = result.data.location_counts.tehsils
          this.ucCount = result.data.location_counts.ucs
          this.villageCount = result.data.location_counts.villages
          this.topDistricts = result.data.top_districts
          this.wealthData = result.data.wealth_breakdown || {}

          // Force chart to re-render
          this.showChart = false
          this.chartKey++
          this.$nextTick(() => {
            this.showChart = true
            this.$nextTick(() => {
              this.renderWealthChart()
            })
          })
        }
      } catch(e) { console.error(e) }
    },
    renderWealthChart() {
      const canvas = document.getElementById('wealthChart')
      if (!canvas) {
        console.log('Canvas not found')
        return
      }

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
            data: { labels: ['No Data'], datasets: [{ label: 'No Data', data: [0], backgroundColor: '#ccc' }] }
          })
          return
        }

        this.wealthChart = new Chart(canvas, {
          type: 'bar',
          data: {
            labels: labels,
            datasets: [{
              label: 'Number of Households',
              data: values,
              backgroundColor: '#7367f0',
              borderRadius: 8
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: { y: { beginAtZero: true, title: { display: true, text: 'Number of Households' } } },
            plugins: { legend: { position: 'top' } }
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
      this.selectedUc = ''
      this.selectedVillage = ''
      this.selectedWealth = ''
      this.selectedStatus = ''
      this.filteredTehsils = []
      this.filteredUcs = []
      this.filteredVillages = []
      $('#districts_select, #tehsils_select, #ucs_select, #villages_select, #wealth_select, #status_select').val(null).trigger('change')
      this.fetchDashboardData()
    }
  }
}
</script>
