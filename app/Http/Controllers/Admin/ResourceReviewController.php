<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResourceCategory;
use App\Models\SystemSetting;
use App\Models\TechnicalResource;
use App\Models\User;
use App\Services\Document\PrivateFileService;
use App\Services\Security\AuditLogService;
use App\Services\Security\HtmlSanitizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResourceReviewController extends Controller
{
    public const CHECKS = ['Technical accuracy and units', 'Sources verified', 'Safety precautions and scope', 'Access and revision checked'];

    private function checks(): array
    {
        return SystemSetting::getValue('review_checklist', self::CHECKS);
    }

    public function policy(Request $request, AuditLogService $audit)
    {
        $actor = $request->user();
        abort_unless($actor->can('settings.manage') && $actor->can('resources.approve_safety'), 403);
        $request->validate(['checklist' => 'required|string|max:4000', 'lead' => 'required|integer|min:0|max:365',
            'intervals' => 'array', 'intervals.*' => 'nullable|integer|min:1|max:3650']);
        $rows = array_values(array_filter(array_map('trim', preg_split('/\R/', $request->input('checklist')))));
        $data = validator(['checks' => $rows], ['checks' => 'required|array|min:1|max:30', 'checks.*' => 'required|string|max:160|distinct'])->validate();
        $intervals = array_intersect_key(array_filter($request->input('intervals', [])), array_flip(ResourceCategory::pluck('id')->all()));
        DB::transaction(function () use ($actor, $data, $intervals, $request, $audit) {
            $setting = SystemSetting::setValue('review_checklist', $data['checks'], 'technical', 'json', false, $actor->id);
            SystemSetting::setValue('review_lead_days', $request->integer('lead'), 'technical', 'integer', false, $actor->id);
            SystemSetting::setValue('review_intervals', $intervals, 'technical', 'json', false, $actor->id);
            $audit->log('resource.review_configuration', $setting, null, ['checks' => $data['checks'], 'intervals' => $intervals, 'lead' => $request->integer('lead')]);
        });

        return back()->with('success', 'Review settings updated for future decisions.');
    }

    public function updateCategory(Request $request, ResourceCategory $category, AuditLogService $audit)
    {
        abort_unless($request->user()->canAny(['resources.manage', 'resources.manage_categories']), 403);
        $data = $request->validate(['name' => 'required|string|max:120', 'sort_order' => 'required|integer|between:0,65535', 'description' => 'nullable|string|max:1000']);
        $category->update($data);
        $audit->log('resource.category_updated', $category);

        return back()->with('success', 'Category updated. Existing links are preserved.');
    }

    public function category(Request $request, AuditLogService $audit)
    {
        abort_unless($request->user()->canAny(['resources.manage', 'resources.manage_categories']), 403);
        $request->merge(['slug' => Str::slug($request->string('name'))]);
        $data = $request->validate(['name' => 'required|string|max:100', 'slug' => 'required|max:100|unique:resource_categories,slug']);
        $category = ResourceCategory::create($data);
        $audit->log('resource.category_created', $category);

        return back()->with('success', 'Category added.');
    }

    public function show(Request $request, TechnicalResource $resource)
    {
        abort_unless($request->user()->canAny(['resources.manage', 'resources.approve_safety']), 403);

        return view('admin.operations.review', [
            'item' => $resource, 'checks' => $this->checks(),
            'categories' => ResourceCategory::orderBy('name')->get(),
            'reviewers' => User::permission('resources.approve_safety')->where('is_active', true)->get(['id', 'name']),
            'history' => DB::table('resource_reviews')->where('resource_id', $resource->id)->latest('id')->paginate(10),
        ]);
    }

    public function decide(Request $request, TechnicalResource $resource, AuditLogService $audit)
    {
        $op = $request->routeIs('admin.resources.approve') ? 'approve' : $request->route('decision');
        $actor = $request->user();
        $review = in_array($op, ['approve', 'reject', 'correct'], true);
        abort_unless($actor->can($review ? 'resources.approve_safety' : 'resources.manage'), 403);
        $request->validate([
            'version' => 'required|integer|min:1', 'comment' => 'nullable|string|max:2000',
            'next_review' => 'nullable|date_format:Y-m-d|after:today',
            'release' => 'nullable|date_format:Y-m-d\TH:i',
        ]);
        DB::transaction(function () use ($request, $actor, $op, $review, $resource, $audit) {
            $item = TechnicalResource::lockForUpdate()->findOrFail($resource->id);
            abort_if($item->version !== $request->integer('version'), 409, 'Reload the current version.');
            abort_if($item->successor_id,409,'Superseded versions are read-only.');
            $before = $item->getAttributes();
            $checks = [];
            if ($review) {
                abort_unless($item->review_status === 'pending_review', 409);
                abort_if($item->assigned_to && $item->assigned_to !== $actor->id, 403);
                if ($op === 'approve') {
                    $checks = $this->checks();
                    if ($request->input('checks') !== $checks) {
                        throw ValidationException::withMessages(['checks' => 'Complete the current review checklist.']);
                    }
                    $item->approved_version = $item->version;
                    $item->published_at = $request->filled('release')
                        ? Carbon::parse($request->input('release'), 'Africa/Lagos')->utc() : now();
                    $interval = SystemSetting::getValue('review_intervals', [])[$item->resource_category_id] ?? null;
                    $item->next_review = $request->input('next_review') ?: ($interval ? now('Africa/Lagos')->addDays((int) $interval)->toDateString() : null);
                    $item->reminded_at = null;
                } else {
                    $request->validate(['comment' => 'required|string|max:2000']);
                    $item->approved_version = $item->published_at = null;
                }
                $item->review_status = ['approve' => 'approved', 'reject' => 'rejected', 'correct' => 'corrections_required'][$op];
                $item->reviewed_at = now();
                $item->reviewed_by = $actor->id;
            } elseif ($op === 'edit') {
                $fields = $request->validate([
                    'title' => 'required|string|max:200', 'summary' => 'nullable|string|max:500', 'body' => 'nullable|string',
                    'author_name' => 'nullable|string|max:150', 'source_attribution' => 'nullable|string|max:200',
                    'external_url' => 'nullable|url:http,https|max:500', 'access_level' => 'required|in:public,members_only',
                    'resource_category_id' => 'required|exists:resource_categories,id', 'resource_type' => 'required|in:'.implode(',', TechnicalResource::TYPES),
                    'publisher' => 'nullable|string|max:255', 'equipment' => 'nullable|string|max:255',
                    'tags'=>'nullable|string|max:500',
                    'documents'=>'nullable|array|max:5',
                    'documents.*'=>'required|file|mimes:pdf|extensions:pdf|max:10240',
                    'resource_file' => 'nullable|file|mimes:pdf|extensions:pdf|max:10240',
                ]);
                unset($fields['resource_file'],$fields['documents']);
                if ($request->hasFile('documents') || $request->boolean('clear_documents')) {
                    $documents=[];
                    foreach ($request->file('documents',[]) as $file) {
                        $documents[]=[
                            'path'=>app(PrivateFileService::class)->store($file,'technical-resources',['application/pdf'],10240)['path'],
                            'label'=>Str::limit(Str::slug(pathinfo($file->getClientOriginalName(),PATHINFO_FILENAME)),100,'') ?: 'document',
                        ];
                    }
                    $item->attachments=$documents;
                }
                $fields['body'] = app(HtmlSanitizerService::class)->sanitize($fields['body'] ?? '');
                $item->fill($fields);
                if ($request->boolean('is_safety_critical')) {
                    $item->is_safety_critical = true;
                }
                if ($request->hasFile('resource_file')) {
                    $item->file_path = app(PrivateFileService::class)->store($request->file('resource_file'), 'technical-resources', ['application/pdf'], 10240)['path'];
                }
            } elseif ($op === 'submit') {
                abort_unless(in_array($item->review_status, ['draft', 'corrections_required', 'rejected', 'pending_review'], true), 409);
                $item->assigned_to = User::permission('resources.approve_safety')->where('is_active', true)->findOrFail($request->integer('reviewer'))->id;
                $item->review_status = 'pending_review';
            } elseif (in_array($op, ['archive', 'withdraw', 'supersede'], true)) {
                if ($op==='supersede') {
                    $target=TechnicalResource::released()->whereKeyNot($item->id)->where('access_level',$item->access_level)
                        ->lockForUpdate()->findOrFail($request->integer('successor'));
                    $item->successor_id=$target->id;
                }
                $item->review_status = ['archive' => 'archived', 'withdraw' => 'draft', 'supersede' => 'superseded'][$op];
                $item->published_at = $item->approved_version = null;
            } else {
                abort(404);
            }
            $item->save();
            DB::table('resource_reviews')->insert([
                'resource_id' => $item->id, 'user_id' => $actor->id, 'version' => $item->version, 'decision' => $op,
                'comment' => $request->input('comment'), 'checks' => json_encode($checks, JSON_THROW_ON_ERROR),
                'snapshot' => json_encode(['before' => $before, 'after' => $item->getAttributes()], JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
            $audit->log('resource.'.$op, $item, null, ['version' => $item->version]);
        });

        return back()->with('success','Resource workflow updated.');
    }
}
