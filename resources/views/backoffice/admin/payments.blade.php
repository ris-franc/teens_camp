@extends('layouts.backoffice')

@section('title', 'Camp Payments Management')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1 text-white">Camp Payments &amp; Fee Ledger</h3>
            <p class="text-muted small mb-0">Edit, verify, and update teen camp payments, amounts, references, and statuses.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-camp-red btn-sm py-2 px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
                <i class="bi bi-plus-circle-fill me-1"></i> Record Teen Payment
            </button>
            <a href="{{ route('backoffice.reports.payments.pdf', ['season_id' => $selectedSeasonId !== 'all' ? $selectedSeasonId : null]) }}" target="_blank" class="btn btn-outline-danger btn-sm py-2 px-3">
                <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
            </a>
        </div>
    </div>

    {{-- Summary KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="camp-metric-card accent-green">
                <div class="text-muted small text-uppercase fw-bold">Completed Collected</div>
                <div class="fs-4 fw-bold text-success mt-1">KES {{ number_format($stats['totalCompleted'], 2) }}</div>
                <div class="small text-muted">{{ $stats['completedCount'] }} completed entries</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="camp-metric-card accent-red">
                <div class="text-muted small text-uppercase fw-bold">Pending Verification</div>
                <div class="fs-4 fw-bold text-warning mt-1">KES {{ number_format($stats['totalPending'], 2) }}</div>
                <div class="small text-muted">{{ $stats['pendingCount'] }} pending entries</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="camp-metric-card accent-dark">
                <div class="text-muted small text-uppercase fw-bold">Total Transactions</div>
                <div class="fs-4 fw-bold text-white mt-1">{{ $payments->total() }}</div>
                <div class="small text-muted">Matching current filters</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="camp-metric-card accent-crimson">
                <div class="text-muted small text-uppercase fw-bold">Active Season</div>
                <div class="fs-6 fw-bold text-white mt-2 text-truncate">{{ $season ? $season->name : 'All Seasons' }}</div>
                <div class="small text-muted">Fee: KES {{ number_format($season?->price ?? 0, 2) }}</div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="camp-card p-3 mb-4">
        <form action="{{ route('backoffice.admin.payments') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold text-muted text-uppercase">Search Teen / Parent / Code</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent text-danger border-secondary"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control border-secondary" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, email, M-Pesa code, receipt #...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Camp Season</label>
                <select class="form-select border-secondary" name="season_id">
                    <option value="all" {{ $selectedSeasonId === 'all' ? 'selected' : '' }}>All Seasons</option>
                    @foreach($allSeasons as $s)
                        <option value="{{ $s->id }}" {{ (string)$selectedSeasonId === (string)$s->id ? 'selected' : '' }}>
                            {{ $s->name }} ({{ $s->year }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Payment Status</label>
                <select class="form-select border-secondary" name="status">
                    <option value="">All Statuses</option>
                    <option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="failed" {{ ($filters['status'] ?? '') === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="refunded" {{ ($filters['status'] ?? '') === 'refunded' ? 'selected' : '' }}>Refunded</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-camp-red btn-sm flex-fill py-2">Filter</button>
                <a href="{{ route('backoffice.admin.payments') }}" class="btn btn-outline-secondary btn-sm py-2 px-3">Reset</a>
            </div>
        </form>
    </div>

    {{-- Payments Table --}}
    <div class="camp-card p-0 overflow-hidden">
        <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom border-secondary border-opacity-25">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-danger rounded-pill">{{ $payments->total() }}</span>
                <span class="small text-muted">payments found</span>
            </div>
        </div>

        <div class="d-none d-lg-block table-responsive">
            <table class="table table-camp align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Receipt / Date</th>
                        <th>Teen Camper</th>
                        <th>Parent / Payer</th>
                        <th>Method &amp; Reference</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $pay)
                        @php
                            $teen = $pay->registration?->teen;
                            $payer = $pay->parent ?? $teen?->parents->first();
                            $badgeClass = match($pay->status) {
                                'completed' => 'bg-success',
                                'pending' => 'bg-warning text-dark',
                                'refunded' => 'bg-info text-dark',
                                default => 'bg-danger',
                            };
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold font-monospace text-white small">{{ $pay->receipt_number }}</div>
                                <div class="small text-muted">{{ $pay->created_at->format('M d, Y • h:i A') }}</div>
                            </td>
                            <td>
                                <div class="fw-bold text-white">{{ $teen?->name ?? 'N/A' }}</div>
                                <div class="small text-muted">{{ $pay->campSeason?->name ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <div class="text-white small">{{ $payer?->name ?? 'Direct / Staff' }}</div>
                                <div class="small text-muted">{{ $payer?->phone ?? '' }}</div>
                            </td>
                            <td>
                                <div class="small text-white">{{ $pay->payment_method }}</div>
                                @if($pay->reference)
                                    <span class="badge bg-dark border border-secondary font-monospace">{{ $pay->reference }}</span>
                                @else
                                    <span class="small text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-bold text-success">KES {{ number_format($pay->amount, 2) }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $badgeClass }} text-uppercase">{{ $pay->status }}</span>
                            </td>
                            <td class="text-end pe-4 text-nowrap">
                                <button type="button" class="btn btn-outline-info btn-sm me-1" data-bs-toggle="modal" data-bs-target="#editPaymentModal{{ $pay->id }}">
                                    <i class="bi bi-pencil-square me-1"></i> Edit
                                </button>
                                @if($pay->receipt_number && $pay->status === 'completed')
                                    <a href="{{ route('receipts.show', $pay->receipt_number) }}" target="_blank" class="btn btn-outline-danger btn-sm" title="View Receipt">
                                        <i class="bi bi-receipt"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">No payment records match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="d-lg-none p-3 d-flex flex-column gap-3">
            @forelse($payments as $pay)
                @php
                    $teen = $pay->registration?->teen;
                    $payer = $pay->parent ?? $teen?->parents->first();
                    $badgeClass = match($pay->status) {
                        'completed' => 'bg-success',
                        'pending' => 'bg-warning text-dark',
                        'refunded' => 'bg-info text-dark',
                        default => 'bg-danger',
                    };
                @endphp
                <div class="mobile-data-card">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-bold text-white">{{ $teen?->name ?? 'Camper' }}</div>
                            <div class="small text-muted font-monospace">{{ $pay->receipt_number }}@if($pay->reference) &bull; {{ $pay->reference }}@endif</div>
                        </div>
                        <span class="badge {{ $badgeClass }} text-uppercase">{{ $pay->status }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fs-5 fw-bold text-success">KES {{ number_format($pay->amount, 2) }}</span>
                        <span class="small text-muted">{{ $pay->payment_method }}</span>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-info btn-sm flex-fill" data-bs-toggle="modal" data-bs-target="#editPaymentModal{{ $pay->id }}">
                            <i class="bi bi-pencil-square me-1"></i> Edit Payment
                        </button>
                        @if($pay->receipt_number && $pay->status === 'completed')
                            <a href="{{ route('receipts.show', $pay->receipt_number) }}" target="_blank" class="btn btn-outline-danger btn-sm px-3">
                                <i class="bi bi-receipt"></i>
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4">No payment records found.</div>
            @endforelse
        </div>

        @if($payments->hasPages())
            <div class="px-4 py-3 border-top border-secondary border-opacity-25 d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    Showing {{ $payments->firstItem() }}–{{ $payments->lastItem() }} of {{ $payments->total() }} payments
                </div>
                <div>
                    {{ $payments->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

{{-- Edit Payment Modals --}}
@foreach($payments as $pay)
    <div class="modal fade" id="editPaymentModal{{ $pay->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 text-white shadow-lg" style="background:#18181c; border-radius:14px; border:1px solid rgba(255,255,255,0.08);">
                <form action="{{ route('backoffice.registration.payments.update', $pay) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header border-bottom border-secondary border-opacity-25" style="background:#141418;">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Edit Payment #{{ $pay->id }}</h5>
                            <div class="small text-muted">{{ $pay->registration?->teen?->name ?? 'Camper' }} &bull; {{ $pay->receipt_number }}</div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select bg-dark text-white border-secondary" required>
                                    @foreach(['completed' => 'Completed (Paid)', 'pending' => 'Pending Verification', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $stVal => $stLabel)
                                        <option value="{{ $stVal }}" {{ $pay->status === $stVal ? 'selected' : '' }}>{{ $stLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Amount (KES) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount" class="form-control bg-dark text-white border-secondary" value="{{ $pay->amount }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Payment Method</label>
                                <input type="text" name="payment_method" class="form-control bg-dark text-white border-secondary" value="{{ $pay->payment_method }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Reference / M-Pesa Code</label>
                                <input type="text" name="reference" class="form-control bg-dark text-white border-secondary" value="{{ $pay->reference }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Admin Notes</label>
                                <textarea name="notes" class="form-control bg-dark text-white border-secondary" rows="2">{{ $pay->notes }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-secondary border-opacity-25" style="background:#141418;">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-camp-red btn-sm px-4">
                            <i class="bi bi-check2-circle me-1"></i> Save Payment Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

{{-- Record New Teen Payment Modal --}}
<div class="modal fade" id="recordPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 text-white shadow-lg" style="background:#18181c; border-radius:14px; border:1px solid rgba(255,255,255,0.08);">
            <form id="recordPaymentForm" action="#" method="POST">
                @csrf
                <div class="modal-header border-bottom border-secondary border-opacity-25" style="background:#141418;">
                    <h5 class="modal-title fw-bold mb-0"><i class="bi bi-cash-coin text-success me-2"></i> Record Teen Payment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Select Registered Teen <span class="text-danger">*</span></label>
                            <select id="recordPaymentRegSelect" class="form-select bg-dark text-white border-secondary" required onchange="updateRecordPaymentAction(this)">
                                <option value="">-- Choose Teen Camper --</option>
                                @foreach($registrationsForSelect as $r)
                                    <option value="{{ route('backoffice.registration.payments.store', $r) }}" data-balance="{{ $r->balance_remaining }}">
                                        {{ $r->teen?->name ?? 'Camper' }} ({{ $r->campSeason?->name }}) — Bal: KES {{ number_format($r->balance_remaining, 2) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Amount (KES) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" id="recordPaymentAmount" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select bg-dark text-white border-secondary" required>
                                <option value="completed" selected>Completed (Paid)</option>
                                <option value="pending">Pending Verification</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Method <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select bg-dark text-white border-secondary" required>
                                <option value="M-Pesa Paybill">M-Pesa Paybill</option>
                                <option value="Cash (Admin / Desk)">Cash (Admin / Desk)</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Scholarship / Sponsorship">Scholarship / Sponsorship</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Reference / Code</label>
                            <input type="text" name="reference" class="form-control bg-dark text-white border-secondary" placeholder="Optional reference code">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Notes</label>
                            <input type="text" name="notes" class="form-control bg-dark text-white border-secondary" placeholder="Optional payment note">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary border-opacity-25" style="background:#141418;">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-camp-red btn-sm px-4">
                        <i class="bi bi-check2-circle me-1"></i> Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function updateRecordPaymentAction(selectEl) {
    const form = document.getElementById('recordPaymentForm');
    const amountInput = document.getElementById('recordPaymentAmount');
    const selected = selectEl.options[selectEl.selectedIndex];
    form.action = selectEl.value || '#';
    if (selected && selected.dataset.balance && parseFloat(selected.dataset.balance) > 0 && !amountInput.value) {
        amountInput.value = selected.dataset.balance;
    }
}
</script>
@endpush
@endsection
