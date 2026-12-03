@extends('layouts/layoutMaster')

@section('title', 'EDT Data - View Details')

@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/page-profile.scss'])
@endsection

@section('content')

  <meta name="csrf-token" content="{{ csrf_token() }}">

  @php
    $statusMeta = [
        'forwarded' => ['label' => 'Forwarded', 'color' => 'warning'],
        'under_review' => ['label' => 'Under Review', 'color' => 'danger'],
        'approved' => ['label' => 'Approved', 'color' => 'success'],
    ];
    $current = $statusMeta[$edt->status] ?? ['label' => ucfirst($edt->status), 'color' => 'secondary'];
    $fmtDate = fn($d) => $d ? $d->format('d-m-Y') : 'N/A';

    // Coordinates are stored as "lat lng altitude accuracy"; only the first two are needed
    $geoParts = preg_split('/[\s,]+/', trim($edt->geo_location ?? ''));
    $lat = isset($geoParts[0]) && is_numeric($geoParts[0]) ? (float) $geoParts[0] : null;
    $lng = isset($geoParts[1]) && is_numeric($geoParts[1]) ? (float) $geoParts[1] : null;
    if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) {
        $lat = $lng = null;
    }

    // Ids of roster entries whose CNIC already appears in an earlier training or earlier in this roster (shown in light red)
    $duplicateInfo = $duplicateInfo ?? [];
  @endphp

  <div class="row">
    <!-- Left column -->
    <div class="col-xl-4 col-lg-5 col-md-5">
      <div class="card mb-6">
        <div class="card-header d-flex align-items-center justify-content-between">
          <h5 class="card-title mb-0">
            <i class="icon-base ri ri-bill-line icon-24px text-body me-2"></i>
            EDT Information
          </h5>
          <span class="badge bg-label-{{ $current['color'] }}" style="font-size: 14px;">{{ $current['label'] }}</span>
        </div>
        <div class="card-body">
          <small class="card-text text-uppercase text-body-secondary small">Location</small>
          <ul class="list-unstyled my-3 py-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-compass-3-line icon-24px"></i>
              <span class="fw-medium mx-2">District:</span>
              <span>{{ $edt->district_label }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-compass-2-line icon-24px"></i>
              <span class="fw-medium mx-2">Tehsil:</span>
              <span>{{ $edt->tehsil_label }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-compass-fill icon-24px"></i>
              <span class="fw-medium mx-2">UC:</span>
              <span>{{ $edt->uc_label }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-navigation-line icon-24px"></i>
              <span class="fw-medium mx-2">Village:</span>
              <span>{{ $edt->village_label }}</span>
            </li>
            <li class="mb-4">
              <div class="d-flex align-items-center mb-2">
                <i class="icon-base ri ri-map-pin-line icon-24px"></i>
                <span class="fw-medium mx-2">Map:</span>
                @if ($lat === null)
                  <span>N/A</span>
                @endif
              </div>
              @if ($lat !== null)
                <div id="edtMap" style="height: 250px; border-radius: 8px; z-index: 0;"></div>
                <a href="https://www.google.com/maps?q={{ $lat }},{{ $lng }}" target="_blank" class="small">
                  Open in Google Maps
                </a>
              @endif
            </li>
          </ul>

          <small class="card-text text-uppercase text-body-secondary small">Training</small>
          <ul class="list-unstyled my-3 py-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-calendar-2-line icon-24px"></i>
              <span class="fw-medium mx-2">Start Date:</span>
              <span>{{ $fmtDate($edt->training_start_date) }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-calendar-check-line icon-24px"></i>
              <span class="fw-medium mx-2">End Date:</span>
              <span>{{ $fmtDate($edt->training_end_date) }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-map-pin-2-line icon-24px"></i>
              <span class="fw-medium mx-2">Venue:</span>
              <span>{{ $edt->training_venue ?? 'N/A' }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-group-line icon-24px"></i>
              <span class="fw-medium mx-2">Participants:</span>
              <span>{{ $participants->count() }}
                @if ($hiddenDuplicates > 0)
                  <small class="text-danger">({{ $hiddenDuplicates }} repeated CNIC highlighted)</small>
                @endif
                @if ($edt->participant_count !== null && $edt->participant_count !== $totalEntries)
                  <small class="text-danger">(form says {{ $edt->participant_count }})</small>
                @endif
              </span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-calendar-schedule-line icon-24px"></i>
              <span class="fw-medium mx-2">Submitted:</span>
              <span>{{ $edt->submitted_at ? $edt->submitted_at->format('Y-m-d H:i:s') : 'N/A' }}</span>
            </li>
          </ul>

          <small class="card-text text-uppercase text-body-secondary small">ECRP</small>
          <ul class="list-unstyled my-3 py-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-user-star-line icon-24px"></i>
              <span class="fw-medium mx-2">Name:</span>
              <span>{{ $edt->ecrp_name ?? 'N/A' }}</span>
            </li>
            <li class="d-flex align-items-center mb-0">
              <i class="icon-base ri ri-phone-line icon-24px"></i>
              <span class="fw-medium mx-2">Contact:</span>
              <span>{{ $edt->ecrp_contact_no ?? 'N/A' }}</span>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <!-- Right column -->
    <div class="col-xl-8 col-lg-7 col-md-7">
      

      <!-- Participant Roster (all entries; repeated CNICs in light red) -->
      <div class="card mb-6">
        <div class="card-header d-flex align-items-center justify-content-between">
          <h5 class="card-title mb-0">
            <i class="icon-base ri ri-group-line icon-24px text-body me-2"></i>
            Participant Roster
          </h5>
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-label-primary">{{ $participants->count() }} {{ \Illuminate\Support\Str::plural('participant', $participants->count()) }}</span>
            @if ($can['edit'])
              <button type="button" class="btn btn-sm btn-info" id="btnAddParticipant">
                <i class="ri-add-line"></i> Add Participant
              </button>
            @endif
          </div>
        </div>
        <div class="card-body">

          <div class="d-flex flex-wrap align-items-center gap-4 mb-3 small">
            <span class="fw-medium text-body-secondary">Row colors:</span>
            <span class="d-inline-flex align-items-center gap-2">
              <span class="legend-swatch legend-red"></span>
              Repeated CNIC (already in an earlier training or earlier in this roster)
            </span>
            <span class="d-inline-flex align-items-center gap-2">
              <span class="legend-swatch legend-orange"></span>
              PSC check failed (CNIC not in an approved PSC, or nominee not in the same family)
            </span>
            <span class="d-inline-flex align-items-center gap-2">
              <span class="legend-swatch legend-both"></span>
              Both problems
            </span>
            <span class="d-inline-flex align-items-center gap-2">
              <span class="legend-swatch legend-none"></span>
              No issues
            </span>
          </div>

          @if ($hiddenDuplicates > 0)
            <p class="text-body-secondary small mb-3">
              {{ $hiddenDuplicates }} {{ \Illuminate\Support\Str::plural('entry', $hiddenDuplicates) }} below
              {{ $hiddenDuplicates === 1 ? 'is' : 'are' }} highlighted in light red because the same CNIC already appears in an earlier training or earlier in this roster.
            </p>
          @endif
          <div class="table-responsive">
            <table class="table table-bordered table-hover">
              <thead class="table-light">
                <tr>
                  <th style="width: 5%">#</th>
                  <th>Name</th>
                  <th>CNIC</th>
                  <th>Attends As</th>
                  <th>Nominee</th>
                  <th>Contact</th>
                  <th>Trade</th>
                  <th>CNIC Images</th>
                  @if ($can['edit'])
                    <th style="width: 12%">Actions</th>
                  @endif
                </tr>
              </thead>
              <tbody>
                @forelse ($participants as $p)
                                   @php
                    $isDuplicate = in_array($p->id, $duplicateIds);
                    $dup = $duplicateInfo[$p->id] ?? null;
                    $warns = $pscWarnings[$p->id] ?? [];
                  @endphp
                  <tr class="{{ $isDuplicate ? 'row-duplicate' : '' }} {{ $warns ? 'row-psc-warning' : '' }}">
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>
                      {{ $p->participant_name ?? 'N/A' }}
                      @if ($p->source === 'manual')
                        <span class="badge bg-label-secondary">Added manually</span>
                      @endif

                      @if ($dup && $dup['type'] === 'earlier')
                        <div class="small text-danger mt-1">
                          <i class="ri-error-warning-line"></i>
                          CNIC already used in
                          @if ($dup['url'])
                            <a href="{{ $dup['url'] }}" target="_blank" class="text-danger fw-semibold text-decoration-underline">
                              EDT #{{ $dup['edt_id'] }}
                            </a>
                          @else
                            <span class="fw-semibold">EDT #{{ $dup['edt_id'] }}</span>
                          @endif
                          <span class="text-body-secondary">
                            ({{ collect([$dup['district'], $dup['village'], $dup['date']])->filter()->implode(' · ') }})
                          </span>
                        </div>
                                            @elseif ($dup && $dup['type'] === 'same')
                        <div class="small text-danger mt-1">
                          <i class="ri-error-warning-line"></i>
                          Repeated in this roster (same as row #{{ $dup['row'] }})
                        </div>
                      @endif

                      @foreach ($warns as $w)
                        <div class="small mt-1" style="color:#b25e00">
                          <i class="ri-error-warning-line"></i> {{ $w['text'] }}
                          @if ($w['url'])
                            <a href="{{ $w['url'] }}" target="_blank" class="fw-semibold text-decoration-underline" style="color:#b25e00">View PSC</a>
                          @endif
                        </div>
                      @endforeach
                    </td>
                    <td>{{ $p->cnic_no ?? 'N/A' }}</td>
                    <td>
                      @if ($p->participant_status)
                        <span class="badge bg-label-{{ strtolower($p->participant_status) === 'nominee' ? 'info' : 'success' }}">{{ $p->participant_status }}</span>
                      @else
                        N/A
                      @endif
                    </td>
                    <td>
                      @if ($p->nominee_name || $p->nominee_cnic || $p->nominee_contact_no)
                        {{ $p->nominee_name ?? 'N/A' }}
                        <div class="text-body-secondary small">{{ $p->nominee_cnic ?? 'N/A' }}</div>
                        <div class="text-body-secondary small">{{ $p->nominee_contact_no ?? 'N/A' }}</div>
                      @else
                        N/A
                      @endif
                    </td>
                    <td>{{ $p->contact_no ?? 'N/A' }}</td>
                    <td>{{ $p->trade ?? 'N/A' }}</td>
                                        <td class="text-nowrap">
                      @php $imgs = $cnicImages[$p->id] ?? []; @endphp
                      @foreach (['front' => 'Front', 'back' => 'Back'] as $side => $label)
                        @if (!empty($imgs[$side]))
                          <a href="{{ $imgs[$side] }}" target="_blank" title="CNIC {{ $label }}" class="me-1">
                            <img src="{{ $imgs[$side] }}" alt="CNIC {{ $label }}" class="doc-thumb cnic-thumb">
                          </a>
                        @else
                          <span class="doc-thumb doc-thumb-empty cnic-thumb d-inline-flex align-items-center justify-content-center me-1"
                            title="CNIC {{ $label }} not available">N/A</span>
                        @endif
                      @endforeach
                    </td>
                    @if ($can['edit'])
                      <td class="text-center text-nowrap">
                        <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-pill btn-edit-participant"
                          title="Edit participant" data-id="{{ $p->id }}"
                          data-participant="{{ json_encode([
                              'participant_name' => $p->participant_name,
                              'cnic_no' => $p->cnic_no,
                              'category' => $p->category,
                              'participant_status' => $p->participant_status,
                              'contact_no' => $p->contact_no,
                              'trade' => $p->trade,
                              'nominee_name' => $p->nominee_name,
                              'nominee_cnic' => $p->nominee_cnic,
                              'nominee_contact_no' => $p->nominee_contact_no,
                          ]) }}">
                          <i class="icon-base ri ri-edit-line icon-18px"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-delete-participant"
                          title="Delete participant" data-id="{{ $p->id }}">
                          <i class="icon-base ri ri-delete-bin-7-line icon-18px"></i>
                        </button>
                      </td>
                    @endif
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ $can['edit'] ? 9 : 8 }}" class="text-center text-muted py-4">
                  <i class="ri-user-unfollow-line me-2"></i>
                      N/A - no roster members
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>



      

      <!-- Documents & Photos: every slot is listed; N/A until the file exists in public/edt_files -->
      <div class="card mb-6">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="icon-base ri ri-attachment-2 icon-24px text-body me-2"></i>
            Documents &amp; Photos
          </h5>
        </div>
        <div class="card-body">
          <div class="row g-4">
            @foreach ($documents as $f)
              <div class="col-sm-6 col-xl-4">
                <div class="d-flex align-items-center">
                  @if ($f['url'])
                    <a href="{{ $f['url'] }}" target="_blank" class="me-3">
                      @if ($f['is_image'])
                        <img src="{{ $f['url'] }}" alt="{{ $f['label'] }}" class="doc-thumb">
                      @else
                        <span class="doc-thumb d-flex align-items-center justify-content-center bg-label-secondary">
                          <i class="ri-file-text-line icon-24px"></i>
                        </span>
                      @endif
                    </a>
                    <div>
                      <div class="fw-medium mb-1">{{ $f['label'] }}</div>
                      <a href="{{ $f['url'] }}" target="_blank" class="btn btn-sm btn-primary">
                        <i class="ri-eye-line me-1"></i> View
                      </a>
                    </div>
                  @else
                    <span class="doc-thumb doc-thumb-empty d-flex align-items-center justify-content-center me-3"
                      title="{{ $f['name'] ? 'File not found in public/edt_files: ' . $f['name'] : 'No file recorded' }}">N/A</span>
                    <div>
                      <div class="fw-medium mb-1">{{ $f['label'] }}</div>
                      <span class="text-muted">N/A</span>
                    </div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>

            <style>
        .doc-thumb {
          width: 80px;
          height: 80px;
          object-fit: cover;
          border-radius: 8px;
          border: 1px solid #dee2e6;
          transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .cnic-thumb {
          width: 64px;
          height: 44px;
        }

        a:hover > .doc-thumb {
          transform: scale(1.08);
          box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .doc-thumb-empty {
          border-style: dashed;
          color: #8c8c8c;
          font-size: 13px;
          flex-shrink: 0;
        }

        /* Roster: repeated CNIC (light red) */
        .row-duplicate > td,
        .table-hover > tbody > tr.row-duplicate:hover > td {
          background-color: rgba(254, 130, 132, 0.18) !important;
          box-shadow: none !important;
        }

        /* Roster: PSC check failed (light orange) */
        .row-psc-warning > td,
        .table-hover > tbody > tr.row-psc-warning:hover > td {
          background-color: rgba(255, 171, 0, 0.16) !important;
          box-shadow: none !important;
        }

        /* Roster: both problems (deeper orange-red); more specific, so it wins over the two rules above */
        .row-duplicate.row-psc-warning > td,
        .table-hover > tbody > tr.row-duplicate.row-psc-warning:hover > td {
          background-color: rgba(255, 120, 60, 0.28) !important;
          box-shadow: none !important;
        }

        /* Legend swatches above the roster table */
        .legend-swatch {
          display: inline-block;
          width: 18px;
          height: 18px;
          border-radius: 4px;
          border: 1px solid #dee2e6;
          flex-shrink: 0;
        }

        .legend-red { background-color: rgba(254, 130, 132, 0.35); }
        .legend-orange { background-color: rgba(255, 171, 0, 0.32); }
        .legend-both { background-color: rgba(255, 120, 60, 0.45); }
        .legend-none { background-color: #fff; }
      </style>

      <!-- Activity Timeline & Actions -->
      <div class="card card-action mb-6">
        <div class="card-header align-items-center">
          <h5 class="card-action-title mb-0">
            <i class="icon-base ri ri-bar-chart-2-line icon-24px text-body me-4"></i>
            Activity Timeline &amp; Actions
          </h5>
        </div>
        <div class="card-body pt-5">
          <div class="mb-4 d-flex flex-wrap gap-2" id="action-buttons-container">
            @if ($can['approve'])
              <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal">
                <i class="ri-check-line"></i> Approve
              </button>
            @endif
            @if ($can['send_to_review'])
              <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#underReviewModal">
                <i class="ri-close-line"></i> Send to Under Review
              </button>
            @endif
            @if ($can['forward'])
              <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#forwardModal">
                <i class="ri-check-line"></i> Forward to Head Office
              </button>
            @endif
            @if ($can['edit'])
              <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editModal">
                <i class="ri-edit-line"></i> Edit
              </button>
            @endif
            <a href="{{ route('edt.pdf', $edt->id) }}" target="_blank" class="btn btn-info">
              <i class="ri-file-pdf-line"></i> Download PDF
            </a>
            <a href="{{ url('/edt?status=' . $edt->status) }}" class="btn btn-secondary">
              <i class="ri-arrow-left-line"></i> Back
            </a>
          </div>

          <ul class="timeline card-timeline mb-0">
            @forelse($edt->statuses->sortByDesc('created_at') as $log)
              @php $m = $statusMeta[$log->status] ?? ['label' => ucfirst($log->status), 'color' => 'secondary']; @endphp
              <li class="timeline-item timeline-item-transparent">
                <span class="timeline-point timeline-point-{{ $m['color'] }}"></span>
                <div class="timeline-event">
                  <div class="timeline-header mb-3">
                    <h6 class="mb-0">{{ $m['label'] }} by {{ $log->user->name ?? 'Unknown' }}</h6>
                    <small class="text-body-secondary">{{ $log->created_at->diffForHumans() }}</small>
                  </div>
                  <p class="mb-2">
                    <strong>Status:</strong>
                    <span class="badge bg-{{ $m['color'] }}">{{ $m['label'] }}</span>
                  </p>
                  @if ($log->comments)
                    <p class="mb-2"><strong>Comments:</strong> {{ $log->comments }}</p>
                  @endif
                </div>
              </li>
            @empty
              <li class="timeline-item timeline-item-transparent">
                <div class="timeline-event">
                  <p class="mb-0 text-muted">No activity yet</p>
                </div>
              </li>
            @endforelse
          </ul>
        </div>
      </div>
    </div>
  </div>

  <!-- Forward Modal -->
  @if ($can['forward'])
    <div class="modal fade" id="forwardModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <form id="forwardForm" action="{{ route('edt.forward', $edt->id) }}" method="POST">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title">Forward to Head Office</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label">Comments (Optional)</label>
                <textarea name="comments" class="form-control" rows="3"></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-success">Forward</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <!-- Under Review Modal -->
  @if ($can['send_to_review'])
    <div class="modal fade" id="underReviewModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <form id="underReviewForm" action="{{ route('edt.under-review', $edt->id) }}" method="POST">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title">Send to Under Review</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label">Comments (Required)</label>
                <textarea name="comments" class="form-control" rows="3" required placeholder="Please describe what needs correction..."></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-danger">Send to Under Review</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <!-- Approve Modal -->
  @if ($can['approve'])
    <div class="modal fade" id="approveModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <form id="approveForm" action="{{ route('edt.approve', $edt->id) }}" method="POST">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title">Approve Record</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label">Comments (Optional)</label>
                <textarea name="comments" class="form-control" rows="3"></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-success">Approve</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <!-- Edit Modal -->
  @if ($can['edit'])
    <div class="modal fade" id="editModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <form id="editForm" action="{{ route('edt.update', $edt->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-header">
              <h5 class="modal-title">Edit EDT Data</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">District</label>
                  <input type="text" class="form-control" value="{{ $edt->district_label }}" readonly disabled>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Tehsil</label>
                  <input type="text" class="form-control" value="{{ $edt->tehsil_label }}" readonly disabled>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">UC</label>
                  <input type="text" class="form-control" value="{{ $edt->uc_label }}" readonly disabled>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Village</label>
                  <input type="text" class="form-control" value="{{ $edt->village_label }}" readonly disabled>
                </div>
                <div class="col-md-12 mb-3">
                  <label class="form-label">Training Venue</label>
                  <input type="text" name="training_venue" class="form-control" value="{{ $edt->training_venue }}" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Training Start Date</label>
                  <input type="date" name="training_start_date" class="form-control"
                    value="{{ $edt->training_start_date ? $edt->training_start_date->format('Y-m-d') : '' }}" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Training End Date</label>
                  <input type="date" name="training_end_date" class="form-control"
                    value="{{ $edt->training_end_date ? $edt->training_end_date->format('Y-m-d') : '' }}" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">ECRP Name</label>
                  <input type="text" name="ecrp_name" class="form-control" value="{{ $edt->ecrp_name }}" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">ECRP Contact No</label>
                  <input type="text" name="ecrp_contact_no" class="form-control" value="{{ $edt->ecrp_contact_no }}" required>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <!-- Add / Edit Participant Modal -->
  @if ($can['edit'])
    <div class="modal fade" id="participantModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <form id="participantForm" action="#" method="POST">
            @csrf
            <input type="hidden" name="_method" value="PUT" id="participantMethod" disabled>
            <div class="modal-header">
              <h5 class="modal-title" id="participantModalTitle">Add Participant</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Name</label>
                  <input type="text" name="participant_name" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">CNIC</label>
                  <input type="text" name="cnic_no" class="form-control cnic-input" pattern="[0-9]{5}-[0-9]{7}-[0-9]"
                    maxlength="15" inputmode="numeric" placeholder="12345-1234567-1"
                    title="CNIC must be 13 digits: 12345-1234567-1" required>
                </div>
                {{-- Category hidden for now; kept so the value is preserved on edit --}}
                <input type="hidden" name="category">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Attends As</label>
                  <select name="participant_status" class="form-select" required>
                    <option value="">Select</option>
                    <option value="Self">Self</option>
                    <option value="Nominee">Nominee</option>
                  </select>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Contact No</label>
                  <input type="text" name="contact_no" class="form-control phone-input" pattern="[0-9]{11}"
                    maxlength="11" inputmode="numeric" placeholder="03001234567"
                    title="Contact must be exactly 11 digits" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Trade</label>
                  <input type="text" name="trade" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                  <label class="form-label">Nominee Name</label>
                  <input type="text" name="nominee_name" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                  <label class="form-label">Nominee CNIC</label>
                  <input type="text" name="nominee_cnic" class="form-control cnic-input" pattern="[0-9]{5}-[0-9]{7}-[0-9]"
                    maxlength="15" inputmode="numeric" placeholder="12345-1234567-1"
                    title="CNIC must be 13 digits: 12345-1234567-1">
                </div>
                <div class="col-md-4 mb-3">
                  <label class="form-label">Nominee Contact No</label>
                  <input type="text" name="nominee_contact_no" class="form-control phone-input" pattern="[0-9]{11}"
                    maxlength="11" inputmode="numeric" placeholder="03001234567"
                    title="Contact must be exactly 11 digits">
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Save</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  @if ($lat !== null)
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const pos = [{{ $lat }}, {{ $lng }}];
        const map = L.map('edtMap').setView(pos, 15);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
          maxZoom: 19,
          attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        L.marker(pos).addTo(map)
          .bindPopup('{{ e($edt->village_label) }}<br>{{ $lat }}, {{ $lng }}');
      });
    </script>
  @endif

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

      function errorText(data) {
        if (data && data.errors) {
          return Object.values(data.errors).flat().join('\n');
        }
        return (data && data.message) || 'Something went wrong.';
      }

      function handleFormSubmit(formId, modalId) {
        const form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', function(e) {
          e.preventDefault();
          const submitButton = form.querySelector('button[type="submit"]');
          if (submitButton) submitButton.disabled = true;

          fetch(form.getAttribute('action'), {
              method: 'POST',
              headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
              },
              body: new FormData(form)
            })
            .then(response => response.json().then(data => ({ ok: response.ok, data })))
            .then(({ ok, data }) => {
              if (ok && data.success) {
                const modalElement = document.getElementById(modalId);
                const modal = modalElement ? bootstrap.Modal.getInstance(modalElement) : null;
                if (modal) modal.hide();

                Swal.fire({
                  title: 'Success!',
                  text: data.message,
                  icon: 'success',
                  timer: 2000,
                  showConfirmButton: false
                }).then(() => window.location.reload());
              } else {
                if (submitButton) submitButton.disabled = false;
                Swal.fire({
                  title: 'Error!',
                  text: errorText(data),
                  icon: 'error'
                });
              }
            })
            .catch(() => {
              if (submitButton) submitButton.disabled = false;
              Swal.fire({
                title: 'Error!',
                text: 'Network error. Please try again.',
                icon: 'error'
              });
            });
        });
      }

      handleFormSubmit('forwardForm', 'forwardModal');
      handleFormSubmit('underReviewForm', 'underReviewModal');
      handleFormSubmit('approveForm', 'approveModal');
      handleFormSubmit('editForm', 'editModal');
    });
  </script>


  @if ($can['edit'])
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const baseUrl = @json(url('/edt/' . $edt->id . '/participants'));
        const modalEl = document.getElementById('participantModal');
        const form = document.getElementById('participantForm');
        const methodInput = document.getElementById('participantMethod');
        const title = document.getElementById('participantModalTitle');
        const fields = ['participant_name', 'cnic_no', 'category', 'participant_status', 'contact_no', 'trade',
          'nominee_name', 'nominee_cnic', 'nominee_contact_no'];

        function formatCnic(value) {
          const d = value.replace(/\D/g, '').slice(0, 13);
          let out = d.slice(0, 5);
          if (d.length > 5) out += '-' + d.slice(5, 12);
          if (d.length > 12) out += '-' + d.slice(12);
          return out;
        }

        document.querySelectorAll('.cnic-input').forEach(input => {
          input.addEventListener('input', () => { input.value = formatCnic(input.value); });
        });

        document.querySelectorAll('.phone-input').forEach(input => {
          input.addEventListener('input', () => { input.value = input.value.replace(/\D/g, '').slice(0, 11); });
        });

        function errorText(data) {
          if (data && data.errors) return Object.values(data.errors).flat().join('\n');
          return (data && data.message) || 'Something went wrong.';
        }

        function openModal(mode, id, values) {
          form.reset();
          fields.forEach(name => {
            form.elements[name].value = values && values[name] ? values[name] : '';
          });
          if (mode === 'edit') {
            form.setAttribute('action', baseUrl + '/' + id);
            methodInput.disabled = false; // sends _method=PUT
            title.textContent = 'Edit Participant';
          } else {
            form.setAttribute('action', baseUrl);
            methodInput.disabled = true;
            title.textContent = 'Add Participant';
          }
          bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }

        const addButton = document.getElementById('btnAddParticipant');
        if (addButton) addButton.addEventListener('click', () => openModal('add'));

        document.querySelectorAll('.btn-edit-participant').forEach(button => {
          button.addEventListener('click', () =>
            openModal('edit', button.dataset.id, JSON.parse(button.dataset.participant)));
        });

        form.addEventListener('submit', function(e) {
          e.preventDefault();
          const submitButton = form.querySelector('button[type="submit"]');
          submitButton.disabled = true;

          fetch(form.getAttribute('action'), {
              method: 'POST',
              headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
              body: new FormData(form)
            })
            .then(response => response.json().then(data => ({ ok: response.ok, data })))
            .then(({ ok, data }) => {
              if (ok && data.success) {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                Swal.fire({ title: 'Success!', text: data.message, icon: 'success', timer: 1800, showConfirmButton: false })
                  .then(() => window.location.reload());
              } else {
                submitButton.disabled = false;
                Swal.fire({ title: 'Error!', text: errorText(data), icon: 'error' });
              }
            })
            .catch(() => {
              submitButton.disabled = false;
              Swal.fire({ title: 'Error!', text: 'Network error. Please try again.', icon: 'error' });
            });
        });

        document.querySelectorAll('.btn-delete-participant').forEach(button => {
          button.addEventListener('click', function() {
            Swal.fire({
              title: 'Delete Participant',
              text: 'Are you sure you want to delete this participant?',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonText: 'Yes, delete',
              cancelButtonText: 'Cancel'
            }).then(result => {
              if (!result.isConfirmed) return;

              fetch(baseUrl + '/' + button.dataset.id, {
                  method: 'DELETE',
                  headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
                })
                .then(response => response.json().then(data => ({ ok: response.ok, data })))
                .then(({ ok, data }) => {
                  if (ok && data.success) {
                    Swal.fire({ title: 'Deleted!', text: data.message, icon: 'success', timer: 1800, showConfirmButton: false })
                      .then(() => window.location.reload());
                  } else {
                    Swal.fire({ title: 'Error!', text: errorText(data), icon: 'error' });
                  }
                })
                .catch(() => Swal.fire({ title: 'Error!', text: 'Network error. Please try again.', icon: 'error' }));
            });
          });
        });
      });
    </script>
  @endif

@endsection