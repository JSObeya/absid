<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\SystemSetting;
use App\Services\Security\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MediaLibraryController extends Controller
{
    public const RULES = ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'extensions:jpg,jpeg,png,webp,pdf', 'max:4096'];

    public function index(Request $request)
    {
        $q = trim($request->string('q'));
        $items = MediaItem::when($q !== '', fn ($query) => $query->where('title', 'like', "%$q%")->orWhere('album', 'like', "%$q%"))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.operations.media', compact('items', 'q'));
    }

    public function album(Request $request, AuditLogService $audit)
    {
        abort_unless($request->user()->can('cms.publish'),403);
        $data=$request->validate(['name'=>'required|string|max:100','id'=>'nullable|integer','cover_id'=>'nullable|integer','published'=>'nullable|boolean']);
        DB::transaction(function () use ($request,$data,$audit) {
            $id=$request->integer('id');
            $albums=DB::table('gallery_albums');
            if ($id) abort_unless((clone $albums)->where('id',$id)->lockForUpdate()->first(),404);
            if ((clone $albums)->where('name',$data['name'])->where('id','!=',$id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['name'=>'Album already exists.']);
            }
            if (!empty($data['cover_id'])) {
                MediaItem::where('gallery_album_id',$id)->whereNull('archived_at')->where('mime','like','image/%')
                    ->where('is_published',true)->lockForUpdate()->findOrFail($data['cover_id']);
            }
            $values=['name'=>$data['name'],'cover_id'=>$data['cover_id']??null,'published'=>$request->boolean('published'),'updated_at'=>now()];
            if ($id) $albums->where('id',$id)->update($values);
            else $id=$albums->insertGetId($values+['created_at'=>now()]);
            $audit->log('cms.album_saved',null,null,['album_id'=>$id,'published'=>$values['published']]);
        });
        return back()->with('success','Album saved.');
    }

    public function file(Request $request, MediaItem $media)
    {
        abort_unless(($media->is_published && ! $media->archived_at)
            || ($request->user()?->can('admin.access') && $request->user()->canAny(['cms.manage', 'cms.media.manage'])), 404);
        $path = $media->file_path;
        abort_unless(preg_match('~\Agallery/[a-zA-Z0-9_-]+\.(pdf|jpe?g|png|webp)\z~i', $path), 404);
        $disk = Storage::disk('private');
        if (! $disk->exists($path) && ! $media->mime) {
            $disk = Storage::disk('public');
        }
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        if (! $disk->exists($path) && str_starts_with($path, 'gallery/') && is_file(public_path('images/'.$path))) {
            return response()->file(public_path('images/'.$path), $headers);
        }
        abort_unless($disk->exists($path), 404);
        if (in_array($request->query('width'),['360','1080'],true) && str_starts_with($media->mime??'','image/')) {
            $variant=$path.'.'.$request->query('width').'.webp';
            if ($disk->exists($variant)) $path=$variant;
        }

        return $media->mime === 'application/pdf'
            ? $disk->download($path, 'document-'.$media->id.'.pdf', $headers)
            : $disk->response($path, null, $headers);
    }

    public function change(Request $request, MediaItem $media, AuditLogService $audit)
    {
        $data = $request->validate([
            'gallery_album_id'=>'nullable|integer|exists:gallery_albums,id',
            'clearance'=>'nullable|string|max:255',
            'operation' => 'required|in:edit,publish,archive,delete,replace',
            'title' => 'required_if:operation,edit|string|max:180',
            'alt_text' => 'required_if:operation,edit|string|max:255',
            'caption' => 'nullable|string|max:500', 'source' => 'nullable|string|max:255',
            'position' => 'integer|between:0,99999', 'album' => 'nullable|string|max:100',
            'image' => ['required_if:operation,replace', ...self::RULES],
        ]);
        $action = $data['operation'];
        DB::transaction(function () use ($media, $action, $request, $data, $audit) {
            $item = MediaItem::lockForUpdate()->findOrFail($media->id);
            abort_if(($item->is_published || $action !== 'edit') && ! $request->user()->can('cms.publish'), 403);
            if ($action==='publish' && !$item->clearance) abort(409,'Record clearance before publication.');
            if ($action==='edit' && $item->is_published && !$request->filled('clearance')) abort(409,'Keep the publication clearance.');
            if (in_array($action,['delete','replace','archive']) || ($action==='edit' && $request->has('gallery_album_id') && $request->integer('gallery_album_id')!=(int)$item->gallery_album_id)) {
                abort_if(DB::table('executive_appointments')->where('portrait_id',$item->id)->exists(),409,'Remove the portrait reference first.');
                abort_if(DB::table('gallery_albums')->where('cover_id',$item->id)->exists(),409,'Change the cover first.');
            }
            if (in_array($action, ['delete', 'replace', 'archive'], true)) {
                foreach (['site_layout_live', 'site_layout_draft'] as $key) {
                    $layout = SystemSetting::getValue($key, []);
                    abort_if(collect($layout['banners'] ?? [])->contains('image',$item->id),409,'Remove the campaign image first.');
                    abort_if((int) data_get($layout, 'hero.image') === $item->id, 409, 'Remove the banner reference first.');
                }
                abort_if(DB::table('technical_resources')->where('body','like','%/media/files/'.$item->id.'%')->exists(),409,'Remove the resource reference first.');
                abort_if(\App\Models\Faq::where('answer','like','%/media/files/'.$item->id.'%')->exists(),409,'Remove the FAQ reference first.');
                foreach ([Page::class, Post::class] as $model) {
                    $used = $model::where('social_image_id', $item->id)->orWhere('body', 'like', '%'.$item->file_path.'%')
                        ->orWhere('body', 'like', '%/media/files/'.$item->id.'%')
                        ->when($model === Post::class, fn ($q) => $q->orWhere('featured_image', $item->file_path)
                            ->orWhere('featured_image', '/media/files/'.$item->id)
                            ->orWhere('featured_image', 'like', '%/media/files/'.$item->id))->exists();
                    abort_if($used, 409, 'This asset is referenced by content.');
                }
            }
            if ($action === 'delete') {
                abort_unless($request->user()->canAny(['cms.manage', 'cms.media.delete']), 403);
                abort_unless($item->archived_at && ! $item->is_published, 409, 'Archive first.');
                $item->delete();
            } elseif ($action === 'replace') {
                abort_if($item->is_published, 409, 'Archive before replacement.');
                $file = $request->file('image');
                $item->update(app(\App\Services\GalleryImageService::class)->store($file)+['clearance'=>null]);
            } elseif ($action === 'edit') {
                $item->update(collect($data)->except(['operation', 'image'])->all());
            } else {
                $item->update(['is_published' => $action === 'publish', 'archived_at' => $action === 'archive' ? now() : null]);
            }
            $audit->log('cms.media_'.$action, $item);
        });

        return back()->with('success', 'Media library updated.');
    }
}
