<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\MembershipStatus;
use App\Http\Controllers\Admin\SiteLayoutController;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ContactEnquiry;
use App\Models\DirectoryListing;
use App\Models\EventRegistration;
use App\Models\ExecutiveAppointment;
use App\Models\Faq;
use App\Models\MediaItem;
use App\Models\Member;
use App\Models\MembershipCategory;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\ProfessionalSpecialization;
use App\Models\ResourceCategory;
use App\Models\SystemSetting;
use App\Models\TechnicalResource;
use App\Models\TrainingProgramme;
use App\Models\User;
use App\Notifications\ContactEnquiryAlertNotification;
use App\Notifications\PortalEventNotification;
use App\Services\Analytics\DashboardAnalyticsService;
use App\Services\Document\CertificateService;
use App\Services\Finance\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicSiteController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analytics,
        private readonly CertificateService $certificateService,
        private readonly InvoiceService $invoiceService
    ) {}

    public function home(): View
    {
        return view('public.home', [
            'cmsPage' => Page::publishedBySlug('home'),
            'publicNotices' => \App\Models\Announcement::visibleTo()->limit(4)->get(),
            'siteLayout' => SiteLayoutController::layout(),
            'vision' => SystemSetting::getValue('org_vision'),
            'mission' => SystemSetting::getValue('org_mission'),
            'objectives' => SystemSetting::getValue('org_objectives', []),
            'heroHeadline' => SystemSetting::getValue('hero_headline', 'Powering a Sustainable Future Through Professional Excellence.'),
            'categories' => MembershipCategory::with('activeFeeSchedule')->where('is_active', true)->orderBy('sort_order')->get(),
            'verifiedStats' => $this->analytics->getPublicVerifiedStats(),
            'upcomingEvents' => TrainingProgramme::where('status', 'published')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(3)->get(),
            'latestPosts' => Post::published()->orderByDesc('is_featured')->latest('published_at')->limit(3)->get(),
            'featuredResources' => TechnicalResource::with('category')->where('access_level', 'public')->released()->latest('published_at')->limit(3)->get(),
            'featuredListings' => DirectoryListing::with(['member.category', 'member.specializations'])
                ->where('consent_given', true)
                ->where('approval_status', 'approved')
                ->where('is_featured', true)
                ->whereHas('member', fn ($q) => $q->where('status', MembershipStatus::Active->value))
                ->limit(3)->get(),
            'partners' => Partner::publiclyApproved()->orderBy('name')->limit(6)->get(),
            'faqs' => Faq::whereNull('archived_at')->where('is_published', true)->orderBy('sort_order')->limit(5)->get(),
        ]);
    }

    public function about(): View
    {
        return view('public.about', [
            'cmsPage' => Page::publishedBySlug('about'),
            'vision' => SystemSetting::getValue('org_vision'),
            'mission' => SystemSetting::getValue('org_mission'),
            'objectives' => SystemSetting::getValue('org_objectives', []),
            'executives' => ExecutiveAppointment::with('user:id,name')->whereNotNull('profile_approved_by')
                ->whereDate('appointed_at','<=',today())->where(fn ($q)=>$q->whereNull('ended_at')->orWhereDate('ended_at','>=',today()))
                ->where('is_active', true)
                ->orderBy('appointed_at')
                ->get(),
            'governancePages' => Page::unexpired()->whereIn('slug', ['code-of-conduct', 'privacy-policy', 'terms-of-use','constitution','governance-policies','official-resolutions','organizational-structure'])
                ->where('status', 'published')->where(fn ($q)=>$q->whereNull('published_at')->orWhere('published_at','<=',now()))->get(),
        ]);
    }

    public function membership(Request $request): View
    {
        $trackedApplication = null;
        $trackThrottled = false;
        $trackRef = trim((string) $request->query('track', ''));
        if ($trackRef !== '') {
            $rateKey = 'membership-track:'.($request->ip() ?: 'unknown');
            if (RateLimiter::tooManyAttempts($rateKey, 15)) {
                $trackThrottled = true;
            } else {
                RateLimiter::hit($rateKey, 60);
                $trackedApplication = Application::with('category')
                    ->where('reference', strtoupper($trackRef))
                    ->first();
            }
        }

        return view('public.membership', [
            'cmsPage' => Page::publishedBySlug('membership'),
            'categories' => MembershipCategory::with('activeFeeSchedule')->where('is_active', true)->orderBy('sort_order')->get(),
            'faqs' => Faq::whereNull('archived_at')->where('is_published', true)->where('category', 'membership')->orderBy('sort_order')->get(),
            'trackRef' => $trackRef,
            'trackedApplication' => $trackedApplication,
            'trackThrottled' => $trackThrottled,
            'bankDetails' => [
                'bank_name' => (string) SystemSetting::getValue('bank_name', ''),
                'account_name' => (string) SystemSetting::getValue('bank_account_name', ''),
                'account_number' => (string) SystemSetting::getValue('bank_account_number', ''),
                'instructions' => (string) SystemSetting::getValue('bank_instructions', ''),
            ],
        ]);
    }

    public function applyRedirect(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('member.application.form');
        }

        return redirect()->route('register');
    }

    public function downloadBlankApplicationForm()
    {
        return $this->certificateService
            ->generateMembershipApplicationFormPdf(null)
            ->download('ABSID-Membership-Application-Form.pdf');
    }

    public function directory(Request $request): View
    {
        $query = DirectoryListing::with(['member.category', 'member.specializations'])
            ->where('consent_given', true)
            ->where('approval_status', 'approved')
            ->whereHas('member', fn ($q) => $q->where('status', MembershipStatus::Active->value));

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('business_name', 'like', "%{$search}%")
                    ->orWhere('services_offered', 'like', "%{$search}%")
                    ->orWhere('bio', 'like', "%{$search}%")
                    ->orWhereHas('member', fn ($mq) => $mq->where('display_name', 'like', "%{$search}%"));
            });
        }

        if ($category = $request->query('category')) {
            $query->whereHas('member.category', fn ($q) => $q->where('slug', $category));
        }

        if ($spec = $request->query('specialization')) {
            $query->whereHas('member.specializations', fn ($q) => $q->where('slug', $spec));
        }

        if ($state = trim((string) $request->query('state', ''))) {
            $query->where('state', 'like', "%{$state}%");
        }

        if ($lga = trim((string) $request->query('lga', ''))) {
            $query->where('lga', 'like', "%{$lga}%");
        }

        return view('public.directory', [
            'cmsPage' => Page::publishedBySlug('directory'),
            'listings' => $query->latest('approved_at')->paginate(12)->withQueryString(),
            'categories' => MembershipCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'specializations' => ProfessionalSpecialization::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function directoryShow(Member $member): View
    {
        $listing = $member->directoryListing()->with(['member.category', 'member.specializations'])->first();
        abort_unless($listing && $listing->isPubliclyVisible(), 404);

        return view('public.directory-show', [
            'member' => $member,
            'listing' => $listing,
        ]);
    }

    public function directoryEnquiry(Request $request, Member $member): RedirectResponse
    {
        $listing = $member->directoryListing;
        abort_unless($listing && $listing->isPubliclyVisible(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $enquiry = ContactEnquiry::create([
            ...$validated,
            'target_member_id' => $member->id,
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        if ($member->user && $member->user->is_active) {
            $phoneNote = ! empty($enquiry->phone) ? " | Phone: {$enquiry->phone}" : '';
            $member->user->notify(new PortalEventNotification(
                'New Directory Enquiry: '.$enquiry->subject,
                "From {$enquiry->name} ({$enquiry->email}{$phoneNote}): ".Str::limit($enquiry->message, 280),
                'View Notifications',
                route('member.notifications.index'),
                'enquiry'
            ));
        }

        return back()->with('success', 'Your enquiry has been logged and forwarded to the listed ABSID member.');
    }

    public function verifyIndex(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $result = $query !== '' ? $this->certificateService->verifyPublic($query) : null;

        return view('public.verify', [
            'cmsPage' => Page::publishedBySlug('verify'),
            'query' => $query,
            'result' => $result,
            'searched' => $query !== '',
        ]);
    }

    public function verifyToken(string $token): View
    {
        $result = $this->certificateService->verifyPublic($token);

        return view('public.verify', [
            'cmsPage' => Page::publishedBySlug('verify'),
            'query' => $token,
            'result' => $result,
            'searched' => true,
        ]);
    }

    public function trainingIndex(Request $request): View
    {
        $programmes = TrainingProgramme::where('status', 'published')
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return view('public.training', [
            'cmsPage' => Page::publishedBySlug('training'),
            'programmes' => $programmes,
        ]);
    }

    public function trainingShow(string $slug): View
    {
        $programme = TrainingProgramme::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return view('public.training-show', [
            'programme' => $programme,
            'activeCount' => $programme->activeRegistrationsCount(),
        ]);
    }

    public function trainingRegister(Request $request, TrainingProgramme $programme): RedirectResponse
    {
        abort_unless($programme->status === 'published', 404);

        if ($programme->members_only && (! $request->user() || ! $request->user()->isActiveMember())) {
            return back()->with('error', 'This training programme is restricted to active registered ABSID members.');
        }

        $validated = $request->validate([
            'participant_name' => ['required', 'string', 'max:150'],
            'participant_email' => ['required', 'email', 'max:150'],
            'participant_phone' => ['nullable', 'string', 'max:40'],
        ]);

        $email = strtolower(trim($validated['participant_email']));
        if ($programme->registrations()->where('participant_email', $email)->exists()) {
            return back()->with('warning', 'This email address is already registered for this programme.');
        }

        $status = $programme->isFull() ? 'waitlisted' : 'registered';

        $registration = EventRegistration::create([
            'training_programme_id' => $programme->id,
            'user_id' => $request->user()?->id,
            'member_id' => $request->user()?->member?->id,
            'participant_name' => trim($validated['participant_name']),
            'participant_email' => $email,
            'participant_phone' => $validated['participant_phone'] ?? null,
            'status' => $status,
        ]);

        if ($programme->is_paid && $programme->fee_kobo > 0 && $request->user() && $status === 'registered') {
            $this->invoiceService->createTrainingFeeInvoice($programme, $registration, $request->user());

            return redirect()->route('member.invoices.index')
                ->with('success', 'Registered for the paid training programme! Please settle your training invoice below.');
        }

        return back()->with('success', $status === 'waitlisted'
            ? 'Capacity has been reached; you have been added to the waiting list.'
            : 'You have been registered for this programme successfully.');
    }

    public function resourcesIndex(Request $request): View
    {
        $isMember = $request->user()?->isActiveMember() ?? false;

        $request->validate(['q' => 'nullable|string|max:180', 'category' => 'nullable|string|max:120', 'type'=>'nullable|in:'.implode(',',TechnicalResource::TYPES),'from'=>'nullable|date_format:Y-m-d','collection' => 'nullable|in:saved,downloads,safety']);
        $collection = $request->query('collection');
        $resources = TechnicalResource::with('category')
            ->when($request->filled('type'),fn ($q)=>$q->where('resource_type',$request->query('type')))
            ->when($request->filled('from'),fn ($q)=>$q->where('published_at','>=',$request->date('from','Y-m-d','Africa/Lagos')->startOfDay()->utc()))
            ->when($collection === 'safety', fn ($q) => $q->where('is_safety_critical', true))
            ->when($isMember && in_array($collection, ['saved', 'downloads'], true), function ($query) use ($collection, $request) {
                $table = $collection === 'saved' ? 'resource_bookmarks' : 'resource_downloads';
                $query->whereIn('id', DB::table($table)->where('user_id', $request->user()->id)->select('resource_id'));
            })
            ->released()
            ->when(! $isMember, fn ($q) => $q->where('access_level', 'public'))
            ->when($request->query('category'), fn ($q, $slug) => $q->whereHas('category', fn ($cq) => $cq->where('slug', $slug)))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($sq) => $sq->where('title', 'like', "%{$s}%")->orWhere('summary', 'like', "%{$s}%")->orWhere('tags','like',"%{$s}%")->orWhere('author_name','like',"%{$s}%")->orWhere('equipment','like',"%{$s}%")))
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('public.resources', [
            'cmsPage' => Page::publishedBySlug('resources'),
            'resources' => $resources,
            'categories' => ResourceCategory::orderBy('sort_order')->get(),
            'isMember' => $isMember,
        ]);
    }

    public function resourceShow(Request $request, string $slug): View
    {
        $resource = TechnicalResource::with('category')
            ->where('slug', $slug)
            ->released()
            ->firstOrFail();

        if ($resource->access_level === 'members_only' && ! ($request->user()?->isActiveMember() || $request->user()?->can('resources.manage'))) {
            abort(403, 'This technical resource is available exclusively to active registered ABSID members.');
        }

        return view('public.resource-show', ['resource' => $resource]);
    }

    public function resourceDownload(Request $request, string $slug): StreamedResponse
    {
        $resource = TechnicalResource::where('slug', $slug)->firstOrFail();
        $user = $request->user();
        $canManage = $user?->can('resources.manage') || $user?->can('resources.approve_safety');

        // Enforce technical approval before public/member download
        abort_unless(in_array($resource->access_level, ['public', 'members_only'], true), 403);
        $isApprovedAndPublished = $resource->isPublished();
        if (! $isApprovedAndPublished && ! $canManage) {
            abort(403, 'This technical resource has not been approved for download.');
        }

        // Enforce members-only active membership authorization
        if ($resource->access_level === 'members_only' && ! ($user?->isActiveMember() || $canManage)) {
            abort(403, 'This technical resource download is restricted to active registered ABSID members.');
        }

        $label=null;
        if ($request->has('support')) {
            $request->validate(['support'=>'required|integer|between:0,4','version'=>'required|integer']);
            abort_unless($request->integer('version')===$resource->version,404);
            $attachment=$resource->attachments[$request->integer('support')] ?? abort(404);
            $resource->file_path=$attachment['path'];
            $label=$attachment['label'];
        }
        if (empty($resource->file_path)) {
            abort(404, 'No downloadable document is attached to this technical resource.');
        }

        // Only serve files from the dedicated private upload directory.
        if (! preg_match('~\Atechnical-resources/[a-zA-Z0-9_-]+\.pdf\z~i', $resource->file_path)
            || ! Storage::disk('private')->exists($resource->file_path)) {
            abort(404);
        }

        $safeName = (Str::slug($label ?? $resource->title) ?: 'absid-technical-resource').'.pdf';
        $headers = [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($resource->access_level === 'members_only' || ! $isApprovedAndPublished) {
            $headers['Cache-Control'] = 'private, no-store, max-age=0';
        }

        if ($isApprovedAndPublished && ! $request->isMethod('HEAD')) {
            DB::table('resource_downloads')->insert([
                'resource_id' => $resource->id, 'user_id' => $user?->id, 'version' => $resource->version, 'created_at' => now(),
            ]);
        }

        return Storage::disk('private')->download($resource->file_path, $safeName, $headers);
    }

    public function newsIndex(Request $request): View
    {
        $request->validate(['author' => 'nullable|string|max:120', 'category' => 'nullable|string|max:50', 'q' => 'nullable|string|max:180']);
        $posts = Post::published()
            ->when($request->filled('author'), fn ($q) => $q->whereHas('author', fn ($aq) => $aq->where('name', 'like', '%'.$request->string('author')->toString().'%')))
            ->when($request->query('category'), fn ($q, $cat) => $q->where('category', $cat))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($search) => $search->where('title', 'like', "%{$s}%")->orWhere('tags', 'like', "%{$s}%")->orWhere('excerpt', 'like', "%{$s}%")))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('public.news', [
            'cmsPage' => Page::publishedBySlug('news'),
            'posts' => $posts,
        ]);
    }

    public function newsShow(string $slug): View|RedirectResponse
    {
        $postId=DB::table('post_aliases')->where('slug',$slug)->value('post_id');
        if ($postId) {
            $target=Post::published()->findOrFail($postId);
            abort_if($target->slug===$slug,404);
            return redirect()->route('news.show',$target->slug,301);
        }
        $post = Post::published()->with('author')->where('slug', $slug)->firstOrFail();

        return view('public.news-show', ['post' => $post]);
    }

    public function noticeFile(Request $request,int $id)
    {
        $notice=\App\Models\Announcement::visibleTo($request->user())->findOrFail($id);
        abort_unless(preg_match('~\Anotice-files/[a-f0-9-]+\.pdf\z~i',$notice->attachment??'')
            && Storage::disk('private')->exists($notice->attachment),404);
        return Storage::disk('private')->download($notice->attachment,'notice-'.$id.'.pdf',[
            'Content-Type'=>'application/pdf','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store',
        ]);
    }

    public function gallery(): View
    {
        return view('public.gallery', [
            'cmsPage' => Page::publishedBySlug('gallery'),
            'albums'=>DB::table('gallery_albums')->where('published',true)->orderBy('name')->get(),
            'items' => MediaItem::inGallery()->when(request()->filled('collection'),fn ($q)=>$q->where('gallery_album_id',request()->integer('collection')))
                ->where(fn ($q) => $q->whereNull('mime')->orWhere('mime', 'like', 'image/%'))
                ->when(request()->filled('album'), fn ($q) => $q->where('album', request()->string('album')->toString()))
                ->orderBy('position')->latest()->paginate(12)->withQueryString(),
        ]);
    }

    public function partners(): View
    {
        return view('public.partners', [
            'cmsPage' => Page::publishedBySlug('partners'),
            'partners' => Partner::publiclyApproved()->orderBy('category')->orderBy('name')->get(),
        ]);
    }

    public function welfareInfo(): View
    {
        return view('public.welfare', [
            'cmsPage' => Page::publishedBySlug('welfare'),
            'welfareEnabled' => (bool) SystemSetting::getValue('welfare_enabled', false),
        ]);
    }

    public function contactShow(): View
    {
        return view('public.contact', [
            'cmsPage' => Page::publishedBySlug('contact'),
        ]);
    }

    public function contactStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $enquiry = ContactEnquiry::create([
            ...$validated,
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        // Notify active Secretariat / CMS officials in-portal (bell + email)
        $officials = User::where('is_active', true)->permission('cms.manage')->get();
        if ($officials->isNotEmpty()) {
            $phoneNote = ! empty($enquiry->phone) ? " | Phone: {$enquiry->phone}" : '';
            Notification::send($officials, new PortalEventNotification(
                'New Contact Enquiry: '.$enquiry->subject,
                "From {$enquiry->name} ({$enquiry->email}{$phoneNote}): ".Str::limit($enquiry->message, 280),
                'View in Enquiries',
                route('admin.cms.index').'#enquiries',
                'enquiry'
            ));
        }

        // Forward full enquiry with Reply-To directly to configured Secretariat email (unless already notified as an official)
        $secretariatEmail = strtolower(trim((string) SystemSetting::getValue('contact_email', '')));
        $officialEmails = $officials->pluck('email')->map(fn ($e) => strtolower(trim((string) $e)))->all();
        if ($secretariatEmail !== '' && filter_var($secretariatEmail, FILTER_VALIDATE_EMAIL) && ! in_array($secretariatEmail, $officialEmails, true)) {
            Notification::route('mail', $secretariatEmail)
                ->notify(new ContactEnquiryAlertNotification($enquiry));
        }

        return back()->with('success', 'Thank you for contacting ABSID. Your enquiry has been received.');
    }

    public function pageShow(string $slug): View|RedirectResponse
    {
        if (array_key_exists($slug, Page::SITE_PAGE_ROUTES)) {
            return redirect()->route(Page::SITE_PAGE_ROUTES[$slug], [], 301);
        }

        $id = DB::table('page_aliases')->where('slug', $slug)->value('page_id');
        if ($id) {
            $target = Page::findOrFail($id);
            abort_unless($target->isPublished() && $target->slug !== $slug, 404);

            return redirect()->route('page.show', $target->slug, 301);
        }
        $page = Page::unexpired()->where('slug', $slug)
            ->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->firstOrFail();

        return view('public.page', ['page' => $page]);
    }

    public function sitemap(): Response
    {
        $staticUrls = [
            route('home'), route('about'), route('membership.info'),
            route('directory.index'), route('verify.index'), route('training.index'),
            route('resources.index'), route('news.index'), route('gallery.index'),
            route('partners.index'), route('welfare.public'), route('contact.show'),
        ];

        $pages = Page::unexpired()
            ->whereNotIn('slug', array_keys(Page::SITE_PAGE_ROUTES))
            ->where('status', 'published')
            ->where('indexable', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->pluck('slug')
            ->map(fn ($s) => route('page.show', $s))
            ->all();
        $posts = Post::published()->where('indexable', true)->pluck('slug')->map(fn ($s) => route('news.show', $s))->all();

        $resources = TechnicalResource::released()->where('access_level', 'public')->pluck('slug')->map(fn ($slug) => route('resources.show', $slug))->all();
        $xml = view('public.sitemap', ['urls' => array_merge($staticUrls, $pages, $posts, $resources)])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
