@extends('layouts.dashboard')
@section('page_title', 'Review and revision history')
@section('title', 'Editorial review — ABSID')
@section('content')
<div class="space-y-5">
    <a href="{{ route('admin.cms.index') }}" class="underline">Return to content</a>
    <h1 class="text-xl font-bold">{{ $item->title ?? $item->question }}</h1>
    @if($kind !== 'faqs')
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
    @forelse($versions as $version)
        <details class="rounded-xl border p-4">
            <summary class="cursor-pointer">Version {{ $version->version }} · {{ $version->action }} · {{ \Illuminate\Support\Carbon::parse($version->created_at)->timezone('Africa/Lagos')->format('j M Y H:i') }} WAT · {{ $version->actor_id ? 'User '.$version->actor_id : 'System' }}</summary>
            <p>{{ $version->comment }}</p>
            <div class="grid gap-4 py-4 md:grid-cols-2">
            @foreach(['before'=>'Previous','after'=>'Saved'] as $key => $label)
                <div class="min-w-0"><strong>{{ $label }}</strong>
                @foreach(json_decode($version->$key ?? '{}',true) as $field => $value)
                    <p class="break-words"><b>{{ $field }}</b> {{ $value }}</p>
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
