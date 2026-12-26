<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\ContactEnquiry;
use App\Models\EventRegistration;
use App\Models\ExecutiveAppointment;
use App\Models\Faq;
use App\Models\MediaItem;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PartnershipActivity;
use App\Models\Post;
use App\Models\ResourceCategory;
use App\Models\SupportTicket;
use App\Models\SystemSetting;
use App\Models\TechnicalResource;
use App\Models\TrainingProgramme;
use App\Models\User;
use App\Models\WelfareCase;
use App\Notifications\ContactEnquiryReplyNotification;
use App\Notifications\PortalEventNotification;
use App\Services\Document\PrivateFileService;
use App\Services\Membership\RegistrationCompletionService;
use App\Services\Operations\WelfareService;
use App\Services\Security\AuditLogService;
use App\Services\Security\HtmlSanitizerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationsAdminController extends Controller
{
    public function __construct(
        private readonly WelfareService $welfareService,
        private readonly HtmlSanitizerService $sanitizer,
        private readonly AuditLogService $audit,
        private readonly PrivateFileService $privateFiles
    ) {}

    // --- TRAINING & EVENTS ---
    public function trainingIndex(Request $request): View
    {
        abort_unless($request->user()->can('training.manage'), 403);

        return view('admin.operations.training', [
            'programmes' => TrainingProgramme::withCount('registrations')->latest('starts_at')->paginate(12),
            'trashedProgrammes' => TrainingProgramme::onlyTrashed()->latest('deleted_at')->limit(20)->get(),
        ]);
    }

    public function softDeleteTraining(Request $request, TrainingProgramme $programme): RedirectResponse
    {
        abort_unless($request->user()->can('training.manage'), 403);

        $title = $programme->title;
        $programme->delete();

        $this->audit->log('training.soft_deleted', $programme, ['status' => $programme->status], ['title' => $title, 'deleted_at' => now()->toIso8601String()], $request->user());

        return back()->with('success', "Training programme [{$title}] moved to Trash. You can restore it anytime.");
    }

    public function restoreTraining(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->can('training.manage'), 403);

        $programme = TrainingProgramme::onlyTrashed()->findOrFail($id);
        $programme->restore();

        $this->audit->log('training.restored', $programme, null, ['title' => $programme->title], $request->user());

        return back()->with('success', "Training programme [{$programme->title}] restored.");
    }

    public function storeTraining(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('training.manage'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'type' => ['required', 'string', 'max:50'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'instructor_name' => ['nullable', 'string', 'max:150'],
            'venue' => ['nullable', 'string', 'max:255'],
            'is_online' => ['nullable', 'boolean'],
            'starts_at' => ['required', 'date'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'is_paid' => ['nullable', 'boolean'],
            'fee_ngn' => ['nullable', 'numeric', 'min:0'],
            'members_only' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,published,completed,cancelled'],
        ]);

        $prog = TrainingProgramme::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']).'-'.strtolower(Str::random(4)),
            'type' => $validated['type'],
            'summary' => $validated['summary'] ?? null,
            'description' => $this->sanitizer->sanitize($validated['description'] ?? ''),
            'instructor_name' => $validated['instructor_name'] ?? null,
            'venue' => $validated['venue'] ?? null,
            'is_online' => $request->boolean('is_online'),
            'starts_at' => $validated['starts_at'],
            'capacity' => $validated['capacity'] ?? null,
            'is_paid' => $request->boolean('is_paid'),
            'fee_kobo' => $request->boolean('is_paid') ? (int) round(((float) ($validated['fee_ngn'] ?? 0)) * 100) : 0,
            'members_only' => $request->boolean('members_only'),
            'status' => $validated['status'],
            'created_by' => $request->user()->id,
        ]);

        $this->audit->log('training.created', $prog, null, ['title' => $prog->title], $request->user());

        return back()->with('success', "Training programme [{$prog->title}] created.");
    }

    public function trainingRegistrations(Request $request, TrainingProgramme $programme): View
    {
        abort_unless($request->user()->can('training.manage'), 403);

        return view('admin.operations.training-registrations', [
            'programme' => $programme,
            'registrations' => $programme->registrations()->latest()->get(),
        ]);
    }

    public function markAttendance(Request $request, EventRegistration $registration): RedirectResponse
    {
        abort_unless($request->user()->can('training.manage'), 403);

        $registration->update([
            'status' => 'attended',
            'attendance_marked_at' => now(),
            'attendance_marked_by' => $request->user()->id,
            'certificate_number' => $registration->certificate_number ?: 'ABSID-TRN-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
            'certificate_issued_at' => $registration->certificate_issued_at ?: now(),
        ]);

        return back()->with('success', "Attendance confirmed and participation certificate enabled for {$registration->participant_name}.");
    }

    public function exportTrainingAttendanceCsv(Request $request, TrainingProgramme $programme): StreamedResponse
    {
        abort_unless($request->user()->can('training.manage'), 403);
        $regs = $programme->registrations()->orderBy('participant_name')->get();

        return response()->streamDownload(function () use ($regs) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Email', 'Phone', 'Status', 'Attended At', 'Participation Cert No.']);
            foreach ($regs as $r) {
                fputcsv($out, [$r->participant_name, $r->participant_email, $r->participant_phone, $r->status, $r->attendance_marked_at?->toIso8601String(), $r->certificate_number]);
            }
            fclose($out);
        }, 'training-'.$programme->slug.'.csv', ['Content-Type' => 'text/csv']);
    }

    // --- TECHNICAL RESOURCES ---
    public function resourcesIndex(Request $request): View
    {
        abort_unless($request->user()->canAny(['resources.manage', 'resources.approve_safety', 'resources.manage_categories']), 403);

        $request->validate(['published_from'=>'nullable|date_format:Y-m-d','review_by'=>'nullable|date_format:Y-m-d','release'=>'nullable|in:live,scheduled,unpublished']);
        return view('admin.operations.resources', [
            'resources' => TechnicalResource::with('category')
                ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('published_from'),fn ($q)=>$q->where('published_at','>=',$request->date('published_from','Y-m-d','Africa/Lagos')->startOfDay()->utc()))
                ->when($request->filled('review_by'),fn ($q)=>$q->where('next_review','<=',$request->input('review_by')))
                ->when($request->input('release')==='live',fn ($q)=>$q->released())
                ->when($request->input('release')==='scheduled',fn ($q)=>$q->where('published_at','>',now()))
                ->when($request->input('release')==='unpublished',fn ($q)=>$q->whereNull('published_at'))
                ->when($request->boolean('assigned'), fn ($q) => $q->where('assigned_to', $request->user()->id))
                ->when($request->boolean('overdue'), fn ($q) => $q->released()->where('next_review', '<', now('Africa/Lagos')->toDateString()))
                ->when($request->filled('access_level'), fn ($q) => $q->where('access_level', $request->string('access_level')->toString()))
                ->when($request->filled('resource_type'), fn ($q) => $q->where('resource_type', $request->string('resource_type')->toString()))
                ->when($request->filled('author'), fn ($q) => $q->where('author_name', 'like', '%'.$request->string('author').'%'))
                ->when($request->filled('review_status'), fn ($q) => $q->where('review_status', $request->string('review_status')->toString()))
                ->when($request->filled('resource_category_id'), fn ($q) => $q->where('resource_category_id', $request->integer('resource_category_id')))
                ->latest()->paginate(15)->withQueryString(),
            'categories' => ResourceCategory::orderBy('sort_order')->get(),
        ]);
    }

    public function storeResource(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('resources.manage'), 403);

        $validated = $request->validate([
            'resource_category_id' => ['required', 'integer', 'exists:resource_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'resource_type' => ['required', 'in:'.implode(',', TechnicalResource::TYPES)],
            'summary' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string'],
            'external_url' => ['nullable', 'url:http,https', 'max:500'],
            'tags'=>['nullable','string','max:500'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'equipment' => ['nullable', 'string', 'max:255'],
            'access_level' => ['required', 'in:public,members_only'],
            'source_attribution' => ['nullable', 'string', 'max:200'],
            'author_name' => ['nullable', 'string', 'max:150'],
            'is_safety_critical' => ['nullable', 'boolean'],
            'resource_file' => ['nullable', 'file', 'mimes:pdf','extensions:pdf', 'max:10240'],
        ]);

        $safetyCritical = $request->boolean('is_safety_critical');
        $canAutoApprove = $request->user()->canAny(['cms.publish','resources.approve_safety']) && ! $safetyCritical && ! $request->boolean('draft');
        $filePath = null;
        if ($request->hasFile('resource_file')) {
            try {
                // Store all technical resource PDFs privately so approval and members-only controls are enforced server-side
                $stored = $this->privateFiles->store($request->file('resource_file'), 'technical-resources', ['application/pdf'], 10240);
                $filePath = $stored['path'];
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
        }

        $resource = TechnicalResource::create([
            ...collect($validated)->except(['is_safety_critical', 'resource_file'])->all(),
            'slug' => Str::slug($validated['title']).'-'.strtolower(Str::random(4)),
            'body' => $this->sanitizer->sanitize($validated['body'] ?? ''),
            'file_path' => $filePath,
            'is_safety_critical' => $safetyCritical,
            'review_status' => $canAutoApprove ? 'approved' : ($request->boolean('draft') ? 'draft' : 'pending_review'),
            'reviewed_by' => $canAutoApprove ? $request->user()->id : null,
            'reviewed_at' => $canAutoApprove ? now() : null,
            'published_at' => $canAutoApprove ? now() : null,
            'created_by' => $request->user()->id,
        ]);

        $this->audit->log('resource.created', $resource);

        return back()->with('success', 'Resource saved. Current state: '.$resource->review_status);
    }

    // --- PARTNERSHIPS ---
    public function partnersIndex(Request $request): View
    {
        abort_unless($request->user()->can('partners.manage') || $request->user()->can('partners.approve_public'), 403);

        return view('admin.operations.partners', [
            'partners' => Partner::with('activities')->latest()->paginate(15),
        ]);
    }

    public function storePartnerActivity(Request $request, Partner $partner): RedirectResponse
    {
        abort_unless($request->user()->can('partners.manage'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'activity_type' => ['required', 'string', 'max:60'],
            'activity_date' => ['required', 'date'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'memorandum' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $mouPath = null;
        if ($request->hasFile('memorandum')) {
            $stored = $this->privateFiles->store($request->file('memorandum'), "partners/{$partner->id}", ['application/pdf'], 5120);
            $mouPath = $stored['path'];
        }

        $activity = PartnershipActivity::create([
            'partner_id' => $partner->id,
            'title' => $validated['title'],
            'activity_type' => $validated['activity_type'],
            'activity_date' => $validated['activity_date'],
            'summary' => $validated['summary'] ?? null,
            'memorandum_path' => $mouPath,
            'recorded_by' => $request->user()->id,
        ]);

        $this->audit->log('partner.activity_recorded', $activity, null, ['partner_id' => $partner->id, 'title' => $activity->title], $request->user());

        return back()->with('success', "Collaboration activity logged for {$partner->name}.");
    }

    public function storePartner(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('partners.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1500'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'website_url' => ['nullable', 'url', 'max:255'],
        ]);

        Partner::create([
            ...$validated,
            'slug' => Str::slug($validated['name']).'-'.strtolower(Str::random(4)),
            'approval_status' => 'draft',
            'is_public' => false,
        ]);

        return back()->with('success', 'Stakeholder partner saved as draft (requires approval before public display).');
    }

    public function approvePartner(Request $request, Partner $partner): RedirectResponse
    {
        abort_unless($request->user()->can('partners.approve_public'), 403);

        $partner->update([
            'approval_status' => 'approved',
            'is_public' => true,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $this->audit->log('partner.approved_public', $partner, null, ['name' => $partner->name], $request->user());

        return back()->with('success', "Partner [{$partner->name}] approved for public display.");
    }

    // --- CONFIDENTIAL WELFARE ---
    public function welfareIndex(Request $request): View
    {
        abort_unless($request->user()->can('welfare.view_cases') || $request->user()->can('welfare.authorize_disbursement'), 403);

        return view('admin.operations.welfare', [
            'cases' => WelfareCase::with(['member.category', 'approver', 'disburser'])->latest()->paginate(15),
        ]);
    }

    public function reviewWelfare(Request $request, WelfareCase $case): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:under_review,approved,rejected'],
            'approved_amount_ngn' => ['nullable', 'numeric', 'min:0'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->welfareService->reviewCase(
                $case,
                $request->user(),
                $validated['decision'],
                isset($validated['approved_amount_ngn']) ? (int) round(((float) $validated['approved_amount_ngn']) * 100) : null,
                $validated['internal_notes'] ?? null
            );
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Welfare case {$case->reference} updated.");
    }

    public function disburseWelfare(Request $request, WelfareCase $case): RedirectResponse
    {
        $validated = $request->validate(['disbursement_reference' => ['required', 'string', 'max:120']]);

        try {
            $this->welfareService->authorizeDisbursement($case, $request->user(), $validated['disbursement_reference']);
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Welfare disbursement recorded for {$case->reference}.");
    }

    // --- CMS, NEWS, FAQs & ENQUIRIES ---
    public function cmsIndex(Request $request): View
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $posts = Post::query()
            ->when($request->boolean('mine'), fn ($q) => $q->where('reviewer_id', $request->user()->id)->whereIn('status',['pending_approval','pending_review']))
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%")->orWhere('category', 'like', "%{$search}%")))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10, ['*'], 'posts_page')
            ->withQueryString();

        $pages = Page::query()
            ->when($request->boolean('mine'), fn ($q) => $q->where('reviewer_id', $request->user()->id)->whereIn('status',['pending_approval','pending_review']))
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%")))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(25, ['*'], 'pages_page')
            ->withQueryString();

        $faqs = Faq::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq->where('question', 'like', "%{$search}%")->orWhere('answer', 'like', "%{$search}%")->orWhere('category', 'like', "%{$search}%")))
            ->when($status === 'published', fn ($q) => $q->where('is_published', true))
            ->when($status === 'draft', fn ($q) => $q->where('is_published', false))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(10, ['*'], 'faqs_page')
            ->withQueryString();

        return view('admin.operations.cms', [
            'pages' => $pages,
            'posts' => $posts,
            'faqs' => $faqs,
            'trashedPosts' => Post::onlyTrashed()->latest('deleted_at')->limit(20)->get(),
            'trashedPages' => Page::onlyTrashed()->latest('deleted_at')->limit(20)->get(),
            'trashedFaqs' => Faq::onlyTrashed()->latest('deleted_at')->limit(20)->get(),
            'mediaItems' => MediaItem::latest()->paginate(12, ['*'], 'media_page')->withQueryString(),
            'publishedMediaImages' => MediaItem::where('is_published', true)
                ->whereNull('archived_at')
                ->where('mime', 'like', 'image/%')
                ->orderBy('title')
                ->get(['id', 'title', 'alt_text', 'is_illustrative']),
            'enquiries' => ContactEnquiry::with('targetMember')->latest()->paginate(10, ['*'], 'enquiries_page')->withQueryString(),
            'tickets' => SupportTicket::with('user')->latest()->paginate(10, ['*'], 'tickets_page')->withQueryString(),
            'announcements' => Announcement::latest()->limit(10)->get(),
            'cmsSearch' => $search,
            'cmsStatus' => $status,
        ]);
    }

    public function softDeletePost(Request $request, Post $post): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);

        $title = $post->title;
        $oldStatus = $post->status;
        $post->update(['status' => 'archived', 'published_at' => null, 'approved_by' => null]);
        $post->delete();

        $this->audit->log('cms.post_soft_deleted', $post, ['status' => $oldStatus], ['title' => $title], $request->user());

        return back()->with('success', "Article [{$title}] moved to Trash. You can restore it anytime.");
    }

    public function softDeletePage(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);

        if ($page->is_system_page || $page->isSitePage()) {
            return back()->with('error', "Core system page [{$page->title}] cannot be moved to Trash.");
        }

        $title = $page->title;
        $oldStatus = $page->status;
        $page->update(['status' => 'archived', 'published_at' => null, 'approved_by' => null]);
        $page->delete();

        $this->audit->log('cms.page_soft_deleted', $page, ['status' => $oldStatus], ['title' => $title, 'slug' => $page->slug], $request->user());

        return back()->with('success', "Page [{$title}] moved to Trash. You can restore it anytime.");
    }

    public function softDeleteFaq(Request $request, Faq $faq): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);

        $question = $faq->question;
        $faq->update(['is_published' => false]);
        $faq->delete();

        $this->audit->log('cms.faq_soft_deleted', $faq, null, ['question' => $question], $request->user());

        return back()->with('success', 'FAQ moved to Trash. You can restore it anytime.');
    }

    public function restoreCmsItem(Request $request, string $kind, int $id): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);

        $modelClass = match ($kind) {
            'posts' => Post::class,
            'pages' => Page::class,
            'faqs' => Faq::class,
            default => abort(404),
        };

        $item = $modelClass::onlyTrashed()->findOrFail($id);
        $item->restore();

        if ($kind === 'faqs') {
            $item->update(['is_published' => false]);
            $label = $item->question;
        } else {
            $item->update(['status' => 'draft', 'published_at' => null, 'approved_by' => null]);
            $label = $item->title;
        }

        $this->audit->log("cms.{$kind}_restored", $item, null, ['label' => $label], $request->user());

        return back()->with('success', "Restored [{$label}] as a draft.");
    }

    public function updatePost(Request $request, Post $post): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:50'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'status' => ['required', 'in:draft,pending_review,published,archived'],
            'featured_image_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:4096'],
            'featured_media_id' => ['nullable', 'integer', 'exists:media_items,id'],
            'featured_image_alt' => ['nullable', 'string', 'max:255'],
            'featured_image_illustrative' => ['nullable', 'boolean'],
            'remove_featured_image' => ['nullable', 'boolean'],
        ]);

        $status = $validated['status'];
        if (in_array($status, ['published', 'archived'], true) && ! $request->user()->can('cms.publish')) {
            $status = 'pending_review';
        }

        abort_if($post->reviewer_id && $status === 'published', 409, 'Submit edits for assigned review.');
        abort_if(in_array($post->status, ['published','approved','scheduled','archived']) && ! $request->user()->can('cms.publish'), 403);

        $cover = $this->resolvePostFeaturedImage($request, $validated, $post, $status);

        $post->update([
            'title' => trim($validated['title']),
            'category' => $validated['category'],
            'excerpt' => $validated['excerpt'] ?? null,
            'body' => $this->sanitizer->sanitize($validated['body']),
            'featured_image' => $cover['featured_image'],
            'featured_image_alt' => $cover['featured_image_alt'],
            'status' => $status,
            'published_at' => $status === 'published' ? ($post->published_at ?? now()) : $post->published_at,
            'approved_by' => $status === 'published' ? $request->user()->id : null,
        ]);

        if ($status === 'published') {
            $this->publishPostFeaturedMedia($post);
        }

        $this->audit->log('cms.post_updated', $post, null, ['status' => $status], $request->user());

        return back()->with('success', "Article [{$post->title}] updated.");
    }

    public function previewPost(Request $request, Post $post): View
    {
        abort_unless($request->user()->can('cms.manage'), 403);
        $post->loadMissing('author');

        return view('public.news-show', ['post' => $post, 'isPreview' => true]);
    }

    public function publishPost(Request $request, Post $post): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);

        abort_if($post->reviewer_id && ($post->status !== 'approved' || $post->approved_by != $post->reviewer_id), 409);
        abort_if(in_array($post->status, ['scheduled','archived','changes_requested']) || $post->expires_at?->isPast(), 409);
        $post->update([
            'status' => 'published',
            'published_at' => $post->published_at ?? now(),
            'approved_by' => $post->approved_by ?? $request->user()->id,
        ]);

        $this->publishPostFeaturedMedia($post);

        $this->audit->log('cms.post_published', $post, null, ['title' => $post->title], $request->user());

        return back()->with('success', "Article [{$post->title}] published.");
    }

    public function unpublishPost(Request $request, Post $post): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);

        $post->update(['status' => 'draft','published_at'=>null,'approved_by'=>null]);
        $this->audit->log('cms.post_unpublished', $post, null, ['title' => $post->title], $request->user());

        return back()->with('success', "Article [{$post->title}] returned to draft.");
    }

    public function archivePost(Request $request, Post $post): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);

        $post->update(['status' => 'archived','published_at'=>null,'approved_by'=>null]);
        $this->audit->log('cms.post_archived', $post, null, ['title' => $post->title], $request->user());

        return back()->with('success', "Article [{$post->title}] archived.");
    }

    public function editPage(Request $request, Page $page): View
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        return view('admin.operations.page-edit', [
            'page' => $page,
        ]);
    }

    public function updatePage(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180'],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'body' => [$page->isSitePage() ? 'nullable' : 'required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'status' => ['required', 'in:draft,pending_approval,published,archived'],
        ]);

        $status = $validated['status'];
        if (in_array($status, ['published', 'archived'], true) && ! $request->user()->can('cms.publish')) {
            $status = 'pending_approval';
        }

        $slug = Str::slug(($validated['slug'] ?? null) ?: ($page->is_system_page ? $page->slug : $validated['title']));
        if ($slug === '' || strlen($slug) > 180 || DB::table('page_aliases')->where('slug', $slug)->exists() || Page::where('slug', $slug)->where('id', '!=', $page->id)->exists()) {
            return back()->with('error', "The page slug [{$slug}] is invalid or already in use by another CMS page.");
        }

        if ($slug !== $page->slug) {
            abort_if($page->is_system_page || ! $request->user()->can('cms.publish'), 403);
            DB::table('page_aliases')->insert(['slug' => $page->slug, 'page_id' => $page->id]);
        }
        abort_if($page->reviewer_id && $status === 'published', 409, 'Submit edits for assigned review.');
        abort_if(in_array($page->status, ['published','approved','scheduled','archived']) && ! $request->user()->can('cms.publish'), 403);

        $updateData = [
            'title' => trim($validated['title']),
            'slug' => $slug,
            'excerpt' => $validated['excerpt'] ?? null,
            'body' => $this->sanitizer->sanitize($validated['body'] ?? ''),
            'status' => $status,
            'published_at' => $status === 'published' ? ($page->published_at ?? now()) : $page->published_at,
            'approved_by' => $status === 'published' ? $request->user()->id : null,
        ];

        if ($request->has('meta_title')) {
            $updateData['meta_title'] = $validated['meta_title'] !== '' ? trim((string) $validated['meta_title']) : null;
        }
        if ($request->has('meta_description')) {
            $updateData['meta_description'] = $validated['meta_description'] !== '' ? trim((string) $validated['meta_description']) : null;
        }

        $page->update($updateData);

        if (in_array($page->slug, ['home', 'about'], true) && ($request->user()->can('settings.manage') || $request->user()->can('cms.publish'))) {
            if ($request->filled('org_vision')) {
                SystemSetting::setValue('org_vision', trim((string) $request->input('org_vision')), 'organization', 'string', true, $request->user()->id);
            }
            if ($request->filled('org_mission')) {
                SystemSetting::setValue('org_mission', trim((string) $request->input('org_mission')), 'organization', 'string', true, $request->user()->id);
            }
            if ($request->filled('org_objectives_text')) {
                $objectives = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $request->input('org_objectives_text')) ?: [])));
                if ($objectives !== []) {
                    SystemSetting::setValue('org_objectives', $objectives, 'organization', 'json', true, $request->user()->id);
                }
            }
        }

        $this->audit->log('cms.page_updated', $page, null, ['slug' => $page->slug, 'status' => $status], $request->user());

        return back()->with('success', "CMS page [{$page->title}] updated.");
    }

    public function previewPage(Request $request, Page $page): View
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        return view('public.page', ['page' => $page, 'isPreview' => true]);
    }

    public function publishPage(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);

        abort_if($page->reviewer_id && ($page->status !== 'approved' || $page->approved_by != $page->reviewer_id), 409);
        abort_if(in_array($page->status, ['scheduled','archived','changes_requested']) || $page->expires_at?->isPast(), 409);
        $page->update([
            'status' => 'published',
            'published_at' => $page->published_at ?? now(),
            'approved_by' => $page->approved_by ?? $request->user()->id,
        ]);

        $this->audit->log('cms.page_published', $page, null, ['slug' => $page->slug], $request->user());

        return back()->with('success', "Page [{$page->title}] published.");
    }

    public function unpublishPage(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);

        $page->update(['status' => 'draft','published_at'=>null,'approved_by'=>null]);
        $this->audit->log('cms.page_unpublished', $page, null, ['slug' => $page->slug], $request->user());

        return back()->with('success', "Page [{$page->title}] returned to draft.");
    }

    public function archivePage(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);

        $page->update(['status' => 'archived','published_at'=>null,'approved_by'=>null]);
        $this->audit->log('cms.page_archived', $page, null, ['slug' => $page->slug], $request->user());

        return back()->with('success', "Page [{$page->title}] archived.");
    }

    public function storeMedia(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canAny(['cms.manage', 'cms.media.manage']), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'alt_text' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
            'album' => ['nullable', 'string', 'max:100'],
            'image' => ['required', ...MediaLibraryController::RULES],
            'additional'=>'nullable|array|max:7',
            'additional.*'=>['required','image',...MediaLibraryController::RULES],
            'gallery_album_id'=>'nullable|integer|exists:gallery_albums,id',
            'clearance'=>'required_if:is_published,1|nullable|string|max:255',
            'is_illustrative' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $publish = $request->boolean('is_published') && $request->user()->can('cms.publish');

        $file = $request->file('image');
        abort_if($publish && !$request->filled('clearance'),422);
        $files=[$file,...$request->file('additional',[])];
        DB::transaction(function () use ($files,$validated,$request,$publish) {
        foreach ($files as $index=>$file) {
        $item = MediaItem::create(app(\App\Services\GalleryImageService::class)->store($file)+[
            'gallery_album_id'=>$validated['gallery_album_id']??null,
            'clearance'=>$validated['clearance']??null,
            'title' => $validated['title'],
            'alt_text' => $validated['alt_text'],
            'caption' => $validated['caption'] ?? null,
            'album' => $validated['album'] ?? null,
            'is_illustrative' => $request->boolean('is_illustrative'),
            'is_published' => $publish && !$index,
            'uploaded_by' => $request->user()->id,
        ]);

        $this->audit->log('cms.media_uploaded', $item, null, ['title' => $item->title, 'published' => $item->is_published], $request->user());
        }
        });

        return back()->with('success', 'Media item uploaded to gallery.');
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        $validated = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:2000'],
        ]);

        $validated['answer'] = $this->sanitizer->sanitize($validated['answer']);
        Faq::create([
            ...$validated,
            'sort_order' => (int) Faq::max('sort_order') + 1,
            'is_published' => $request->user()->can('cms.publish'),
        ]);

        return back()->with('success', 'FAQ saved.');
    }

    public function updateFaq(Request $request, Faq $faq): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        $validated = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:2000'],
        ]);

        abort_if($faq->is_published && ! $request->user()->can('cms.publish'), 403);
        $validated['answer'] = $this->sanitizer->sanitize($validated['answer']);
        $faq->update($validated);
        $this->audit->log('cms.faq_updated', $faq, null, ['category' => $faq->category], $request->user());

        return back()->with('success', 'FAQ updated.');
    }

    public function toggleFaq(Request $request, Faq $faq): RedirectResponse
    {
        abort_unless($request->user()->can('cms.publish'), 403);
        abort_if($faq->archived_at, 409);
        $faq->update(['is_published' => ! $faq->is_published]);

        return back()->with('success', 'FAQ visibility updated.');
    }

    public function reorderFaq(Request $request, Faq $faq): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        DB::transaction(function () use ($faq, $validated) {
            $ordered = Faq::orderBy('sort_order')->orderBy('id')->get()->values();
            // Normalize sequential sort orders first
            foreach ($ordered as $idx => $item) {
                $targetOrder = $idx + 1;
                if ((int) $item->sort_order !== $targetOrder) {
                    $item->update(['sort_order' => $targetOrder]);
                }
            }

            $currentIndex = $ordered->search(fn (Faq $item) => $item->id === $faq->id);
            if ($currentIndex === false) {
                return;
            }

            $swapIndex = $validated['direction'] === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if (! isset($ordered[$swapIndex])) {
                return;
            }

            $currentFaq = $ordered[$currentIndex];
            $neighborFaq = $ordered[$swapIndex];

            $currentOrder = $currentFaq->sort_order;
            $currentFaq->update(['sort_order' => $neighborFaq->sort_order]);
            $neighborFaq->update(['sort_order' => $currentOrder]);
        });

        $this->audit->log('cms.faq_reordered', $faq, null, ['direction' => $validated['direction']], $request->user());

        return back()->with('success', 'FAQ display order updated.');
    }

    public function resolveEnquiry(Request $request, ContactEnquiry $enquiry): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage'), 403);
        $enquiry->update(['status' => 'resolved']);

        $this->audit->log('cms.enquiry_resolved', $enquiry, null, [
            'subject' => $enquiry->subject,
            'email' => $enquiry->email,
        ], $request->user());

        return back()->with('success', 'Enquiry marked as resolved.');
    }

    public function replyEnquiry(Request $request, ContactEnquiry $enquiry): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        $validated = $request->validate([
            'reply_message' => ['required', 'string', 'min:5', 'max:3000'],
            'mark_resolved' => ['nullable', 'boolean'],
        ]);

        Notification::route('mail', [$enquiry->email => $enquiry->name])
            ->notify(new ContactEnquiryReplyNotification(
                $enquiry,
                trim($validated['reply_message']),
                $request->user()->name
            ));

        $markedResolved = $request->boolean('mark_resolved', true);
        if ($markedResolved && $enquiry->status !== 'resolved') {
            $enquiry->update(['status' => 'resolved']);
        }

        $this->audit->log('cms.enquiry_replied', $enquiry, null, [
            'subject' => $enquiry->subject,
            'recipient_email' => $enquiry->email,
            'marked_resolved' => $markedResolved,
        ], $request->user());

        return back()->with('success', "Reply queued to {$enquiry->name} ({$enquiry->email})".($markedResolved ? ' and enquiry marked resolved.' : '.'));
    }

    public function replySupportTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage') || $request->user()->can('applications.view_all'), 403);

        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'min:5', 'max:3000'],
            'status' => ['required', 'in:in_progress,resolved,closed'],
        ]);

        $ticket->update([
            'admin_reply' => $validated['admin_reply'],
            'status' => $validated['status'],
            'replied_by' => $request->user()->id,
            'replied_at' => now(),
        ]);

        $this->audit->log('support.ticket_replied', $ticket, null, ['status' => $validated['status']], $request->user());

        return back()->with('success', "Reply saved for support ticket {$ticket->reference}.");
    }

    public function storePost(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:50'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'status' => ['required', 'in:draft,pending_review,published'],
            'featured_image_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:4096'],
            'featured_media_id' => ['nullable', 'integer', 'exists:media_items,id'],
            'featured_image_alt' => ['nullable', 'string', 'max:255'],
            'featured_image_illustrative' => ['nullable', 'boolean'],
        ]);

        $status = ($validated['status'] === 'published' && ! $request->user()->can('cms.publish')) ? 'pending_review' : $validated['status'];
        $cover = $this->resolvePostFeaturedImage($request, $validated, null, $status);

        $post = Post::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']).'-'.strtolower(Str::random(4)),
            'category' => $validated['category'],
            'excerpt' => $validated['excerpt'] ?? null,
            'body' => $this->sanitizer->sanitize($validated['body']),
            'featured_image' => $cover['featured_image'],
            'featured_image_alt' => $cover['featured_image_alt'],
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
            'author_id' => $request->user()->id,
            'approved_by' => $status === 'published' ? $request->user()->id : null,
        ]);

        $this->audit->log('cms.post_created', $post, null, ['status' => $status], $request->user());

        return back()->with('success', "Article [{$post->title}] saved ({$status}).");
    }

    /**
     * Resolve cover image changes for a new or updated news article.
     *
     * @return array{featured_image: ?string, featured_image_alt: ?string}
     */
    private function resolvePostFeaturedImage(Request $request, array $validated, ?Post $existingPost, string $status): array
    {
        $altInput = isset($validated['featured_image_alt']) ? trim((string) $validated['featured_image_alt']) : '';

        if ($request->hasFile('featured_image_file')) {
            $stored = app(\App\Services\GalleryImageService::class)->store($request->file('featured_image_file'));
            $publishImage = $status === 'published' && $request->user()->can('cms.publish');
            $altText = $altInput !== '' ? $altInput : trim($validated['title']);

            $media = MediaItem::create($stored + [
                'title' => Str::limit(trim($validated['title']), 150, '').' — Cover',
                'alt_text' => $altText,
                'clearance' => $publishImage ? 'Uploaded as news article cover image' : null,
                'is_illustrative' => $request->boolean('featured_image_illustrative'),
                'is_published' => $publishImage,
                'uploaded_by' => $request->user()->id,
            ]);

            $this->audit->log('cms.media_uploaded', $media, null, [
                'title' => $media->title,
                'published' => $media->is_published,
                'source' => 'post_featured_image',
            ], $request->user());

            return [
                'featured_image' => route('media.file', $media, false),
                'featured_image_alt' => $altText,
            ];
        }

        if ($existingPost && $request->boolean('remove_featured_image')) {
            return [
                'featured_image' => null,
                'featured_image_alt' => null,
            ];
        }

        if ($request->filled('featured_media_id')) {
            $media = MediaItem::where('is_published', true)
                ->whereNull('archived_at')
                ->where('mime', 'like', 'image/%')
                ->findOrFail($request->integer('featured_media_id'));

            return [
                'featured_image' => route('media.file', $media, false),
                'featured_image_alt' => $altInput !== '' ? $altInput : ($media->alt_text ?: trim($validated['title'])),
            ];
        }

        return [
            'featured_image' => $existingPost?->featured_image,
            'featured_image_alt' => $altInput !== '' ? $altInput : $existingPost?->featured_image_alt,
        ];
    }

    private function publishPostFeaturedMedia(Post $post): void
    {
        $mediaId = $post->featuredMediaId();
        if (! $mediaId) {
            return;
        }

        $media = MediaItem::whereKey($mediaId)->whereNull('archived_at')->first();
        if ($media && ! $media->is_published) {
            $media->update([
                'is_published' => true,
                'clearance' => $media->clearance ?: 'Published as news article cover image',
            ]);
        }
    }

    public function storePage(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180'],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'body' => ['required', 'string'],
            'status' => ['required', 'in:draft,pending_approval,published'],
        ]);

        $status = ($validated['status'] === 'published' && ! $request->user()->can('cms.publish')) ? 'pending_approval' : $validated['status'];
        $slug = Str::slug(($validated['slug'] ?? null) ?: $validated['title']);

        if ($slug === '' || strlen($slug) > 180 || DB::table('page_aliases')->where('slug', $slug)->exists() || Page::where('slug', $slug)->exists()) {
            return back()->withInput()->withErrors(['slug' => 'Choose a unique page address.']);
        }

        $page = Page::create(array_merge(
            ['slug' => $slug],
            [
                'title' => $validated['title'],
                'excerpt' => $validated['excerpt'] ?? null,
                'body' => $this->sanitizer->sanitize($validated['body']),
                'status' => $status,
                'published_at' => $status === 'published' ? now() : null,
                'created_by' => $request->user()->id,
                'approved_by' => $status === 'published' ? $request->user()->id : null,
            ]
        ));

        $this->audit->log('cms.page_saved', $page, null, ['slug' => $page->slug, 'status' => $status], $request->user());

        return back()->with('success', "CMS page [{$page->title}] saved.");
    }

    public function approveProfile(Request $request, ExecutiveAppointment $appointment)
    {
        abort_unless($request->user()->can('cms.manage') && $request->user()->can('cms.publish'),403);
        $data=$request->validate(['public_bio'=>'nullable|string|max:2000','portrait_id'=>'nullable|integer','approved'=>'nullable|boolean']);
        DB::transaction(function () use ($data,$appointment,$request) {
            $profile=ExecutiveAppointment::lockForUpdate()->findOrFail($appointment->id);
            if (!empty($data['portrait_id'])) {
                MediaItem::where('is_published',true)->whereNull('archived_at')->whereNotNull('clearance')
                    ->where('is_illustrative',false)->where('mime','like','image/%')->lockForUpdate()->findOrFail($data['portrait_id']);
            }
            $profile->public_bio=$data['public_bio']??null;
            $profile->portrait_id=$data['portrait_id']??null;
            $profile->profile_approved_by=$request->boolean('approved')?$request->user()->id:null;
            $profile->save();
            $this->audit->log('cms.profile_saved',$profile,null,['approved'=>$request->boolean('approved')]);
        });
        return back()->with('success','Public profile saved.');
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('cms.manage'), 403);

        abort_unless($request->user()->can('cms.publish'), 403);
        $data = $request->validate([
            'title' => 'required|string|max:200', 'body' => 'required|string|max:2000',
            'attachment'=>'nullable|file|extensions:pdf|mimes:pdf|max:4096',
            'id'=>'nullable|integer',
            'audience' => 'sometimes|in:'.implode(',', Announcement::AUDIENCES),
            'category' => 'sometimes|in:'.implode(',', Announcement::CATEGORIES),
            'priority' => 'sometimes|integer|between:0,2',
            'published_at' => 'nullable|date_format:Y-m-d\TH:i',
            'expires_at' => 'nullable|date_format:Y-m-d\TH:i',
        ]);
        foreach (['published_at', 'expires_at'] as $field) {
            $data[$field] = $request->filled($field) ? Carbon::parse($data[$field], 'Africa/Lagos')->utc() : null;
        }
        $data['published_at'] ??= now();
        if ($data['expires_at'] && $data['expires_at'] <= $data['published_at']) {
            return back()->withErrors(['expires_at' => 'Select an expiry after publication.']);
        }
        DB::transaction(function () use ($request,$data) {
            $notice=$request->filled('id')?Announcement::lockForUpdate()->findOrFail($request->integer('id')):new Announcement;
            $record=function () use ($notice,$request) {
                DB::table('announcement_history')->insert(['announcement_id'=>$notice->id,'actor_id'=>$request->user()->id,
                    'snapshot'=>json_encode($notice->getAttributes(),JSON_THROW_ON_ERROR),'created_at'=>now()]);
            };
            if ($notice->exists && !DB::table('announcement_history')->where('announcement_id',$notice->id)->exists()) $record();
            unset($data['attachment'],$data['id']);
            if (!$notice->exists) $notice->created_by=$request->user()->id;
            if ($request->boolean('remove_file')) $notice->attachment=null;
            if ($request->hasFile('attachment')) {
                $notice->attachment=$this->privateFiles->store($request->file('attachment'),'notice-files',['application/pdf'],4096)['path'];
            }
            $notice->fill($data);
            $notice->is_published=!$request->boolean('hidden');
            $notice->save();
            $record();
            $this->audit->log('cms.announcement_saved',$notice,null,['audience'=>$notice->audience]);
        });

        return back()->with('success', 'Announcement saved.');
    }

    // --- USERS, ROLES & EXECUTIVE APPOINTMENTS ---
    public function usersIndex(Request $request): View
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        $search = trim((string) $request->query('q', ''));

        $users = User::with(['roles', 'executiveAppointments'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.governance.users', [
            'users' => $users,
            'trashedUsers' => User::onlyTrashed()->with('roles')->latest('deleted_at')->get(),
            'allUsers' => User::orderBy('name')->get(['id', 'name', 'email']),
            'roles' => Role::orderBy('name')->get(),
            'appointments' => ExecutiveAppointment::with('user')->latest()->get(),
            'userSearch' => $search,
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $sendResetLink = $request->boolean('send_reset_link');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => [
                $sendResetLink ? 'nullable' : 'required',
                'confirmed',
                \Illuminate\Validation\Rules\Password::min(8)->mixedCase()->numbers(),
            ],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
            'mark_verified' => ['nullable', 'boolean'],
            'send_reset_link' => ['nullable', 'boolean'],
            'record_appointment' => ['nullable', 'boolean'],
            'appointment_title' => ['required_if:record_appointment,1', 'nullable', 'string', 'max:120'],
            'appointed_at' => ['nullable', 'date'],
        ], [
            'password.required' => 'Enter a temporary password or tick "Send password setup link via email".',
            'roles.required' => 'Select at least one role for the official or user.',
            'appointment_title.required_if' => 'Enter the official Office Title when recording an Executive Council Appointment.',
        ]);

        $markVerified = $request->boolean('mark_verified', true);
        $recordAppointment = $request->boolean('record_appointment');
        $rawPassword = ! empty($validated['password']) ? $validated['password'] : Str::random(32);

        $result = DB::transaction(function () use ($request, $validated, $markVerified, $recordAppointment, $rawPassword) {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => $validated['email'],
                'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
                'password' => \Illuminate\Support\Facades\Hash::make($rawPassword),
                'is_active' => true,
            ]);

            if ($markVerified) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $user->syncRoles($validated['roles']);
            $user->forgetCachedPermissions();

            $appointment = null;
            if ($recordAppointment) {
                $appointment = ExecutiveAppointment::create([
                    'user_id' => $user->id,
                    'title' => trim((string) $validated['appointment_title']),
                    'appointed_at' => $validated['appointed_at'] ?? now()->toDateString(),
                    'can_endorse' => $user->can('applications.endorse'),
                    'is_active' => true,
                    'created_by' => $request->user()->id,
                ]);

                $this->audit->log('governance.executive_appointed', $appointment, null, [
                    'user_id' => $user->id,
                    'title' => $appointment->title,
                    'can_endorse' => $appointment->can_endorse,
                ], $request->user());
            }

            $this->audit->log('security.user_created_by_admin', $user, null, [
                'email' => $user->email,
                'roles' => $validated['roles'],
                'email_verified' => $markVerified,
                'appointment_recorded' => $appointment !== null,
            ], $request->user());

            return ['user' => $user, 'appointment' => $appointment];
        });

        /** @var User $createdUser */
        $createdUser = $result['user'];
        $notes = [];

        if ($sendResetLink) {
            try {
                $brokerStatus = \Illuminate\Support\Facades\Password::sendResetLink(['email' => $createdUser->email]);
                $notes[] = $brokerStatus === \Illuminate\Support\Facades\Password::RESET_LINK_SENT
                    ? 'password setup link emailed'
                    : 'password email status: '.__($brokerStatus);
            } catch (\Throwable $e) {
                $notes[] = 'account created, but password email failed to send (you can retry via Email Password Reset Link)';
            }
        } elseif (! $markVerified) {
            try {
                $createdUser->sendEmailVerificationNotification();
                $notes[] = 'verification email sent';
            } catch (\Throwable $e) {
                $notes[] = 'verification email could not be sent right now';
            }
        }

        if ($result['appointment']) {
            $notes[] = 'Executive Appointment recorded';
        }

        // Queue welcome in-portal & email notification (non-blocking via database queue)
        $roleLabels = collect($validated['roles'])->map(fn ($r) => ucwords(str_replace('_', ' ', $r)))->implode(', ');
        $createdUser->notify(new PortalEventNotification(
            'Welcome to the ABSID Portal',
            "Your ABSID official/user account has been registered with role(s): {$roleLabels}. Sign in to access your portal dashboard.",
            'Open Portal',
            route('login'),
            'account'
        ));

        $suffix = $notes !== [] ? ' ('.implode('; ', $notes).')' : '';

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Official/user account created for {$createdUser->name}{$suffix}.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $old = ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone];
        $new = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
        ];

        $user->update($new);

        $this->audit->log('security.user_profile_updated', $user, $old, $new, $request->user());

        return back()->with('success', "User profile updated for {$user->name}.");
    }

    public function verifyUserEmail(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        if ($user->hasVerifiedEmail()) {
            return back()->with('info', "{$user->name}'s email is already verified.");
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        $this->audit->log('security.user_email_manually_verified', $user, null, [
            'email' => $user->email,
        ], $request->user());

        return back()->with('success', "Email marked as verified for {$user->name}.");
    }

    public function sendUserPasswordResetLink(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        try {
            $status = \Illuminate\Support\Facades\Password::sendResetLink(['email' => $user->email]);
        } catch (\Throwable $e) {
            return back()->with('error', "Could not send password reset email to {$user->email}: {$e->getMessage()}");
        }

        $this->audit->log('security.user_password_reset_link_sent', $user, null, [
            'email' => $user->email,
            'broker_status' => $status,
        ], $request->user());

        if ($status === \Illuminate\Support\Facades\Password::RESET_LINK_SENT) {
            return back()->with('success', "Password reset link emailed to {$user->email}.");
        }

        return back()->with('warning', "Password reset email status for {$user->email}: ".__($status));
    }

    public function resetUserPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'To change your own password, please use Account & 2FA Security (/account/security).');
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->mixedCase()->numbers()],
        ]);

        $user->forceFill([
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        $this->audit->log('security.user_password_admin_reset', $user, null, [
            'target_user_id' => $user->id,
            'sessions_invalidated' => true,
        ], $request->user());

        return back()->with('success', "Password reset for {$user->name} and all existing sessions signed out.");
    }

    public function syncUserRoles(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        $validated = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $old = $user->getRoleNames()->all();
        $user->syncRoles($validated['roles'] ?? []);
        $user->forgetCachedPermissions();
        $user->refresh();

        // Enforce executive governance: revoking endorsement role immediately deactivates active ExecutiveAppointment records
        if (! $user->can('applications.endorse')) {
            $deactivatedCount = $user->executiveAppointments()
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'ended_at' => now()->toDateString(),
                ]);

            if ($deactivatedCount > 0) {
                $this->audit->log('governance.executive_appointments_auto_revoked', $user, null, [
                    'deactivated_count' => $deactivatedCount,
                    'reason' => 'Executive endorsement permission revoked during role sync.',
                ], $request->user());
            }
        }

        $this->audit->log('security.user_roles_updated', $user, ['roles' => $old], ['roles' => $validated['roles'] ?? []], $request->user());

        $newLabels = collect($validated['roles'] ?? [])->map(fn ($r) => ucwords(str_replace('_', ' ', $r)))->implode(', ') ?: 'None';
        $user->notify(new PortalEventNotification(
            'Account Roles Updated',
            "An administrator has updated your ABSID portal roles to: {$newLabels}.",
            'View Dashboard',
            $user->can('admin.access') ? route('admin.dashboard') : route('member.dashboard'),
            'security'
        ));

        return back()->with('success', "Roles updated for {$user->name}.");
    }

    public function storeExecutiveAppointment(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:120'],
            'appointed_at' => ['required', 'date'],
            'can_endorse' => ['nullable', 'boolean'],
        ]);

        $appt = ExecutiveAppointment::create([
            'user_id' => $validated['user_id'],
            'title' => $validated['title'],
            'appointed_at' => $validated['appointed_at'],
            'can_endorse' => $request->boolean('can_endorse', true),
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        $this->audit->log('governance.executive_appointed', $appt, null, $validated, $request->user());

        if ($appt->user) {
            $appt->user->notify(new PortalEventNotification(
                'Executive Council Appointment Recorded',
                "Your active Executive Council appointment as {$appt->title} has been recorded on the ABSID portal.",
                'Open Admin Portal',
                route('admin.dashboard'),
                'governance'
            ));
        }

        return back()->with('success', 'Active Executive Council appointment recorded.');
    }

    public function toggleExecutiveAppointment(Request $request, ExecutiveAppointment $appointment): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        $nextActive = ! $appointment->is_active;
        $appointment->update([
            'is_active' => $nextActive,
            'ended_at' => $nextActive ? null : now()->toDateString(),
        ]);

        $this->audit->log('governance.executive_appointment_toggled', $appointment, null, [
            'is_active' => $nextActive,
        ], $request->user());

        if ($appointment->user) {
            $appointment->user->notify(new PortalEventNotification(
                $nextActive ? 'Executive Appointment Reactivated' : 'Executive Appointment Deactivated',
                $nextActive
                    ? "Your Executive Council appointment as {$appointment->title} has been reactivated."
                    : "Your Executive Council appointment as {$appointment->title} has been marked ended.",
                'Open Portal',
                route('member.notifications.index'),
                'governance'
            ));
        }

        return back()->with('success', $nextActive ? 'Executive appointment reactivated.' : 'Executive appointment deactivated (endorsement authority revoked).');
    }

    public function toggleUserActive(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $nextActive = ! $user->is_active;
        $user->is_active = $nextActive;
        if (! $nextActive) {
            $user->setRememberToken(Str::random(60));
        }
        $user->save();

        if (! $nextActive && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        $this->audit->log('security.user_status_toggled', $user, null, ['is_active' => $user->is_active], $request->user());

        return back()->with('success', $user->is_active ? "User {$user->name} activated." : "User {$user->name} deactivated and active sessions invalidated.");
    }

    public function softDeleteUser(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot soft-delete your own account.');
        }

        if ($user->hasRole('super_admin')) {
            $otherSuperAdmins = User::role('super_admin')->where('id', '!=', $user->id)->where('is_active', true)->count();
            if ($otherSuperAdmins === 0) {
                return back()->with('error', 'Cannot soft-delete the last active Super Administrator account.');
            }
        }

        DB::transaction(function () use ($request, $user) {
            $user->is_active = false;
            $user->setRememberToken(Str::random(60));
            $user->save();

            $user->executiveAppointments()->where('is_active', true)->update([
                'is_active' => false,
                'ended_at' => now()->toDateString(),
            ]);

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            $user->delete();

            $this->audit->log('security.user_soft_deleted', $user, ['is_active' => true], [
                'email' => $user->email,
                'name' => $user->name,
                'deleted_at' => $user->deleted_at?->toIso8601String(),
            ], $request->user());
        });

        $superAdmins = User::role('super_admin')->where('id', '!=', $request->user()->id)->get();
        if ($superAdmins->isNotEmpty()) {
            Notification::send($superAdmins, new PortalEventNotification(
                'User Account Soft-Deleted',
                "{$request->user()->name} moved user account {$user->name} ({$user->email}) to Trash.",
                'Review Users',
                route('admin.users.index'),
                'security'
            ));
        }

        return redirect()->route('admin.users.index')->with('success', "User [{$user->name}] moved to Trash and sessions invalidated. You can restore the account anytime.");
    }

    public function restoreUser(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage_roles'), 403);

        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();
        $user->forceFill(['is_active' => true])->save();

        $this->audit->log('security.user_restored', $user, ['deleted' => true], [
            'email' => $user->email,
            'name' => $user->name,
            'is_active' => true,
        ], $request->user());

        $user->notify(new PortalEventNotification(
            'Account Restored',
            'Your ABSID portal account has been restored and reactivated by an administrator.',
            'Sign In',
            route('login'),
            'security'
        ));

        return redirect()->route('admin.users.index')->with('success', "User [{$user->name}] restored and reactivated.");
    }

    public function sendBroadcastNotification(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canAny(['users.manage_roles', 'cms.publish']), 403);

        $validated = $request->validate([
            'audience' => ['required', 'in:all_active_members,officials,category,all_users'],
            'category_id' => ['required_if:audience,category', 'nullable', 'integer', 'exists:membership_categories,id'],
            'title' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:2000'],
            'action_label' => ['nullable', 'string', 'max:60'],
            'action_url' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        $recipients = match ($validated['audience']) {
            'all_active_members' => User::where('is_active', true)
                ->whereHas('member', fn ($q) => $q->where('status', 'active'))
                ->get(),
            'officials' => User::where('is_active', true)
                ->permission('admin.access')
                ->get(),
            'category' => User::where('is_active', true)
                ->whereHas('member', fn ($q) => $q->where('status', 'active')->where('membership_category_id', $validated['category_id']))
                ->get(),
            'all_users' => User::where('is_active', true)->get(),
        };

        if ($recipients->isEmpty()) {
            return back()->with('warning', 'No active recipients matched the selected audience.');
        }

        $notification = new PortalEventNotification(
            trim($validated['title']),
            trim($validated['message']),
            ! empty($validated['action_label']) ? trim($validated['action_label']) : null,
            ! empty($validated['action_url']) ? trim($validated['action_url']) : null,
            'announcement'
        );

        Notification::send($recipients, $notification);

        $this->audit->log('notification.broadcast_sent', null, null, [
            'audience' => $validated['audience'],
            'category_id' => $validated['category_id'] ?? null,
            'recipient_count' => $recipients->count(),
            'title' => trim($validated['title']),
        ], $request->user());

        return back()->with('success', "Queued portal & email notification for {$recipients->count()} recipient(s).");
    }

    // --- SYSTEM SETTINGS ---
    public function settingsIndex(Request $request): View
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        return view('admin.governance.settings', [
            'settings' => SystemSetting::orderBy('group')->orderBy('key')->get()->keyBy('key'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $request->validate([
            'brand_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'reg_number_format' => ['required', 'string', 'max:64'],
        ]);

        try {
            $validatedRegFormat = RegistrationCompletionService::validateRegistrationFormat(
                (string) $request->input('reg_number_format', '')
            );
        } catch (WorkflowException $e) {
            return back()->withInput()->withErrors(['reg_number_format' => $e->getMessage()]);
        }

        if ($request->hasFile('brand_logo')) {
            $logoPath = $request->file('brand_logo')->store('branding', 'public');
            SystemSetting::setValue('brand_logo_path', $logoPath, 'branding', 'string', true, $request->user()->id);
        }

        $fields = [
            'hero_headline' => ['branding', 'string', true],
            'brand_primary_color' => ['branding', 'string', true],
            'brand_secondary_color' => ['branding', 'string', true],
            'brand_accent_color' => ['branding', 'string', true],
            'contact_address' => ['contact', 'string', true],
            'contact_email' => ['contact', 'string', true],
            'contact_phone' => ['contact', 'string', true],
            'contact_hours' => ['contact', 'string', true],
            'contact_approved' => ['contact', 'boolean', true],
            'reg_number_format' => ['governance', 'string', false],
            'electronic_endorsement_approved' => ['governance', 'boolean', false],
            'require_signatory_asset' => ['governance', 'boolean', false],
            'welfare_enabled' => ['governance', 'boolean', true],
            'bank_name' => ['governance', 'string', false],
            'bank_account_name' => ['governance', 'string', false],
            'bank_account_number' => ['governance', 'string', false],
            'bank_instructions' => ['governance', 'string', false],
        ];

        foreach ($fields as $key => [$group, $type, $isPublic]) {
            if ($key === 'reg_number_format') {
                $val = $validatedRegFormat;
            } else {
                $val = $type === 'boolean' ? $request->boolean($key) : (string) $request->input($key, '');
            }
            SystemSetting::setValue($key, $val, $group, $type, $isPublic, $request->user()->id);
        }

        if ($request->filled('org_vision')) {
            SystemSetting::setValue('org_vision', trim((string) $request->input('org_vision')), 'organization', 'string', true, $request->user()->id);
        }
        if ($request->filled('org_mission')) {
            SystemSetting::setValue('org_mission', trim((string) $request->input('org_mission')), 'organization', 'string', true, $request->user()->id);
        }
        if ($request->filled('org_objectives_text')) {
            $objectives = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $request->input('org_objectives_text')) ?: [])));
            if ($objectives !== []) {
                SystemSetting::setValue('org_objectives', $objectives, 'organization', 'json', true, $request->user()->id);
            }
        }

        $this->audit->log('settings.updated', null, null, ['updated_by' => $request->user()->id], $request->user());

        return back()->with('success', 'System settings updated.');
    }

    // --- IMMUTABLE AUDIT LOGS ---
    public function auditIndex(Request $request): View
    {
        abort_unless($request->user()->can('audit_logs.view'), 403);

        $query = $this->filteredAuditQuery($request);

        return view('admin.governance.audit', [
            'logs' => $query->latest('created_at')->paginate(25)->withQueryString(),
            'totalMatching' => (clone $query)->count(),
            'filters' => [
                'event' => (string) $request->query('event', ''),
                'category' => (string) $request->query('category', ''),
                'actor' => (string) $request->query('actor', ''),
                'date_from' => (string) $request->query('date_from', ''),
                'date_to' => (string) $request->query('date_to', ''),
            ],
        ]);
    }

    public function exportAuditCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('audit_logs.view'), 403);

        $rows = $this->filteredAuditQuery($request)->latest('created_at')->limit(5000)->get();

        $this->audit->log('audit.exported_csv', null, null, [
            'row_count' => $rows->count(),
            'filters' => $request->only(['event', 'category', 'actor', 'date_from', 'date_to']),
        ], $request->user());

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Timestamp (UTC)', 'Event', 'Actor', 'Entity Type', 'Entity ID', 'IP Address', 'Old Values', 'New Values']);
            foreach ($rows as $log) {
                fputcsv($out, [
                    $log->created_at?->toIso8601String(),
                    $log->event,
                    $log->actor_name,
                    $log->auditable_type ? class_basename($log->auditable_type) : '',
                    $log->auditable_id ?? '',
                    $log->ip_address ?: 'CLI',
                    $log->old_values ? json_encode($log->old_values) : '',
                    $log->new_values ? json_encode($log->new_values) : '',
                ]);
            }
            fclose($out);
        }, 'absid-audit-logs-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function filteredAuditQuery(Request $request): Builder
    {
        $event = trim((string) $request->query('event', ''));
        $category = trim((string) $request->query('category', ''));
        $actor = trim((string) $request->query('actor', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        return AuditLog::query()
            ->with('actor')
            ->when($event !== '', fn ($q) => $q->where('event', 'like', "%{$event}%"))
            ->when($category !== '', fn ($q) => $q->where('event', 'like', "{$category}.%"))
            ->when($actor !== '', fn ($q) => $q->where(function ($sub) use ($actor) {
                $sub->where('actor_name', 'like', "%{$actor}%")
                    ->orWhereHas('actor', fn ($u) => $u->withTrashed()->where('email', 'like', "%{$actor}%"));
            }))
            ->when($dateFrom !== '', fn ($q) => $q->where('created_at', '>=', Carbon::parse($dateFrom, 'Africa/Lagos')->startOfDay()->utc()))
            ->when($dateTo !== '', fn ($q) => $q->where('created_at', '<=', Carbon::parse($dateTo, 'Africa/Lagos')->endOfDay()->utc()));
    }
}
