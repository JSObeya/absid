@extends('layouts.dashboard')
@section('page_title', 'Review and revision history')
@section('title', 'Editorial review — ABSID')
@section('content')
<div class="space-y-5">
    <a href="{{ route('admin.cms.index') }}" class="underline">Return to content</a>
    <h1 class="text-xl font-bold">{{ $item->title ?? $item->question }}</h1>
    @if($kind !== 'faqs')
        @can('cms.publish')
            <details class="rounded-lg border p-4">
                <summary class="cursor-pointer">Search and social sharing</summary>
                <form method="post" action="{{ route('admin.cms.change',[$kind,$item,'seo']) }}" class="grid gap-3 pt-4">
                    @csrf
                    @if($kind==='posts')
                    <label>Article slug (previous URLs redirect here)<input name="slug" class="block w-full text-slate-900" value="{{ $item->slug }}"></label>
                    @endif
                    <p>Canonical URL follows the current public slug.</p>
                    <label>Search title <input class="block w-full text-slate-900" name="meta_title" maxlength="180" value="{{ $item->meta_title }}"></label>
                    <label>Description <textarea class="block w-full text-slate-900" name="meta_description" maxlength="320">{{ $item->meta_description }}</textarea></label>
                    <label>Sharing image
                        <select name="social_image_id" class="text-slate-900">
                            <option value="">None</option>
                            @foreach($images as $id=>$title)<option value="{{ $id }}" @selected($item->social_image_id===$id)>{{ $title }}</option>@endforeach
                        </select>
                    </label>
                    <label><input type="checkbox" name="indexable" value="1" @checked($item->indexable)> Allow indexing and include in sitemap</label>
                    <button>Save metadata</button>
                </form>
            </details>
        @endcan
        <p>Current state · {{ ucfirst(str_replace('_',' ', $item->status)) }}</p>
        @php
            $actions = ['duplicate' => 'Duplicate as draft'];
            if (in_array($item->status, ['draft','changes_requested'])) $actions['submit'] = 'Submit for review';
            if (auth()->user()->can('cms.publish')) {
                $actions += match($item->status) {
                    'pending_review','pending_approval' => ['correct'=>'Request changes','approve'=>'Approve'],
                    'approved' => ['schedule'=>'Schedule', 'reopen'=>'Return to draft'],
                    'scheduled','archived' => ['reopen'=>'Return to draft'],
                    default => [],
                };
            }
        @endphp
        @foreach($actions as $action => $label)
            <form class="flex flex-wrap items-center gap-3" method="post" action="{{ route('admin.cms.change',[$kind,$item,$action]) }}">
                @csrf
                @if($action === 'schedule')
                    <label>Publication time in Lagos <input class="rounded text-slate-900" type="datetime-local" name="date" required></label>
                @elseif(in_array($action,['approve','correct','submit']))
                    <input name="comment" class="rounded text-slate-900" placeholder="Review comment" aria-label="Comment for {{ $label }}" maxlength="2000" @required($action === 'correct')>
                @endif
                <button class="rounded-lg bg-[#14532D] px-4 py-2 text-white">{{ $label }}</button>
            </form>
        @endforeach
    @endif
    @can('cms.publish')
    @if($kind === 'faqs')
        <form method="post" action="{{ route('admin.cms.change',[$kind,$item,$item->archived_at?'reopen':'archive']) }}">@csrf
            <button class="underline">{{ $item->archived_at?'Restore hidden FAQ':'Archive FAQ' }}</button>
        </form>
    @elseif(in_array($item->status,['draft','changes_requested','pending_review','pending_approval']))
        <form method="post" action="{{ route('admin.cms.change',[$kind,$item,'settings']) }}" class="grid gap-3 rounded-xl border p-4">
            @csrf
            <label>Assigned reviewer
                <select name="reviewer_id" class="text-slate-900"><option value="">Unassigned</option>
                @foreach(\App\Models\User::permission('cms.publish')->orderBy('name')->get() as $reviewer)
                    @if($reviewer->can('cms.manage'))<option value="{{ $reviewer->id }}" @selected($reviewer->id==$item->reviewer_id)>{{ $reviewer->name }}</option>@endif
                @endforeach
                </select>
            </label>
            <label>Expires in Lagos <input name="expires_at" class="text-slate-900" type="datetime-local" value="{{ $item->expires_at?->timezone('Africa/Lagos')->format('Y-m-d\TH:i') }}"></label>
            @if($kind==='posts')
                <label>Tags, comma separated <input class="text-slate-900" name="tags" list="tag-list" maxlength="500" value="{{ $item->tags }}"></label>
                <datalist id="tag-list">@foreach(explode(',',\App\Models\SystemSetting::getValue('website_defaults',[])['tags']??'') as $tag)<option value="{{ trim($tag) }}"></option>@endforeach</datalist>
                <label><input name="is_featured" type="checkbox" value="1" @checked($item->is_featured)> Feature on homepage</label>
            @else
                <label>Template <select name="template" class="text-slate-900"><option value="standard">Standard</option><option value="reading" @selected($item->template==='reading')>Narrow reading column</option></select></label>
            @endif
            <button class="underline">Save editorial settings</button>
        </form>
    @endif
    @endcan
    @forelse($versions as $version)
        <details class="rounded-xl border p-4">
            <summary class="cursor-pointer">Version {{ $version->version }} · {{ $version->action }} · {{ \Illuminate\Support\Carbon::parse($version->created_at)->timezone('Africa/Lagos')->format('j M Y H:i') }} WAT · {{ $version->actor_id ? 'User '.$version->actor_id : 'System' }}</summary>
            <p>{{ $version->comment }}</p>
            <div class="grid gap-4 py-4 md:grid-cols-2">
            @foreach(['before'=>'Previous','after'=>'Saved'] as $key => $label)
                <div class="min-w-0"><strong>{{ $label }}</strong>
                @foreach(json_decode($version->$key ?? '{}',true) ?? [] as $field => $value)
                    <p class="break-words"><b>{{ $field }}</b> {{ is_scalar($value) ? $value : ($value === null ? '—' : json_encode($value)) }}</p>
                @endforeach
                </div>
            @endforeach
            </div>
            @can('cms.publish')
                <form method="post" action="{{ route('admin.cms.change', [$kind,$item,'restore']) }}">
                    @csrf
                    <input type="hidden" name="version" value="{{ $version->version }}">
                    <button class="underline">Replace current content with this draft and remove it from publication</button>
                </form>
            @endcan
        </details>
    @empty
        <p>No revisions recorded yet.</p>
    @endforelse
    {{ $versions->links() }}
</div>
@endsection
