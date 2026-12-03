@extends('layouts/layoutMaster')

@section('title', 'Generate NFR')

@section('content')
<div class="container-fluid">
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0"><i class="ri-file-text-line me-2"></i>Generate Note For Record (NFR)</h4>
                <p class="text-muted mb-0">
                    @if($type === 'procurement')
                        Search by CNIC and generate a Procurement &amp; Distribution NFR for the selected beneficiaries only
                    @else
                        Search by CNIC and generate an Approved NFR for the selected beneficiaries only
                    @endif
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('igg.nfr.index', ['type' => $type]) }}" class="btn btn-outline-secondary">
                    <i class="ri-history-line me-1"></i>NFR History
                </a>
                <a href="{{ route('igg-index') }}" class="btn btn-outline-secondary">Back to IGG List</a>
            </div>
        </div>
    </div>

    <ul class="nav nav-pills mb-4">
        <li class="nav-item">
            <a class="nav-link {{ $type === 'procurement' ? 'active' : '' }}"
               href="{{ route('igg.nfr.generate-form', ['type' => 'procurement']) }}">Procurement &amp; Distribution</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $type === 'approved' ? 'active' : '' }}"
               href="{{ route('igg.nfr.generate-form', ['type' => 'approved']) }}">Approved</a>
        </li>
    </ul>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="mb-3">Select Beneficiaries by CNIC &mdash; {{ $typeLabel }}</h5>

            {{-- Step 1: CNIC search --}}
            <form method="GET" action="{{ route('igg.nfr.generate-form') }}" class="mb-4">
                <input type="hidden" name="type" value="{{ $type }}">
                <label class="form-label">CNICs (comma, space or new-line separated; dashes optional)</label>
                <textarea name="search" rows="4" class="form-control mb-2"
                          placeholder="12345-1234567-1, 1234512345672, ...">{{ $search }}</textarea>
                <button type="submit" class="btn btn-primary">
                    <i class="ri-search-line me-1"></i>Find Beneficiaries
                </button>
            </form>

            @if($search !== '')

                {{-- CNICs that don't exist at all --}}
                @if(count($notFound))
                    <div class="alert alert-warning">
                        <strong>{{ count($notFound) }} CNIC(s) not found:</strong> {{ implode(', ', $notFound) }}
                    </div>
                @endif

                {{-- CNICs that exist but can't go in this NFR --}}
                @if(count($ineligible))
                    <div class="alert alert-secondary">
                        <strong>{{ count($ineligible) }} found but not eligible for this NFR:</strong>
                        <ul class="mb-0">
                            @foreach($ineligible as $row)
                                <li>{{ $row['cnic'] }} &ndash; {{ $row['name'] }} ({{ $row['reason'] }})</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($totalPending === 0)
                    <div class="alert alert-info mb-0">
                        <i class="ri-information-line me-2"></i>
                        No eligible {{ $typeLabel }} beneficiaries matched.
                    </div>
                @elseif($missingProvider > 0)
                    <div class="alert alert-danger mb-0">
                        {{ $missingProvider }} matched beneficiary/beneficiaries have no payment system set. Edit those IGG records first.
                    </div>
                @else

                    {{-- Summary cards --}}
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="border rounded p-3 text-center">
                                <div class="text-muted small">Matched Beneficiaries</div>
                                <div class="fs-4 fw-bold">{{ $totalPending }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="border rounded p-3 text-center">
                                <div class="text-muted small">Total Gross Amount</div>
                                <div class="fs-4 fw-bold">PKR {{ number_format($totalAmount, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="border rounded p-3 text-center">
                                <div class="text-muted small">Districts Involved</div>
                                <div class="fs-4 fw-bold">{{ $districtBreakdown->count() }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- District breakdown --}}
                    <table class="table table-bordered mb-4">
                        <thead class="table-light">
    <tr>
        <th>District</th>
        <th>Beneficiary Count</th>
        <th>Total Approved Capital (PKR)</th>
    </tr>
</thead>
                        <tbody>
                            @foreach($districtBreakdown as $row)
                            <tr>
                                <td>{{ $row['name'] }}</td>
                                <td>{{ $row['count'] }}</td>
                                <td>{{ number_format($row['total'], 2) }}</td>
                            </tr>
                            @endforeach
                            <tr class="table-light fw-bold">
                                <td>Grand Total</td>
                                <td>{{ $totalPending }}</td>
                                <td>{{ number_format($totalAmount, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>

                    {{-- Step 2 + 3: select and generate --}}
                    <form method="POST" action="{{ route('igg.nfr.generate') }}" id="nfrGenerateForm">
                        @csrf
                        <input type="hidden" name="type" value="{{ $type }}">

                        <h6 class="mb-2">Matched beneficiaries (uncheck any you want to leave out)</h6>
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered">
                                <thead class="table-light">
    <tr>
        <th style="width:40px"><input type="checkbox" id="checkAll" checked></th>
        <th>CNIC</th>
        <th>Name</th>
        <th>District</th>
        <th>Status</th>
        <th>Amount (PKR)</th>
    </tr>
</thead>
                                <tbody>
                                    @foreach($pending as $igg)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="igg-check" name="igg_ids[]"
                                                   value="{{ $igg->id }}" checked>
                                        </td>
                                        <td>{{ $igg->cnic }}</td>
                                        <td>{{ $igg->beneficiary_name }}</td>
                                        <td>{{ $igg->district->name ?? 'N/A' }}</td>
					<td>{{ $statusLabels[$igg->status] ?? ucwords(str_replace('_', ' ', $igg->status)) }}</td>
                                        <td>{{ number_format($igg->amount, 2) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <h6 class="mb-2">Service charge per beneficiary, by payment system</h6>
                        <table class="table table-bordered mb-4">
                            <thead class="table-light">
                                <tr>
                                    <th>Payment System</th>
                                    <th>Matched Beneficiaries</th>
                                    <th>Gross (PKR)</th>
                                    <th style="width:260px">Charge per beneficiary (PKR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($providerBreakdown as $row)
                                <tr>
                                    <td>{{ $row['name'] }}</td>
                                    <td>{{ $row['count'] }}</td>
                                    <td>{{ number_format($row['total'], 2) }}</td>
                                    <td>
                                        <input type="number" step="0.01" min="0" class="form-control"
                                               name="charges[{{ $row['provider_id'] }}]"
                                               value="{{ old('charges.' . $row['provider_id'], $row['default_charge']) }}" required>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary btn-lg" id="generateBtn">
                                <i class="ri-file-add-line me-1"></i>Generate {{ $typeLabel }} NFR for
                                <span id="selCount">{{ $totalPending }}</span> beneficiary/beneficiaries
                            </button>
                        </div>
                    </form>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection

@section('page-script')
<script>
    const form = document.getElementById('nfrGenerateForm');
    if (form) {
        const checks = () => [...document.querySelectorAll('.igg-check')];

        const refresh = () => {
            const n = checks().filter(c => c.checked).length;
            document.getElementById('selCount').textContent = n;
            document.getElementById('generateBtn').disabled = n === 0;
        };

        document.getElementById('checkAll').addEventListener('change', e => {
            checks().forEach(c => c.checked = e.target.checked);
            refresh();
        });

        checks().forEach(c => c.addEventListener('change', refresh));

        form.addEventListener('submit', function (e) {
            const n = checks().filter(c => c.checked).length;
            if (!confirm('This will lock the ' + n + ' selected {{ $typeLabel }} beneficiaries into a new NFR. Continue?')) {
                e.preventDefault();
            }
        });
    }
</script>
@endsection