@extends('layouts/layoutMaster')

@section('title', 'Social Engagement Details')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Social Engagement Event Details</h4>
                
            </div>
            <a href="{{ route('social-engagement.index') }}" class="btn btn-outline-secondary">Back to List</a>
        </div>
    </div>

    @if($engagement->status === 'under_review' && !empty($engagement->rejection_reason))
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-warning">
                    <strong>Returned for corrections:</strong> {{ $engagement->rejection_reason }}
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-xl-4 col-lg-5 col-md-5">
            <!-- Event Summary Card -->
            <div class="card mb-6">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="icon-base ri ri-briefcase-line icon-24px text-body me-2"></i>
                        Event Summary
                    </h5>
                </div>
                <div class="card-body">
                    <small class="card-text text-uppercase text-body-secondary small">Basic Details</small>
                    <ul class="list-unstyled my-3 py-1">
                        <li class="d-flex align-items-center mb-3">
                            <i class="icon-base ri ri-flag-line icon-20px"></i>
                            <span class="fw-medium mx-2">Level:</span>
                            <span>{{ $engagement->event_level }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="icon-base ri ri-compass-3-line icon-20px"></i>
                            <span class="fw-medium mx-2">District:</span>
                            <span>{{ $engagement->district?->name ?? 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="icon-base ri ri-compass-2-line icon-20px"></i>
                            <span class="fw-medium mx-2">Tehsil:</span>
                            <span>{{ $engagement->tehsil?->name ?? 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="icon-base ri ri-calendar-line icon-20px"></i>
                            <span class="fw-medium mx-2">Date:</span>
                            <span>{{ $engagement->activity_date ? \Carbon\Carbon::parse($engagement->activity_date)->format('d-m-Y') : 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="icon-base ri ri-map-pin-line icon-20px"></i>
                            <span class="fw-medium mx-2">Venue:</span>
                            <span>{{ $engagement->venue ?? 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="icon-base ri ri-group-line icon-20px"></i>
                            <span class="fw-medium mx-2">Participants:</span>
                            <span>{{ ($engagement->attendance_male ?? 0) }}M / {{ ($engagement->attendance_female ?? 0) }}F (Total: {{ $engagement->total_participants ?? 0 }})</span>
                        </li>
                    </ul>
                </div>
            </div>
            
        </div>

        <div class="col-xl-8 col-lg-7 col-md-7">
            <!-- Event Details Card -->
            <div class="card card-action mb-6">
                <div class="card-header align-items-center">
                    <h5 class="card-action-title mb-0">
                        <i class="icon-base ri ri-article-line icon-24px text-body me-4"></i>
                        Event Details
                    </h5>
                </div>
                <div class="card-body">
                    
                    <p class="text-muted mb-1"><strong>Nature of activity:</strong> {{ $engagement->event_type }}</p>
                    <div class="row g-3 mt-3">
                        <div class="col-md-12">
                            <strong>Event Description</strong>
                            <p class="mb-0">{{ $engagement->activity_title }}</p>
                        </div>
                    </div>
                </div>
            </div>




<!-- Participants -->

@if(!empty($engagement->participants) && is_array($engagement->participants))

<div class="card card-action mb-6">

    <div class="card-header align-items-center">

        <h5 class="card-action-title mb-0">

            <i class="icon-base ri ri-group-line icon-24px text-body me-4"></i>

            Participants

        </h5>

    </div>

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-bordered align-middle mb-0">

                <thead>

                    <tr>

                        <th>#</th>

                        <th>Name</th>

                        <th>Participated As</th>

                        <th>Designation</th>

                        <th>Contact</th>

                    </tr>

                </thead>

                <tbody>

                    @foreach($engagement->participants as $index => $participant)

                        <tr>

                            <td>{{ $index + 1 }}</td>

                            <td>{{ $participant['name'] ?? 'N/A' }}</td>

                            <td>{{ ucfirst(str_replace('_', ' ', $participant['role'] ?? '')) }}</td>

                            <td>{{ $participant['designation'] ?? '—' }}</td>

                            <td>{{ $participant['contact'] ?? '—' }}</td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    </div>

</div>

@endif






            <!-- Documents -->
            <div class="card card-action mb-6">
                <div class="card-header align-items-center">
                    <h5 class="card-action-title mb-0">
                        <i class="icon-base ri ri-file-list-3-line icon-24px text-body me-4"></i>
                        Documents
                    </h5>
                </div>
                <div class="card-body">
                   @php
    $docs = $engagement->documents ?? collect([]);
    $inlineImages = [];
    $otherDocs = collect();
    foreach($docs as $doc) {
        $path = $doc->file_path ?? $doc->path ?? null;
        if(!$path) { continue; }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $label = $doc->type === 'stakeholder_info'
            ? 'Activity Report'
            : ucwords(str_replace('_', ' ', $doc->type ?? 'document'));
        if(in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $inlineImages[] = ['path' => $path, 'label' => $label, 'original' => $doc->original_name ?? null];
        } else {
            $otherDocs->push(['path' => $path, 'label' => $label, 'original' => $doc->original_name ?? null]);
        }
    }
@endphp
                    @if(count($inlineImages) > 0)
                        <div class="card mb-3">
                            <div class="card-body">
                                <h6 class="mb-3">Images</h6>
                                <div class="row g-3">
                                    @foreach($inlineImages as $img)
                                        @php
                                            $raw = $img['path'];
                                            $raw = str_replace('\\', '/', $raw);
                                            // normalize common patterns: absolute URLs, /storage paths, and public/ prefix
                                            if(preg_match('/^https?:\/\//', $raw) || str_starts_with($raw, '/storage/')) {
                                                $fileUrl = $raw;
                                            } else {
                                                if(str_starts_with($raw, 'public/')) {
                                                    $raw = substr($raw, 7);
                                                }
                                                // use relative storage path to avoid host/port mismatch
                                                $fileUrl = '/storage/' . ltrim($raw, '/');
                                            }
                                        @endphp
                                        <div class="col-md-4">
                                            <div class="border rounded p-2 h-100 text-center">
                                                <a href="{{ $fileUrl }}" data-caption="{{ $img['label'] }}" class="engagement-image d-block mb-2">
                                                    <img src="{{ $fileUrl }}" alt="{{ $img['label'] }}" class="img-fluid rounded" style="max-height:140px; width:100%; object-fit:cover;">
                                                </a>
                                                <div>
                                                    <small class="text-muted d-block">{{ $img['label'] }}</small>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($otherDocs->count() > 0)
                        <div class="card">
                            <div class="card-body">
                                <h6 class="mb-3">Files</h6>
                                <div class="row g-3">
                                    @foreach($otherDocs as $doc)
                                            @php
                                                $raw = $doc['path'];
                                                $raw = str_replace('\\', '/', $raw);
                                                if(preg_match('/^https?:\/\//', $raw) || str_starts_with($raw, '/storage/')) {
                                                    $fileUrl = $raw;
                                                } else {
                                                    if(str_starts_with($raw, 'public/')) {
                                                        $raw = substr($raw, 7);
                                                    }
                                                    $fileUrl = '/storage/' . ltrim($raw, '/');
                                                }
                                                $ext = strtolower(pathinfo($raw, PATHINFO_EXTENSION));
                                                $isPdf = $ext === 'pdf';
                                            @endphp
                                        <div class="col-md-6">
                                            <div class="border rounded p-3 d-flex justify-content-between align-items-center">
                                                <div>
                                                    <p class="mb-1 fw-semibold">{{ $doc['label'] }}</p>
                                                </div>
                                                <div class="text-end">
                                                    @if($isPdf)
                                                        <a href="{{ $fileUrl }}" target="_blank" class="btn btn-sm btn-outline-danger">
                                                            <i class="ri-file-pdf-line me-1"></i> View PDF
                                                        </a>
                                                    @else
                                                        <a href="{{ $fileUrl }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                            <i class="ri-download-line me-1"></i> Open
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @if(count($inlineImages) === 0 && $otherDocs->count() === 0)
                        <p class="text-muted">No documents uploaded.</p>
                    @endif
                </div>
            </div>

            <!-- Activity Timeline & Actions -->
            <div class="card card-action mb-6">
                <div class="card-header align-items-center">
                    <h5 class="card-action-title mb-0">
                        <i class="icon-base ri ri-time-line icon-24px text-body me-4"></i>
                        Activity Timeline & Actions
                    </h5>
                </div>
                <div class="card-body pt-5">
                    <div class="mb-4 d-flex flex-wrap gap-2" id="action-buttons-container">
                        

@php
    $user = auth()->user();
    $isDistrictStaff = $user->hasAnyRole(['district_staff','dpc']);
    $isHeadOffice = $user->hasAnyRole(['Admin', 'admin', 'Head Office', 'head_office', 'head-office']);
    $canDistrictEdit = $isDistrictStaff && ($user->district_id ?? null) == $engagement->district_id && $engagement->status != 'approved';
    $canAdminEdit = $isHeadOffice && in_array($engagement->status, ['forwarded', 'under_review']);
@endphp




                        @if($canDistrictEdit || $canAdminEdit)
                            <a href="{{ route('social-engagement.edit', $engagement->id) }}" class="btn btn-warning">
                                <i class="ri-edit-line me-1"></i> Edit Event
                            </a>
                        @endif

                        @if($canDistrictEdit)
                            <form method="POST" action="{{ route('social-engagement.submit', $engagement->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-warning">
                                    <i class="ri-send-plane-line me-1"></i> {{ $engagement->status === 'under_review' ? 'Resubmit' : 'Submit for review' }}
                                </button>
                            </form>
                        @endif

                        @if($isHeadOffice)
                            @if($engagement->status !== 'approved')
                                <form method="POST" action="{{ route('social-engagement.approve', $engagement->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success">
                                        <i class="ri-check-line me-1"></i> Approve
                                    </button>
                                </form>
                                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#underReviewModal">
                                    <i class="ri-close-line me-1"></i> Send for under review
                                </button>
                            @endif
                        @endif
                        <a href="{{ route('social-engagement.index') }}" class="btn btn-secondary">
                            <i class="ri-arrow-left-line me-1"></i> Back to List
                        </a>
                    </div>
                    <ul class="timeline card-timeline mb-0">
                        @forelse($engagement->statuses->sortByDesc('created_at') as $status)
                            @php
                                $point = 'secondary';
                                if(in_array($status->status, ['approved','created','forwarded'])) $point = 'success';
                                if(in_array($status->status, ['rejected','deleted'])) $point = 'danger';
                                if(in_array($status->status, ['under_review','updated'])) $point = 'warning';
                            @endphp
                            <li class="timeline-item timeline-item-transparent">
                                <span class="timeline-point timeline-point-{{ $point }}"></span>
                                <div class="timeline-event">
                                    <div class="timeline-header mb-3">
                                        <h6 class="mb-0">{{ ucfirst(str_replace('_', ' ', $status->status)) }} by {{ $status->user?->name ?? 'System' }}</h6>
                                        <small class="text-body-secondary">{{ $status->created_at ? $status->created_at->diffForHumans() : 'N/A' }}</small>
                                    </div>
                                    <p class="mb-2">
                                        <strong>Status:</strong>
                                        <span class="badge bg-{{ $point }}">{{ ucfirst(str_replace('_', ' ', $status->status)) }}</span>
                                    </p>
                                    @if($status->comments)
                                        <p class="mb-2"><strong>Comments:</strong> {{ $status->comments }}</p>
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

<!-- Image Lightbox Modal -->
<div class="modal fade" id="engagementImageModal" tabindex="-1" aria-labelledby="engagementImageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="engagementImageModalLabel">Image preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img id="engagementLightboxImg" src="" alt="Preview" class="img-fluid" style="max-height:70vh; width:auto;">
                <div id="engagementLightboxCaption" class="mt-2 text-muted small"></div>
            </div>
            <div class="modal-footer">
                <a id="engagementLightboxOpenLink" href="#" target="_blank" class="btn btn-outline-primary">
                    <i class="ri-external-link-line me-1"></i> Open in new tab
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Under Review Modal (Head Office -> send back to district) -->
<div class="modal fade" id="underReviewModal" tabindex="-1" aria-labelledby="underReviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('social-engagement.under-review', $engagement->id) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="underReviewModalLabel">Send to District for Corrections</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Comments / Instructions</label>
                        <textarea name="comment" class="form-control" rows="4" required placeholder="Describe what needs to be corrected"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Send to District</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('page-script')
<script>
document.addEventListener('DOMContentLoaded', function() {
        const modalEl = document.getElementById('engagementImageModal');
        if(!modalEl) return;
        const bsModal = new bootstrap.Modal(modalEl);
        document.querySelectorAll('.engagement-image').forEach(function(anchor) {
                anchor.addEventListener('click', function(e) {
                        e.preventDefault();
                        const src = this.getAttribute('href') || this.querySelector('img')?.src;
                        const caption = this.dataset.caption || '';
                        if(!src) return window.open(this.getAttribute('href'), '_blank');
                        document.getElementById('engagementLightboxImg').src = src;
                        document.getElementById('engagementImageModalLabel').textContent = caption || 'Image preview';
                        document.getElementById('engagementLightboxCaption').textContent = caption || '';
                        const openLink = document.getElementById('engagementLightboxOpenLink');
                        openLink.href = src;
                        bsModal.show();
                });
        });
});
</script>
@endpush
        </div>
    </div>
</div>
@endsection
