@extends('layouts.backoffice')

@section('title', 'Database Search & Filter')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1 text-white">Camper Database &amp; Medical Filter</h3>
            <p class="text-muted small mb-0">Search and filter participants across seasons by medical conditions, medications, gender, phone status, and payments.</p>
        </div>
        <div class="d-grid d-sm-flex gap-2 w-100 w-md-auto">
            <a href="{{ route('backoffice.reports.database.pdf', request()->all()) }}" target="_blank" class="btn btn-outline-danger btn-sm d-flex align-items-center justify-content-center gap-1 py-2 px-3">
                <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF Report
            </a>
            <a href="{{ route('backoffice.admin.dashboard') }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center justify-content-center gap-1 py-2 px-3">
                <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Filter Bar Card -->
    <div class="camp-card p-3 p-md-4 mb-4">
        <form action="{{ route('backoffice.admin.database') }}" method="GET" class="row g-2 g-md-3">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Keyword Search</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent text-danger"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, email, phone...">
                </div>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Camp Season</label>
                <select class="form-select" name="season_id">
                    <option value="">All Seasons</option>
                    @foreach($allSeasons as $s)
                        <option value="{{ $s->id }}" {{ ($filters['season_id'] ?? ($season ? $season->id : '')) == $s->id ? 'selected' : '' }}>
                            {{ $s->name }} ({{ $s->year }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Gender</label>
                <select class="form-select" name="gender">
                    <option value="">All Genders</option>
                    <option value="male" {{ ($filters['gender'] ?? '') === 'male' ? 'selected' : '' }}>Male</option>
                    <option value="female" {{ ($filters['gender'] ?? '') === 'female' ? 'selected' : '' }}>Female</option>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Medical / Allergy</label>
                <select class="form-select" name="has_medical">
                    <option value="">All</option>
                    <option value="yes" {{ ($filters['has_medical'] ?? '') === 'yes' ? 'selected' : '' }}>Has Medical Notes</option>
                    <option value="no" {{ ($filters['has_medical'] ?? '') === 'no' ? 'selected' : '' }}>No Medical Notes</option>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Camp Status</label>
                <select class="form-select" name="status">
                    <option value="">All Statuses</option>
                    <option value="registered" {{ ($filters['status'] ?? '') === 'registered' ? 'selected' : '' }}>Registered</option>
                    <option value="signed_in" {{ ($filters['status'] ?? '') === 'signed_in' ? 'selected' : '' }}>Signed In</option>
                    <option value="withdrawn" {{ ($filters['status'] ?? '') === 'withdrawn' ? 'selected' : '' }}>Withdrawn</option>
                </select>
            </div>

            <div class="col-12 col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-camp-red w-100 d-flex align-items-center justify-content-center gap-1 py-2" title="Filter Database">
                    <i class="bi bi-funnel-fill"></i>
                    <span class="d-md-none">Apply Filters</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Results Container -->
    <div class="camp-card p-0 overflow-hidden">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 px-md-4 py-3 border-bottom border-secondary border-opacity-25">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-danger rounded-pill">{{ $registrations->total() }}</span>
                <span class="text-muted small">campers matching filters</span>
                @if($registrations->hasPages())
                    <span class="text-muted small d-none d-sm-inline">&bull; Page {{ $registrations->currentPage() }} of {{ $registrations->lastPage() }}</span>
                @endif
            </div>
            <a href="{{ route('backoffice.admin.database') }}" class="btn btn-outline-secondary btn-sm py-1 px-2 text-decoration-none">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Clear Filters
            </a>
        </div>

        {{-- Desktop / Large Tablet Table View --}}
        <div class="d-none d-lg-block table-responsive">
            <table class="table table-camp align-middle mb-0">
                <thead>
                    <tr>
                        <th>Camper</th>
                        <th>Season</th>
                        <th>Parent / Contact</th>
                        <th>Medical &amp; Medication Notes</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Payment Progress</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($registrations as $reg)
                        <tr>
                            <td>
                                <a href="javascript:void(0)" class="fw-bold text-white text-decoration-none text-hover-danger d-inline-flex align-items-center gap-1"
                                   data-bs-toggle="modal" data-bs-target="#teenFamilyModal{{ $reg->teen->id }}"
                                   title="Click to view parent info and siblings">
                                    {{ $reg->teen->name }}
                                    <i class="bi bi-people-fill text-danger small" style="font-size:11px;"></i>
                                </a>
                                <div class="small text-muted">{{ $reg->teen->email }} | {{ ucfirst($reg->teen->gender ?: 'N/A') }}</div>
                            </td>
                            <td>
                                <span class="badge bg-dark border text-muted">{{ $reg->campSeason ? $reg->campSeason->name : 'N/A' }}</span>
                            </td>
                            <td>
                                @if($reg->teen->parents->count() > 0)
                                    <div class="fw-semibold">{{ $reg->teen->parents->first()->name }}</div>
                                    <div class="small text-muted">{{ $reg->teen->parents->first()->phone ?: $reg->emergency_contact_phone }}</div>
                                @else
                                    <span class="text-muted small">Emergency: {{ $reg->emergency_contact_phone ?: 'N/A' }}</span>
                                @endif
                            </td>
                            <td>
                                @if($reg->medical_conditions || $reg->medication_notes)
                                    <div class="p-2 rounded bg-danger-subtle text-danger small border border-danger">
                                        @if($reg->medical_conditions)
                                            <div><strong>Conditions:</strong> {{ $reg->medical_conditions }}</div>
                                        @endif
                                        @if($reg->medication_notes)
                                            <div><strong>Medication:</strong> {{ $reg->medication_notes }}</div>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted small"><i class="bi bi-check-circle text-success me-1"></i> None reported</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $reg->phone_carried ? 'warning text-dark' : 'secondary' }}">
                                    {{ $reg->phone_carried ? 'Carrying Phone' : 'No Phone' }}
                                </span>
                            </td>
                            <td>
                                @if($reg->status === 'signed_in')
                                    <span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i> Signed In</span>
                                @elseif($reg->status === 'withdrawn')
                                    <span class="badge bg-secondary">Withdrawn</span>
                                @else
                                    <span class="badge bg-danger">Registered</span>
                                @endif
                            </td>
                            <td style="min-width: 165px;">
                                @php
                                    $payPct = $reg->payment_percent;
                                    $payBadge = $payPct >= 100 ? ['bg-success', 'Paid in Full'] : ($payPct > 0 ? ['bg-warning text-dark', 'Partial'] : ['bg-secondary', 'Unpaid']);
                                @endphp
                                <div class="d-flex justify-content-between align-items-center small mb-1">
                                    <span class="fw-semibold text-white">KES {{ number_format($reg->total_paid, 0) }}</span>
                                    <span class="badge {{ $payBadge[0] }}" style="font-size: 10px;">{{ $payBadge[1] }} ({{ $payPct }}%)</span>
                                </div>
                                <div class="camp-progress" style="height: 6px;">
                                    <div class="camp-progress-bar" style="width: {{ $payPct }}%;"></div>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex align-items-center justify-content-end gap-1 flex-wrap">
                                    {{-- Payment Status & Record Modal Trigger --}}
                                    <button type="button" class="btn btn-sm btn-outline-success py-1 px-2"
                                            data-bs-toggle="modal" data-bs-target="#paymentStatusModal{{ $reg->id }}"
                                            title="Update payment status or record payment">
                                        <i class="bi bi-cash-coin me-1"></i> Payment
                                    </button>

                                    {{-- Prominent Family & Sibling View / Edit Button --}}
                                    <button type="button" class="btn btn-sm btn-outline-info py-1 px-2"
                                            data-bs-toggle="modal" data-bs-target="#teenFamilyModal{{ $reg->teen->id }}"
                                            title="View parent info, siblings network, and edit names/emails">
                                        <i class="bi bi-people-fill me-1"></i> Family &amp; Siblings
                                    </button>

                                    {{-- Full Registration Edit Link --}}
                                    <a href="{{ route('backoffice.registration.edit', $reg) }}" class="btn btn-sm btn-outline-light py-1 px-2" style="font-size: 11px;" title="Edit full registration & declarations">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    @if($reg->teen->is_suspended)
                                        <span class="badge bg-danger">Suspended</span>
                                    @endif

                                    <form action="{{ route('backoffice.admin.users.toggle-suspension', $reg->teen) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to {{ $reg->teen->is_suspended ? 'reactivate' : 'suspend' }} account for {{ $reg->teen->name }}?')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $reg->teen->is_suspended ? 'btn-outline-success' : 'btn-outline-warning' }} py-1 px-2" style="font-size: 11px;" title="{{ $reg->teen->is_suspended ? 'Reactivate Account' : 'Suspend Account' }}">
                                            <i class="bi {{ $reg->teen->is_suspended ? 'bi-person-check-fill' : 'bi-slash-circle' }}"></i>
                                        </button>
                                    </form>

                                    <form action="{{ route('backoffice.admin.users.delete', $reg->teen) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to PERMANENTLY delete camper {{ $reg->teen->name }} ({{ $reg->teen->email }})? All registrations and history will be removed.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size: 11px;" title="Delete Account Permanently">
                                            <i class="bi bi-trash3-fill"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No camper records found matching the selected search criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards Feed (Phones & Small Tablets < 992px) --}}
        <div class="d-lg-none p-3 d-flex flex-column gap-3">
            @forelse($registrations as $reg)
                <div class="mobile-data-card">
                    {{-- Header: Avatar, Name, Gender, Season & Status --}}
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-circle bg-danger text-white d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                  style="width: 38px; height: 38px; font-size: 14px;">
                                {{ strtoupper(substr($reg->teen->name, 0, 1)) }}
                            </span>
                            <div>
                                <a href="javascript:void(0)" class="fw-bold text-white text-decoration-none d-inline-flex align-items-center gap-1"
                                   data-bs-toggle="modal" data-bs-target="#teenFamilyModal{{ $reg->teen->id }}">
                                    {{ $reg->teen->name }}
                                    <i class="bi bi-people-fill text-danger small"></i>
                                </a>
                                <div class="text-muted" style="font-size: 11px;">
                                    <span class="badge bg-dark border border-secondary text-uppercase py-0 px-1">{{ $reg->teen->gender ?: 'Camper' }}</span>
                                    {{ $reg->teen->email }}
                                </div>
                            </div>
                        </div>
                        <div class="text-end">
                            @if($reg->status === 'signed_in')
                                <span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i> Signed In</span>
                            @elseif($reg->status === 'withdrawn')
                                <span class="badge bg-secondary">Withdrawn</span>
                            @else
                                <span class="badge bg-danger">Registered</span>
                            @endif
                            <div class="mt-1">
                                <span class="badge bg-dark border border-secondary text-muted" style="font-size: 9px;">
                                    {{ $reg->campSeason ? $reg->campSeason->name : 'N/A' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Parent / Emergency Contact --}}
                    <div class="p-2 rounded mb-2" style="background-color: rgba(255, 255, 255, 0.03); font-size: 12px;">
                        <div class="text-muted small">Parent / Emergency Contact:</div>
                        @if($reg->teen->parents->count() > 0)
                            @php $p = $reg->teen->parents->first(); @endphp
                            <div class="fw-semibold text-white">{{ $p->name }}</div>
                            @if($p->phone)
                                <a href="tel:{{ $p->phone }}" class="text-info text-decoration-none d-inline-flex align-items-center gap-1 mt-1">
                                    <i class="bi bi-telephone-fill"></i> {{ $p->phone }}
                                </a>
                            @endif
                        @else
                            <div class="text-muted">Emergency Phone: {{ $reg->emergency_contact_phone ?: 'None reported' }}</div>
                        @endif
                    </div>

                    {{-- Medical & Medication Notes Alert --}}
                    @if($reg->medical_conditions || $reg->medication_notes)
                        <div class="p-2 rounded mb-2 border border-danger" style="background: rgba(239, 68, 68, 0.1); font-size: 11px;">
                            <div class="fw-bold text-danger d-flex align-items-center gap-1 mb-1">
                                <i class="bi bi-exclamation-triangle-fill"></i> Medical Alert
                            </div>
                            @if($reg->medical_conditions)
                                <div class="text-light"><strong>Conditions:</strong> {{ $reg->medical_conditions }}</div>
                            @endif
                            @if($reg->medication_notes)
                                <div class="text-light"><strong>Medication:</strong> {{ $reg->medication_notes }}</div>
                            @endif
                        </div>
                    @else
                        <div class="small text-muted mb-2" style="font-size: 11px;">
                            <i class="bi bi-check-circle text-success me-1"></i> No medical / allergy notes reported
                        </div>
                    @endif

                    {{-- Phone Status & Tuition Progress --}}
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <span class="badge bg-{{ $reg->phone_carried ? 'warning text-dark' : 'secondary' }}" style="font-size: 10px;">
                                <i class="bi {{ $reg->phone_carried ? 'bi-phone' : 'bi-slash-circle' }}"></i>
                                {{ $reg->phone_carried ? 'Carrying Phone' : 'No Phone' }}
                            </span>
                            @if($reg->teen->is_suspended)
                                <span class="badge bg-danger ms-1" style="font-size: 10px;">Suspended</span>
                            @endif
                        </div>
                        <div class="text-end">
                            <div class="small text-muted" style="font-size: 11px;">
                                Paid: <strong class="text-white">KES {{ number_format($reg->total_paid, 2) }}</strong> ({{ $reg->payment_percent }}%)
                            </div>
                            <div class="camp-progress mt-1" style="height: 5px; width: 110px;">
                                <div class="camp-progress-bar" style="width: {{ $reg->payment_percent }}%;"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Actions Row --}}
                    <div class="d-flex align-items-center gap-2 flex-wrap pt-2 border-top border-secondary border-opacity-25">
                        <button type="button" class="btn btn-outline-success btn-sm flex-grow-1 d-flex align-items-center justify-content-center gap-1 py-2"
                                data-bs-toggle="modal" data-bs-target="#paymentStatusModal{{ $reg->id }}">
                            <i class="bi bi-cash-coin"></i> Payment
                        </button>

                        <button type="button" class="btn btn-outline-info btn-sm flex-grow-1 d-flex align-items-center justify-content-center gap-1 py-2"
                                data-bs-toggle="modal" data-bs-target="#teenFamilyModal{{ $reg->teen->id }}">
                            <i class="bi bi-people-fill"></i> Family
                        </button>

                        <a href="{{ route('backoffice.registration.edit', $reg) }}" class="btn btn-outline-light btn-sm py-2 px-3" title="Edit Registration">
                            <i class="bi bi-pencil-square"></i>
                        </a>

                        <form action="{{ route('backoffice.admin.users.toggle-suspension', $reg->teen) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to {{ $reg->teen->is_suspended ? 'reactivate' : 'suspend' }} account for {{ $reg->teen->name }}?')">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $reg->teen->is_suspended ? 'btn-outline-success' : 'btn-outline-warning' }} py-2 px-3" title="{{ $reg->teen->is_suspended ? 'Reactivate Account' : 'Suspend Account' }}">
                                <i class="bi {{ $reg->teen->is_suspended ? 'bi-person-check-fill' : 'bi-slash-circle' }}"></i>
                            </button>
                        </form>

                        <form action="{{ route('backoffice.admin.users.delete', $reg->teen) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to PERMANENTLY delete camper {{ $reg->teen->name }} ({{ $reg->teen->email }})? All registrations and history will be removed.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-2 px-3" title="Delete Account Permanently">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-4 text-center text-muted">
                    <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                    No camper records found matching the selected search criteria.
                </div>
            @endforelse
        </div>

        @if($registrations->hasPages())
            <div class="px-3 px-md-4 py-3 border-top border-secondary border-opacity-25 d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    Showing {{ $registrations->firstItem() }}–{{ $registrations->lastItem() }} of {{ $registrations->total() }} records
                </div>
                <div>
                    {{ $registrations->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

{{-- ===== Payment Status & Record Modals (one per registration) ===== --}}
@foreach($registrations as $reg)
    <div class="modal fade" id="paymentStatusModal{{ $reg->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 text-white shadow-lg" style="background:#18181c; border-radius:14px; border:1px solid rgba(255,255,255,0.08);">
                <div class="modal-header border-bottom border-secondary border-opacity-25 px-4 py-3" style="background:#141418;">
                    <div>
                        <h5 class="modal-title fw-bold mb-0">
                            <i class="bi bi-cash-coin text-success me-2"></i> Payment Status — {{ $reg->teen->name }}
                        </h5>
                        <div class="small text-muted">{{ $reg->campSeason ? $reg->campSeason->name : 'Camp Season' }} &bull; #REG-{{ str_pad($reg->id, 5, '0', STR_PAD_LEFT) }}</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    {{-- Summary Strip --}}
                    <div class="row g-2 mb-4">
                        <div class="col-4">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-50 text-center">
                                <div class="text-muted text-uppercase" style="font-size:10px;">Season Fee</div>
                                <div class="fw-bold text-white fs-6">KES {{ number_format($reg->campSeason?->price ?? 0, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-50 text-center">
                                <div class="text-muted text-uppercase" style="font-size:10px;">Total Paid</div>
                                <div class="fw-bold text-success fs-6">KES {{ number_format($reg->total_paid, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-50 text-center">
                                <div class="text-muted text-uppercase" style="font-size:10px;">Balance</div>
                                <div class="fw-bold {{ $reg->balance_remaining > 0 ? 'text-danger' : 'text-success' }} fs-6">
                                    KES {{ number_format($reg->balance_remaining, 2) }}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Existing Payments & Status Updater --}}
                    <h6 class="fw-bold text-uppercase small text-muted mb-2">Recorded Payments ({{ $reg->payments->count() }})</h6>
                    @if($reg->payments->count() > 0)
                        <div class="vstack gap-2 mb-4">
                            @foreach($reg->payments as $pay)
                                <form action="{{ route('backoffice.registration.payments.update', $pay) }}" method="POST" class="p-3 rounded bg-dark border border-secondary border-opacity-50">
                                    @csrf
                                    @method('PATCH')
                                    <div class="row g-2 align-items-center">
                                        <div class="col-12 col-sm-4">
                                            <div class="fw-bold text-white">KES {{ number_format($pay->amount, 2) }}</div>
                                            <div class="small text-muted">{{ $pay->payment_method }} &bull; <code>{{ $pay->reference }}</code></div>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <select name="status" class="form-select form-select-sm bg-black text-white border-secondary">
                                                @foreach(['completed' => 'Completed', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $stVal => $stLabel)
                                                    <option value="{{ $stVal }}" {{ $pay->status === $stVal ? 'selected' : '' }}>{{ $stLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <input type="text" name="reference" class="form-control form-control-sm bg-black text-white border-secondary" value="{{ $pay->reference }}" placeholder="Reference">
                                        </div>
                                        <div class="col-12 col-sm-2 text-end">
                                            <button type="submit" class="btn btn-sm btn-outline-success w-100">Update</button>
                                        </div>
                                    </div>
                                </form>
                            @endforeach
                        </div>
                    @else
                        <div class="p-3 rounded bg-dark border border-secondary border-opacity-25 text-center text-muted small mb-4">
                            No payments recorded yet for this registration.
                        </div>
                    @endif

                    {{-- Record New Payment Form --}}
                    <h6 class="fw-bold text-uppercase small text-danger mb-2">Record New Payment</h6>
                    <form action="{{ route('backoffice.registration.payments.store', $reg) }}" method="POST" class="p-3 rounded border border-danger border-opacity-25" style="background:#141418;">
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Amount (KES) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm bg-dark text-white border-secondary"
                                       value="{{ $reg->balance_remaining > 0 ? $reg->balance_remaining : '' }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Method <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select form-select-sm bg-dark text-white border-secondary" required>
                                    <option value="M-Pesa Paybill">M-Pesa Paybill</option>
                                    <option value="Cash (Admin / Desk)">Cash (Admin / Desk)</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="Scholarship / Sponsorship">Scholarship / Sponsorship</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary" required>
                                    <option value="completed" selected>Completed (Paid)</option>
                                    <option value="pending">Pending Verification</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Reference / M-Pesa Code</label>
                                <input type="text" name="reference" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="e.g. QHK78X9921 (auto if blank)">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Notes</label>
                                <input type="text" name="notes" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Optional note">
                            </div>
                            <div class="col-12 text-end mt-2">
                                <button type="submit" class="btn btn-camp-red btn-sm px-4">
                                    <i class="bi bi-check2-circle me-1"></i> Save Payment
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endforeach

{{-- ===== Teen Camper & Family Modals ===== --}}
@php
    $modalTeens = collect();
    foreach($registrations as $reg) {
        if ($reg->teen && !$modalTeens->contains('id', $reg->teen->id)) {
            $modalTeens->push($reg->teen);
            foreach($reg->teen->siblings() as $sib) {
                if (!$modalTeens->contains('id', $sib->id)) {
                    $modalTeens->push($sib);
                }
            }
        }
    }
@endphp
@foreach($modalTeens as $teen)
    @include('backoffice.partials.teen-family-modal', ['teen' => $teen, 'allTeens' => $allTeens ?? null])
@endforeach
@endsection

