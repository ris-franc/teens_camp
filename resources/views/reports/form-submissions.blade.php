<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Form Answers Report — {{ $form->title }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f4f6f9;
            color: #1a1a1a;
            padding: 20px 0;
            font-size: 13px;
        }
        .report-sheet {
            max-width: 1120px;
            margin: 0 auto;
            background: #ffffff;
            padding: 35px 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,.08);
            border-radius: 8px;
        }
        .report-title {
            font-family: 'Cinzel', Georgia, serif;
            letter-spacing: .5px;
            color: #111827;
        }
        .table-report th {
            background-color: #1f2937 !important;
            color: #ffffff !important;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .5px;
            padding: 8px 10px;
        }
        .table-report td {
            padding: 8px 10px;
            vertical-align: top;
            border-color: #e5e7eb;
            font-size: 12px;
        }
        .report-toolbar {
            max-width: 1120px;
            margin: 0 auto 15px;
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                font-size: 11px !important;
            }
            .report-sheet {
                box-shadow: none !important;
                padding: 0 !important;
                max-width: 100% !important;
                border-radius: 0 !important;
            }
            .report-toolbar {
                display: none !important;
            }
            @page {
                size: A4 landscape;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>

    <div class="report-toolbar d-flex flex-wrap justify-content-between align-items-center gap-2 px-2">
        <a href="{{ route('backoffice.forms.show', $form) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Return to Form Submissions
        </a>
        <div class="d-flex gap-2">
            <a href="{{ route('backoffice.forms.export.excel', $form) }}" class="btn btn-success btn-sm px-3 fw-bold shadow-sm">
                <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Download Excel (.xlsx)
            </a>
            <button onclick="window.print()" class="btn btn-danger btn-sm px-4 fw-bold shadow-sm">
                <i class="bi bi-printer-fill me-1"></i> Print / Save as PDF
            </button>
        </div>
    </div>

    <div class="report-sheet">
        <!-- Letterhead -->
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset('images/church-logo.jpg') }}" alt="Church Logo" style="height: 64px; width: auto; object-fit: contain;" class="border p-1 rounded">
                <div>
                    <h3 class="report-title fw-bold mb-0">CHURCH TEEN CAMP MANAGEMENT</h3>
                    <div class="text-danger fw-bold text-uppercase small" style="letter-spacing: 1px;">Official Form Responses Report — {{ $form->title }}</div>
                    <div class="text-muted small">
                        {{ $season ? $season->name : 'Active Season' }}
                        &bull; Audience: {{ ucfirst($form->target_role) }}
                        @if($form->description)
                            &bull; {{ Str::limit($form->description, 90) }}
                        @endif
                    </div>
                </div>
            </div>
            <div class="text-end small text-muted">
                <div><strong>Generated:</strong> {{ $generatedAt }}</div>
                <div><strong>Prepared By:</strong> {{ $generatedBy }}</div>
                <div><strong>Status:</strong> <span class="badge bg-success text-white">OFFICIAL RECORD</span></div>
            </div>
        </div>

        <!-- Summary KPIs -->
        <div class="row g-2 mb-4 text-center">
            <div class="col">
                <div class="p-2 border rounded bg-light">
                    <div class="text-muted small text-uppercase fw-bold">Total Responses</div>
                    <div class="fs-4 fw-bold text-dark">{{ $stats['total'] }}</div>
                </div>
            </div>
            <div class="col">
                <div class="p-2 border rounded bg-light">
                    <div class="text-muted small text-uppercase fw-bold">Submitted</div>
                    <div class="fs-4 fw-bold text-success">{{ $stats['submitted'] }}</div>
                </div>
            </div>
            <div class="col">
                <div class="p-2 border rounded bg-light">
                    <div class="text-muted small text-uppercase fw-bold">Awaiting Parent</div>
                    <div class="fs-4 fw-bold text-warning">{{ $stats['pending'] }}</div>
                </div>
            </div>
            <div class="col">
                <div class="p-2 border rounded bg-light">
                    <div class="text-muted small text-uppercase fw-bold">Returned</div>
                    <div class="fs-4 fw-bold text-danger">{{ $stats['returned'] }}</div>
                </div>
            </div>
        </div>

        <!-- Submissions Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-report mb-0">
                <thead>
                    <tr>
                        <th style="width: 36px;">#</th>
                        <th>Participant</th>
                        <th>Camper</th>
                        <th>Status</th>
                        @foreach($form->fields as $field)
                            <th>{{ $field->label }}</th>
                        @endforeach
                        <th>Submitted</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($form->submissions as $idx => $sub)
                        @php $vals = $sub->values->keyBy('form_field_id'); @endphp
                        <tr>
                            <td class="text-muted fw-bold">{{ $idx + 1 }}</td>
                            <td>
                                <div class="fw-bold">{{ $sub->user?->name ?? 'N/A' }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ $sub->user?->email }} ({{ ucfirst($sub->user?->role ?? '') }})</div>
                            </td>
                            <td>
                                {{ $sub->teen?->name ?? ($sub->user?->isTeen() ? $sub->user->name : '—') }}
                            </td>
                            <td>
                                @if($sub->status === 'submitted')
                                    <span class="badge bg-success">Submitted</span>
                                @elseif($sub->status === 'pending_parent_review')
                                    <span class="badge bg-warning text-dark">Pending Parent</span>
                                @else
                                    <span class="badge bg-danger">Returned</span>
                                @endif
                            </td>
                            @foreach($form->fields as $field)
                                @php $v = $vals->get($field->id); @endphp
                                <td>
                                    @if($v)
                                        @if($v->file_path)
                                            <a href="{{ \App\Services\SupabaseStorageService::getUrl($v->file_path) }}" target="_blank" class="text-danger text-decoration-none fw-semibold">
                                                <i class="bi bi-paperclip me-1"></i>{{ $v->value ?: 'Uploaded File' }}
                                            </a>
                                        @else
                                            @php
                                                $raw = $v->value;
                                                $display = (is_string($raw) && str_starts_with(trim($raw), '[') && is_array($dec = json_decode($raw, true)))
                                                    ? implode(', ', $dec)
                                                    : $raw;
                                            @endphp
                                            {{ $display ?: '—' }}
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-muted text-nowrap" style="font-size: 11px;">
                                {{ $sub->submitted_at ? $sub->submitted_at->format('M d, Y h:i A') : $sub->updated_at->format('M d, Y h:i A') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 5 + $form->fields->count() }}" class="text-center text-muted py-4">
                                No submissions recorded for this form yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-between small text-muted">
            <span>Church Teen Camp Management System &bull; Confidential Pastoral &amp; Administrative Record</span>
            <span>{{ $form->title }}</span>
        </div>
    </div>

</body>
</html>
