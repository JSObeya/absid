<?php

namespace App\Services;

use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Services\Security\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ContentRevisionService
{
    public const TYPES = ['pages' => Page::class, 'posts' => Post::class, 'faqs' => Faq::class];

    public function history(string $kind, int $id)
    {
        return DB::table('content_revisions')->where(['kind' => $kind, 'item_id' => $id]);
    }

    public function record(Model $item): void
    {
        $kind = array_search(get_class($item), self::TYPES, true);
        $history = $this->history($kind, $item->id);
        $version = (int) $history->max('version') + 1;
        $action = request()->route('operation') ?? request()->route()?->getName() ?? 'system';
        $history->insert([
            'kind' => $kind, 'item_id' => $item->id, 'version' => $version,
            'actor_id' => request()->route() ? request()->user()?->id : null, 'action' => $action,
            'comment' => mb_substr(request()->string('comment')->toString(), 0, 2000),
            'before' => $item->wasRecentlyCreated ? null : json_encode($item->getRawOriginal(), JSON_THROW_ON_ERROR),
            'after' => json_encode($item->getAttributes(), JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
        // Seeders have no web actor. Avoid resolving a session guard during bootstrap.
        if (! request()->route() && $item->wasRecentlyCreated) {
            return;
        }
        app(AuditLogService::class)->log('cms.revision', $item, null, compact('version', 'action'));
    }

    public function publishDue(): void
    {
        foreach ([Page::class, Post::class] as $model) {
            $model::where('status', 'scheduled')->whereNotNull('approved_by')
                ->where('published_at', '<=', now())->eachById(function ($item) use ($model) {
                    DB::transaction(function () use ($model, $item) {
                        $model::unexpired()->lockForUpdate()->whereKey($item->id)->where('status', 'scheduled')
                            ->whereNotNull('approved_by')->where('published_at', '<=', now())
                            ->first()?->update(['status' => 'published']);
                    });
                });
        }
    }
}
