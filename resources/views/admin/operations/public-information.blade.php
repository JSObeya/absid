@can('cms.publish')
<details class="my-4 rounded-xl border p-4">
    <summary class="cursor-pointer font-bold">Executive profiles</summary>
    <p>Only approved profiles within their active appointment dates appear on About. Approval has no effect on officer privileges.</p>
    @foreach(\App\Models\ExecutiveAppointment::with('user:id,name')->where('is_active',true)->get() as $profile)
        <form method="post" action="{{ route('admin.cms.profile',$profile) }}" class="my-3 grid gap-3 border-t py-3">
            @csrf
            <strong>{{ $profile->title }} · {{ $profile->user?->name }}</strong>
            <label>Public biography<textarea class="block w-full text-slate-900" name="public_bio">{{ $profile->public_bio }}</textarea></label>
            <label>Cleared portrait <select name="portrait_id" class="text-slate-900"><option value="">None</option>
            @foreach(\App\Models\MediaItem::where('is_published',true)->whereNull('archived_at')->whereNotNull('clearance')->where('mime','like','image/%')->where('is_illustrative',false)->get() as $portrait)
                <option value="{{ $portrait->id }}" @selected($portrait->id==$profile->portrait_id)>{{ $portrait->title }}</option>
            @endforeach
            </select></label>
            <label><input type="checkbox" name="approved" value="1" @checked($profile->profile_approved_by)> Approved for publication</label>
            <button class="underline">Save public profile</button>
        </form>
    @endforeach
</details>
@php($notices=\App\Models\Announcement::latest('id')->paginate(10,['*'],'notices')->withQueryString())
<details class="my-4 rounded-xl border p-4" @if(request('notices')) open @endif>
    <summary class="cursor-pointer font-bold">Edit announcements and view history</summary>
    @foreach($notices as $notice)
    <details class="py-3">
        <summary>{{ $notice->title }} · {{ $notice->audience }}</summary>
        <form method="post" action="{{ route('admin.cms.announcements.store') }}" enctype="multipart/form-data" class="grid gap-3">
            @csrf
            <input type="hidden" name="id" value="{{ $notice->id }}">
            <label>Title <input name="title" class="w-full text-slate-900" value="{{ $notice->title }}" required></label>
            <label>Text <textarea name="body" class="w-full text-slate-900" required>{{ $notice->body }}</textarea></label>
            @foreach(['audience'=>\App\Models\Announcement::AUDIENCES,'category'=>\App\Models\Announcement::CATEGORIES,'priority'=>[0,1,2]] as $field=>$choices)
                <label>{{ ucfirst($field) }} <select name="{{ $field }}" class="text-slate-900">
                    @foreach($choices as $choice)<option @selected($choice==$notice->$field)>{{ $choice }}</option>@endforeach
                </select></label>
            @endforeach
            @foreach(['published_at','expires_at'] as $field)
            <label>{{ ucfirst(str_replace('_',' ',$field)) }} WAT <input type="datetime-local" name="{{ $field }}" class="text-slate-900" value="{{ $notice->$field?->timezone('Africa/Lagos')->format('Y-m-d\TH:i') }}"></label>
            @endforeach
            <label>Replace PDF <input type="file" name="attachment" accept="application/pdf"></label>
            <label><input type="checkbox" name="remove_file" value="1"> Remove attachment</label>
            <label><input type="checkbox" name="hidden" value="1" @checked(!$notice->is_published)> Withdraw from display</label>
            <button class="underline">Save announcement</button>
        </form>
        @foreach(\Illuminate\Support\Facades\DB::table('announcement_history')->where('announcement_id',$notice->id)->latest('id')->get() as $event)
            @php($oldNotice=json_decode($event->snapshot))
            <p>{{ $event->created_at }} UTC · User {{ $event->actor_id }} · {{ $oldNotice->audience??'members' }} · {{ $oldNotice->is_published?'Enabled':'Hidden' }} · {{ $oldNotice->title }} · {{ $oldNotice->body }}</p>
        @endforeach
    </details>
    @endforeach
    {{ $notices->links() }}
</details>
@endcan
