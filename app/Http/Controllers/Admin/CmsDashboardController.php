<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Faq;
use App\Models\MediaItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\TechnicalResource;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CmsDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->canAny(['cms.manage','cms.dashboard.view']), 403);

        $pages = Page::groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status');
        $posts = Post::groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status');
        $stats = [
            'Pages' => $pages->sum(),
            'Published pages' => Page::unexpired()->where('status','published')->where(fn ($q)=>$q->whereNull('published_at')->orWhere('published_at','<=',now()))->count(),
            'Draft pages' => $pages->get('draft', 0),
            'Archived pages' => $pages->get('archived', 0),
            'Articles' => $posts->sum(),
            'Scheduled articles' => $posts->get('scheduled', 0),
            'Awaiting approval' => $pages->get('pending_approval', 0) + $posts->get('pending_review', 0),
            'Media assets' => MediaItem::count(),
            'FAQs' => Faq::count(),
        ];
        if ($user->canAny(['resources.manage', 'resources.approve_safety'])) {
            $stats['Overdue reviews'] = TechnicalResource::released()->where('next_review', '<', now('Africa/Lagos')->toDateString())->count();
            $stats['Technical resources'] = TechnicalResource::count();
            $stats['Awaiting technical review'] = TechnicalResource::where('review_status', 'pending_review')->count();
        }

        $lists = [];
        foreach (['pages' => Page::class, 'posts' => Post::class] as $type => $model) {
            $lists['Recently edited'][$type] = $model::latest('updated_at')->limit(5)->get();
            $lists['Editorial review'][$type] = $model::whereIn('status', ['pending_approval', 'pending_review'])->oldest('updated_at')->limit(5)->get();
            $lists['Scheduled'][$type] = $model::where('status', 'scheduled')->orderBy('published_at')->limit(5)->get();
        }
        $events = $user->can('audit_logs.view')
            ? AuditLog::where('event', 'like', 'cms.%')->latest()->limit(6)->get(['event', 'created_at'])
            : collect();

        return view('admin.operations.overview', compact('stats', 'lists', 'events'));
    }
}
