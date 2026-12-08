<?php

namespace App\Http\Controllers;

use App\Models\CampSeason;
use App\Models\Form;
use App\Models\FormField;
use App\Models\FormSubmission;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FormBuilderController extends Controller
{
    public function index()
    {
        $season = CampSeason::find(session('admin_selected_season_id')) ?? CampSeason::getActive();
        $forms = collect();

        if ($season) {
            $forms = Form::where('camp_season_id', $season->id)
                ->withCount(['fields', 'submissions'])
                ->get();
        }

        return view('backoffice.forms.index', [
            'season' => $season,
            'forms' => $forms,
        ]);
    }

    public function create()
    {
        $season = CampSeason::find(session('admin_selected_season_id')) ?? CampSeason::getActive();
        return view('backoffice.forms.create', ['season' => $season]);
    }

    public function store(Request $request)
    {
        $staff = Auth::guard('staff')->user();
        $season = CampSeason::find(session('admin_selected_season_id')) ?? CampSeason::getActive();

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'target_role' => ['required', 'in:teen,parent,both'],
            'requires_parent_approval' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:10240'],
            'fields' => ['required', 'array', 'min:1'],
            'fields.*.label' => ['required', 'string', 'max:255'],
            'fields.*.field_type' => ['required', 'in:text,dropdown,multiple_choice,checkbox,file_upload'],
            'fields.*.options' => ['nullable', 'string'],
            'fields.*.is_required' => ['nullable', 'boolean'],
            'fields.*.help_text' => ['nullable', 'string', 'max:255'],
        ]);

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $ext = $file->getClientOriginalExtension() ?: 'pdf';
            $filename = 'form_doc_' . time() . '_' . uniqid() . '.' . $ext;
            $attachmentPath = \App\Services\SupabaseStorageService::upload($file, 'form_attachments/' . $filename);
            $attachmentName = $file->getClientOriginalName();
        }

        $form = Form::create([
            'camp_season_id' => $season->id,
            'title' => $request->title,
            'description' => $request->description,
            'target_role' => $request->target_role,
            'requires_parent_approval' => $request->boolean('requires_parent_approval'),
            'is_published' => true,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'created_by' => $staff->id,
        ]);

        foreach ($request->fields as $idx => $fData) {
            $options = null;
            if (!empty($fData['options']) && in_array($fData['field_type'], ['dropdown', 'multiple_choice', 'checkbox'])) {
                $options = array_map('trim', explode(',', $fData['options']));
            }

            FormField::create([
                'form_id' => $form->id,
                'label' => $fData['label'],
                'field_type' => $fData['field_type'],
                'options' => $options,
                'is_required' => !empty($fData['is_required']),
                'help_text' => $fData['help_text'] ?? null,
                'order_index' => $idx,
            ]);
        }

        return redirect()->route('backoffice.forms.index')->with('success', "Form '{$form->title}' created and assigned to " . ucfirst($form->target_role) . " successfully!");
    }

    public function edit(Form $form)
    {
        $form->load('fields')->loadCount('submissions');
        return view('backoffice.forms.edit', ['form' => $form]);
    }

    public function update(Request $request, Form $form)
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'target_role' => ['required', 'in:teen,parent,both'],
            'requires_parent_approval' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:10240'],
            'remove_attachment' => ['nullable', 'boolean'],
            'fields' => ['required', 'array', 'min:1'],
            'fields.*.id' => ['nullable', 'integer'],
            'fields.*.label' => ['required', 'string', 'max:255'],
            'fields.*.field_type' => ['required', 'in:text,dropdown,multiple_choice,checkbox,file_upload'],
            'fields.*.options' => ['nullable', 'string'],
            'fields.*.is_required' => ['nullable', 'boolean'],
            'fields.*.help_text' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $form) {
            $formData = [
                'title' => $request->title,
                'description' => $request->description,
                'target_role' => $request->target_role,
                'requires_parent_approval' => $request->boolean('requires_parent_approval'),
                'is_published' => $request->has('is_published') ? $request->boolean('is_published') : $form->is_published,
            ];

            if ($request->boolean('remove_attachment') && $form->attachment_path) {
                \App\Services\SupabaseStorageService::delete($form->attachment_path);
                $formData['attachment_path'] = null;
                $formData['attachment_name'] = null;
            }

            if ($request->hasFile('attachment')) {
                if ($form->attachment_path) {
                    \App\Services\SupabaseStorageService::delete($form->attachment_path);
                }
                $file = $request->file('attachment');
                $ext = $file->getClientOriginalExtension() ?: 'pdf';
                $filename = 'form_doc_' . $form->id . '_' . time() . '.' . $ext;
                $formData['attachment_path'] = \App\Services\SupabaseStorageService::upload($file, 'form_attachments/' . $filename);
                $formData['attachment_name'] = $file->getClientOriginalName();
            }

            $form->update($formData);

            // Preserve existing field IDs so submitted FormSubmissionValue rows stay intact
            $keptFieldIds = [];
            foreach ($request->fields as $idx => $fData) {
                $options = null;
                if (!empty($fData['options']) && in_array($fData['field_type'], ['dropdown', 'multiple_choice', 'checkbox'])) {
                    $options = array_values(array_filter(array_map('trim', explode(',', $fData['options'])), fn($v) => $v !== ''));
                }

                $fieldPayload = [
                    'label' => $fData['label'],
                    'field_type' => $fData['field_type'],
                    'options' => $options,
                    'is_required' => !empty($fData['is_required']),
                    'help_text' => $fData['help_text'] ?? null,
                    'order_index' => $idx,
                ];

                $existingField = !empty($fData['id'])
                    ? FormField::where('form_id', $form->id)->where('id', $fData['id'])->first()
                    : null;

                if ($existingField) {
                    $existingField->update($fieldPayload);
                    $keptFieldIds[] = $existingField->id;
                } else {
                    $created = FormField::create(array_merge($fieldPayload, ['form_id' => $form->id]));
                    $keptFieldIds[] = $created->id;
                }
            }

            // Delete only fields explicitly removed from the form editor
            FormField::where('form_id', $form->id)
                ->whereNotIn('id', $keptFieldIds)
                ->delete();
        });

        return redirect()->route('backoffice.forms.index')
            ->with('success', "✓ Form '{$form->title}' updated! All existing submissions remain submitted and intact.");
    }

    public function show(Form $form)
    {
        $form->load(['fields', 'submissions.user', 'submissions.teen', 'submissions.values.field', 'submissions.returnedByStaff']);
        return view('backoffice.forms.show', ['form' => $form]);
    }

    /**
     * Export / Print form answers as a professional PDF report view.
     */
    public function exportPdf(Form $form)
    {
        $form->load([
            'campSeason',
            'fields',
            'submissions.user',
            'submissions.teen',
            'submissions.values.field',
            'submissions.reviewedByParent',
        ]);

        $stats = [
            'total' => $form->submissions->count(),
            'submitted' => $form->submissions->where('status', 'submitted')->count(),
            'pending' => $form->submissions->where('status', 'pending_parent_review')->count(),
            'returned' => $form->submissions->where('status', 'returned')->count(),
        ];

        return view('reports.form-submissions', [
            'form' => $form,
            'season' => $form->campSeason,
            'stats' => $stats,
            'generatedBy' => Auth::guard('staff')->user()->name ?? 'System Administrator',
            'generatedAt' => now()->format('M d, Y • h:i A'),
        ]);
    }

    /**
     * Export form answers as an Excel-compatible UTF-8 CSV sheet.
     */
    public function exportExcel(Form $form)
    {
        $form->load(['fields', 'submissions.user', 'submissions.teen', 'submissions.values']);

        $slug = \Illuminate\Support\Str::slug($form->title) ?: 'form-answers';
        $filename = "{$slug}-answers-" . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($form) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            $headerRow = ['#', 'Participant Name', 'Participant Email', 'Role', 'Camper Name', 'Status'];
            foreach ($form->fields as $field) {
                $headerRow[] = $field->label;
            }
            $headerRow[] = 'Submitted At';
            $headerRow[] = 'Parent Feedback';
            $headerRow[] = 'Admin Feedback';
            fputcsv($out, $headerRow);

            foreach ($form->submissions as $idx => $sub) {
                $vals = $sub->values->keyBy('form_field_id');
                $row = [
                    $idx + 1,
                    $sub->user?->name ?? 'N/A',
                    $sub->user?->email ?? '',
                    ucfirst($sub->user?->role ?? ''),
                    $sub->teen?->name ?? ($sub->user?->isTeen() ? $sub->user->name : 'N/A'),
                    ucfirst(str_replace('_', ' ', $sub->status)),
                ];

                foreach ($form->fields as $field) {
                    $v = $vals->get($field->id);
                    if (!$v) {
                        $row[] = '';
                    } elseif ($v->file_path) {
                        $url = \App\Services\SupabaseStorageService::getUrl($v->file_path);
                        $row[] = ($v->value ?: 'Uploaded File') . " ({$url})";
                    } else {
                        $raw = $v->value;
                        if (is_string($raw) && str_starts_with(trim($raw), '[')) {
                            $decoded = json_decode($raw, true);
                            $row[] = is_array($decoded) ? implode(', ', $decoded) : $raw;
                        } else {
                            $row[] = $raw;
                        }
                    }
                }

                $row[] = $sub->submitted_at ? $sub->submitted_at->format('Y-m-d H:i') : $sub->updated_at->format('Y-m-d H:i');
                $row[] = $sub->parent_feedback ?? '';
                $row[] = $sub->admin_feedback ?? '';
                fputcsv($out, $row);
            }

            fclose($out);
        }, 200, $headers);
    }

    /**
     * Admin/Staff returns form submission for correction.
     */
    public function returnSubmission(Request $request, FormSubmission $submission)
    {
        $request->validate([
            'return_to' => ['required', 'in:teen,parent,both'],
            'admin_feedback' => ['required', 'string', 'min:3'],
        ]);

        $staff = Auth::guard('staff')->user();

        $submission->status = 'returned';
        $submission->admin_feedback = $request->admin_feedback;
        $submission->returned_to_role = $request->return_to;
        $submission->returned_by_staff_id = $staff?->id;
        $submission->returned_at = now();
        $submission->save();

        $formTitle = $submission->form->title;
        $camperName = $submission->teen?->name ?? 'Camper';

        // 1. Notify Teen if return_to is 'teen' or 'both'
        if (in_array($request->return_to, ['teen', 'both']) && $submission->teen_id) {
            Notification::notifyUser(
                $submission->teen_id,
                "Form Returned by Camp Admin",
                "Camp Administration returned '{$formTitle}' with instructions: \"{$request->admin_feedback}\"",
                'form',
                route('teen.dashboard'),
                'bi-arrow-repeat text-warning'
            );
        }

        // 2. Notify Parent if return_to is 'parent' or 'both'
        if (in_array($request->return_to, ['parent', 'both'])) {
            $parentIds = collect();

            if ($submission->user && $submission->user->isParent()) {
                $parentIds->push($submission->user->id);
            }

            if ($submission->teen) {
                $parentsOfTeen = $submission->teen->parents()->pluck('users.id');
                $parentIds = $parentIds->merge($parentsOfTeen);
            }

            $parentIds = $parentIds->unique()->filter();

            if ($parentIds->isEmpty() && $submission->user_id) {
                $parentIds->push($submission->user_id);
            }

            foreach ($parentIds as $parentId) {
                Notification::notifyUser(
                    $parentId,
                    "Form Returned by Camp Admin",
                    "Camp Administration returned '{$formTitle}'" . ($submission->teen ? " for {$camperName}" : "") . " with instructions: \"{$request->admin_feedback}\"",
                    'form',
                    route('parent.dashboard'),
                    'bi-arrow-repeat text-warning'
                );
            }
        }

        return back()->with('success', "Form '{$formTitle}' returned to " . ucfirst($request->return_to) . " for revisions.");
    }
}
