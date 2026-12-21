<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaItem;
use App\Services\ContentRevisionService;
use App\Services\Security\HtmlSanitizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EditorialController extends Controller
{
    public function __construct(private ContentRevisionService $revisions) {}

    public function history(Request $request, string $kind, int $id)
    {
        abort_unless($request->user()->canAny(['cms.manage','cms.revisions.view']), 403);
        $model = ContentRevisionService::TYPES[$kind] ?? abort(404);
        $item = $model::findOrFail($id);
        $images = MediaItem::where('is_published', true)->whereNull('archived_at')
            ->where('mime', 'like', 'image/%')->orderBy('title')->pluck('title', 'id');
        $versions = $this->revisions->history($kind, $id)->orderByDesc('version')->paginate(10);

        return response()->view('admin.operations.history', compact('item', 'kind', 'versions', 'images'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function change(Request $request, string $kind, int $id, string $operation)
    {
        $actor = $request->user();
        abort_unless($actor->can('cms.manage') || ($actor->can('cms.revisions.view') && match ($operation) {
            'seo' => $actor->can('cms.seo.manage'),
            'restore' => $actor->can('cms.revisions.restore'),
            default => false,
        }),403);
        $model = ContentRevisionService::TYPES[$kind] ?? abort(404);
        $request->validate(['comment' => ['nullable', 'string', 'max:2000']]);
        DB::transaction(function () use ($actor, $model, $request, $id, $kind, $operation) {
            $item = $model::lockForUpdate()->findOrFail($id);
            if ($operation === 'restore') {
                abort_unless($actor->can('cms.publish'), 403);
                $row = $this->revisions->history($kind, $id)->where('version', $request->integer('version'))->first();
                abort_unless($row, 404);
                $snapshot = json_decode($row->after, true, flags: JSON_THROW_ON_ERROR);
                if ($kind === 'faqs') {
                    $item->fill($snapshot)->update(['is_published' => false]);
                } else {
                    unset($snapshot['slug'], $snapshot['is_system_page'], $snapshot['created_by'], $snapshot['author_id']);
                    $snapshot['body'] = app(HtmlSanitizerService::class)->sanitize($snapshot['body']);
                    $item->fill($snapshot)->update(['status' => 'draft', 'approved_by' => null, 'published_at' => null]);
                }

                return;
            }
            abort_if($kind === 'faqs', 404);
            if ($operation === 'seo') {
                abort_unless($actor->can('cms.publish'), 403);
                $input = $request->validate([
                    'meta_title' => 'nullable|string|max:180',
                    'meta_description' => 'nullable|string|max:320',
                    'social_image_id' => 'nullable|integer',
                    'indexable' => 'nullable|boolean',
                ]);
                if (! empty($input['social_image_id'])) {
                    MediaItem::where('is_published', true)->whereNull('archived_at')
                        ->where('mime', 'like', 'image/%')->findOrFail($input['social_image_id']);
                }
                $input['indexable'] = $request->boolean('indexable');
                $item->update($input);

                return;
            }
            if ($operation === 'duplicate') {
                $copy = $item->replicate();
                $copy->slug = Str::limit($item->slug, 150, '').'-'.Str::lower(Str::random(10));
                $copy->title = Str::limit($item->title, 165, '').' (copy)';
                if ($kind === 'pages') {
                    $copy->is_system_page = false;
                    $copy->scheduled_at = null;
                    $copy->created_by = $actor->id;
                } else {
                    $copy->author_id = $actor->id;
                }
                $copy->fill(['status' => 'draft', 'published_at' => null, 'approved_by' => null])->save();

                return;
            }
            $pending = $kind === 'pages' ? 'pending_approval' : 'pending_review';
            if ($operation !== 'submit') {
                abort_unless($actor->can('cms.publish'), 403);
            }
            [$from, $to] = match ($operation) {
                'submit' => [['draft', 'changes_requested'], $pending],
                'approve' => [[$pending], 'approved'],
                'correct' => [[$pending], 'changes_requested'],
                'schedule' => [['approved'], 'scheduled'],
                'reopen' => [['archived', 'scheduled', 'approved'], 'draft'],
                default => abort(404),
            };
            abort_unless(in_array($item->status, $from, true), 409);
            if ($operation === 'correct') {
                $request->validate(['comment' => 'required|string|max:2000']);
            }
            $date = null;
            if ($operation === 'schedule') {
                $request->validate(['date' => 'required|date_format:Y-m-d\TH:i']);
                $date = Carbon::parse($request->input('date'), 'Africa/Lagos')->utc();
                abort_unless($date->isFuture(), 422, 'Choose a future time.');
            }
            $item->update([
                'status' => $to, 'published_at' => $date,
                'approved_by' => $operation === 'approve' ? $actor->id : ($date ? $item->approved_by : null),
            ]);
        });

        return back()->with('success', 'Content updated.');
    }
}
