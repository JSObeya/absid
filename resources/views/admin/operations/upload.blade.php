<form id="upload" method="POST" action="{{ route('admin.cms.media.store') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
                    @csrf
                    <input type="text" name="title" required placeholder="Asset title" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                    <input type="text" name="alt_text" required placeholder="Accessible Alt Text (required for WCAG 2.2 AA)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                    <input type="text" name="caption" placeholder="Caption (optional)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                    <label>Clearance reference or reason consent is unnecessary <input class="w-full text-slate-900" name="clearance" maxlength="255"></label>
                    <label>Album <select class="text-slate-900" name="gallery_album_id"><option value="">None</option>
                    @foreach(\Illuminate\Support\Facades\DB::table('gallery_albums')->get() as $album)<option value="{{ $album->id }}">{{ $album->name }}</option>@endforeach
                    </select></label>
                    <label>Additional photos (up to seven, saved privately for individual descriptions)<input type="file" multiple name="additional[]" accept=".jpg,.jpeg,.png,.webp"></label>
                    <input type="file" name="image" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs">
                    <div class="flex gap-4">
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="is_illustrative" value="1"> Illustrative image</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="is_published" value="1"> Publish immediately</label>
                    </div>
                    <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-4 py-2 text-sm">Upload Media</button>
                </form>
