@extends('layouts.backoffice')

@section('title', 'Edit Form: ' . $form->title)

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-0 text-white">Edit Live Form: {{ $form->title }}</h3>
            <p class="text-muted small mb-0">
                Modify form details, attach a downloadable document, or update fields.
                <span class="text-success fw-semibold">{{ $form->submissions_count }} existing {{ Str::plural('submission', $form->submissions_count) }} will remain submitted and intact.</span>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('backoffice.forms.show', $form) }}" class="btn btn-outline-info btn-sm">
                <i class="bi bi-eye me-1"></i> View Submissions ({{ $form->submissions_count }})
            </a>
            <a href="{{ route('backoffice.forms.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <form action="{{ route('backoffice.forms.update', $form) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <!-- Form Parameters -->
            <div class="col-lg-4">
                <div class="camp-card p-4">
                    <h5 class="fw-bold mb-3 border-bottom border-secondary border-opacity-25 pb-2">Form Settings</h5>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Form Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" value="{{ old('title', $form->title) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Instructions / Description</label>
                        <textarea class="form-control" name="description" rows="3">{{ old('description', $form->description) }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Target Audience</label>
                        <select class="form-select" name="target_role" required>
                            <option value="both" {{ old('target_role', $form->target_role) === 'both' ? 'selected' : '' }}>Both Teens and Parents</option>
                            <option value="teen" {{ old('target_role', $form->target_role) === 'teen' ? 'selected' : '' }}>Teens Only</option>
                            <option value="parent" {{ old('target_role', $form->target_role) === 'parent' ? 'selected' : '' }}>Parents Only</option>
                        </select>
                    </div>

                    <div class="mb-3 p-3 rounded border border-secondary border-opacity-50" style="background-color: var(--camp-surface-secondary);">
                        <label class="form-label fw-semibold small text-uppercase text-info mb-2">
                            <i class="bi bi-paperclip me-1"></i> Downloadable Form Document
                        </label>
                        @if($form->attachment_path)
                            <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded bg-dark border border-secondary mb-2">
                                <a href="{{ \App\Services\SupabaseStorageService::getUrl($form->attachment_path) }}" target="_blank" class="text-info small text-truncate text-decoration-none">
                                    <i class="bi bi-file-earmark-arrow-down me-1"></i> {{ $form->attachment_name ?: 'Attached Document' }}
                                </a>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="remove_attachment" value="1" id="remove_attachment">
                                <label class="form-check-label small text-danger" for="remove_attachment">
                                    Remove current attachment
                                </label>
                            </div>
                        @endif
                        <input type="file" class="form-control form-control-sm" name="attachment" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp">
                        <div class="form-text small">
                            Parents &amp; teens can download this file, fill it out, and upload it back using a File Upload field.
                        </div>
                    </div>

                    <div class="form-check p-3 border rounded bg-body-tertiary mb-3">
                        <input class="form-check-input" type="checkbox" name="requires_parent_approval" value="1" id="requires_parent_approval"
                               {{ old('requires_parent_approval', $form->requires_parent_approval) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="requires_parent_approval">
                            Require Parent Sign-Off
                        </label>
                        <div class="form-text small">
                            If checked, teen-filled forms route to the parent for approval.
                        </div>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published"
                               {{ old('is_published', $form->is_published) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="is_published">
                            Form is Live &amp; Published
                        </label>
                    </div>

                    <button type="submit" class="btn btn-camp-red w-100 py-2 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Save Form Changes
                    </button>
                </div>
            </div>

            <!-- Dynamic Fields Builder -->
            <div class="col-lg-8">
                <div class="camp-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom border-secondary border-opacity-25 pb-2">
                        <h5 class="fw-bold mb-0">Form Fields</h5>
                        <button type="button" class="btn btn-camp-outline-red btn-sm" onclick="addFormField()">
                            <i class="bi bi-plus-lg me-1"></i> Add Question Field
                        </button>
                    </div>

                    <div id="form-fields-container" class="d-flex flex-column gap-3">
                        @foreach($form->fields as $idx => $field)
                            @php
                                $optsText = is_array($field->options) ? implode(', ', $field->options) : '';
                                $showOpts = in_array($field->field_type, ['dropdown', 'multiple_choice', 'checkbox']);
                            @endphp
                            <div class="field-item p-3 border rounded" style="background-color: var(--camp-surface-secondary); border-color: var(--camp-border) !important;">
                                <input type="hidden" name="fields[{{ $idx }}][id]" value="{{ $field->id }}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-danger">Field #{{ $idx + 1 }}</span>
                                    <button type="button" class="btn btn-outline-danger btn-sm p-1" onclick="removeField(this)" title="Remove Field">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-7">
                                        <label class="form-label small fw-bold">Question / Label <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" name="fields[{{ $idx }}][label]" value="{{ $field->label }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold">Field Type</label>
                                        <select class="form-select form-select-sm" name="fields[{{ $idx }}][field_type]" onchange="toggleOptionsInput(this)">
                                            <option value="text" {{ $field->field_type === 'text' ? 'selected' : '' }}>Text Input</option>
                                            <option value="dropdown" {{ $field->field_type === 'dropdown' ? 'selected' : '' }}>Dropdown Select</option>
                                            <option value="multiple_choice" {{ $field->field_type === 'multiple_choice' ? 'selected' : '' }}>Multiple Choice (Radio)</option>
                                            <option value="checkbox" {{ $field->field_type === 'checkbox' ? 'selected' : '' }}>Checkboxes (Multi)</option>
                                            <option value="file_upload" {{ $field->field_type === 'file_upload' ? 'selected' : '' }}>File Upload</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="fields[{{ $idx }}][is_required]" value="1" id="req_{{ $idx }}" {{ $field->is_required ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="req_{{ $idx }}">Required</label>
                                        </div>
                                    </div>
                                    <div class="col-12 options-row" style="display: {{ $showOpts ? 'block' : 'none' }};">
                                        <label class="form-label small text-muted">Options (comma-separated):</label>
                                        <input type="text" class="form-control form-control-sm" name="fields[{{ $idx }}][options]" value="{{ $optsText }}" placeholder="e.g. Option 1, Option 2">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
    let fieldCount = {{ $form->fields->count() }};

    function addFormField() {
        const container = document.getElementById('form-fields-container');
        const idx = fieldCount++;

        const div = document.createElement('div');
        div.className = 'field-item p-3 border rounded';
        div.style.backgroundColor = 'var(--camp-surface-secondary)';
        div.style.borderColor = 'var(--camp-border)';
        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-danger">New Field</span>
                <button type="button" class="btn btn-outline-danger btn-sm p-1" onclick="removeField(this)" title="Remove Field">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
            <div class="row g-2">
                <div class="col-md-7">
                    <label class="form-label small fw-bold">Question / Label <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" name="fields[${idx}][label]" placeholder="e.g. Upload Signed Consent Form" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Field Type</label>
                    <select class="form-select form-select-sm" name="fields[${idx}][field_type]" onchange="toggleOptionsInput(this)">
                        <option value="text">Text Input</option>
                        <option value="dropdown">Dropdown Select</option>
                        <option value="multiple_choice">Multiple Choice (Radio)</option>
                        <option value="checkbox">Checkboxes (Multi)</option>
                        <option value="file_upload">File Upload</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="fields[${idx}][is_required]" value="1" id="req_${idx}">
                        <label class="form-check-label small" for="req_${idx}">Required</label>
                    </div>
                </div>
                <div class="col-12 options-row" style="display: none;">
                    <label class="form-label small text-muted">Options (comma-separated):</label>
                    <input type="text" class="form-control form-control-sm" name="fields[${idx}][options]" placeholder="e.g. Small, Medium, Large">
                </div>
            </div>
        `;
        container.appendChild(div);
    }

    function removeField(btn) {
        const item = btn.closest('.field-item');
        if (document.querySelectorAll('.field-item').length > 1) {
            item.remove();
        } else {
            alert('A form must have at least one field.');
        }
    }

    function toggleOptionsInput(select) {
        const row = select.closest('.field-item').querySelector('.options-row');
        if (select.value === 'dropdown' || select.value === 'multiple_choice' || select.value === 'checkbox') {
            row.style.display = 'block';
        } else {
            row.style.display = 'none';
        }
    }
</script>
@endpush
@endsection
