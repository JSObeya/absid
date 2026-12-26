@extends('layouts.dashboard')
@section('title','Technical review')
@section('page_title','Technical review')
@section('content')
@include('public.supporting-files',['document'=>$item])
@if($item->successor_id)<p>Superseded by <a class="underline" href="{{ route('admin.resources.review',$item->successor_id) }}">resource {{ $item->successor_id }}</a></p>@endif
<div class="space-y-5">
    <h1 class="text-xl font-bold">{{ $item->title }} · v{{ $item->version }}</h1>
    <p>{{ $item->review_status }} · {{ $item->access_level }} · {{ $item->author_name }} · {{ $item->source_attribution }}</p>
    <p>{{ $item->summary }}</p>
    <article>{!! app(\App\Services\Security\HtmlSanitizerService::class)->sanitize($item->body) !!}</article>
    <p>{{ $item->external_url }} · {{ $item->publisher }} · {{ $item->equipment }}</p>
    @if($item->file_path)<a class="underline" href="{{ route('resources.download',$item->slug) }}">Inspect attachment</a>@endif
    @can('resources.manage')
        <details class="rounded-lg border p-4">
            <summary class="cursor-pointer">Edit resource and withdraw changed content for review</summary>
            <form action="{{ route('admin.resources.decide', [$item,'edit']) }}" method="post" enctype="multipart/form-data" class="grid gap-3">
                @csrf <input type="hidden" name="version" value="{{ $item->version }}">
                @foreach(['title','author_name','publisher','tags','source_attribution','equipment','external_url','summary','body'] as $field)
                    <label>{{ ucfirst(str_replace('_',' ',$field)) }}
                        <textarea class="block w-full rounded text-slate-900" rows="{{ $field==='body' ? 8 : 1 }}" name="{{ $field }}">{{ old($field,$item->$field) }}</textarea>
                    </label>
                @endforeach
                <select name="resource_category_id" class="text-slate-900" aria-label="Category">
                    @foreach($categories as $category)<option value="{{ $category->id }}" @selected($category->id===$item->resource_category_id)>{{ $category->name }}</option>@endforeach
                </select>
                @foreach(['resource_type'=>\App\Models\TechnicalResource::TYPES,'access_level'=>['public','members_only']] as $key=>$options)
                    <select class="text-slate-900" name="{{ $key }}" aria-label="{{ $key }}">
                        @foreach($options as $value)<option @selected($value===$item->$key)>{{ $value }}</option>@endforeach
                    </select>
                @endforeach
                <label>Replace supporting PDFs (up to five) <input type="file" multiple accept="application/pdf" name="documents[]"></label>
                <label><input type="checkbox" name="clear_documents" value="1"> Clear previous supporting documents</label>
                <label>Replace PDF <input type="file" accept="application/pdf" name="resource_file"></label>
                <label><input type="checkbox" name="is_safety_critical" value="1" @checked($item->is_safety_critical) @disabled($item->is_safety_critical)> Safety-critical</label>
                <button class="rounded bg-[#14532D] p-3 text-white">Save revision</button>
            </form>
        </details>
        @if(in_array($item->review_status,['draft','pending_review','corrections_required','rejected']))
            <form action="{{ route('admin.resources.decide',[$item,'submit']) }}" method="post">
                @csrf <input type="hidden" name="version" value="{{ $item->version }}">
                <select name="reviewer" required class="text-slate-900" aria-label="Reviewer">
                    @foreach($reviewers as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach
                </select>
                @if($reviewers->isEmpty())
                    <p>No eligible reviewer is available. An administrator must assign technical review permission to an active officer.</p>
                @else
                    <button>Assign and submit</button>
                @endif
            </form>
        @endif
        <div class="flex flex-wrap gap-4">
            @foreach(['withdraw','supersede','archive'] as $op)
                <form method="post" action="{{ route('admin.resources.decide',[$item,$op]) }}">
                    @csrf <input type="hidden" name="version" value="{{ $item->version }}">
                    @if($op==='supersede')
                        <label>Replacement <select name="successor" required class="text-slate-900"><option value="">Choose released resource</option>
                            @foreach(\App\Models\TechnicalResource::released()->whereKeyNot($item->id)->where('access_level',$item->access_level)->orderBy('title')->get() as $other)
                                <option value="{{ $other->id }}">{{ $other->title }}</option>
                            @endforeach
                        </select></label>
                    @endif
                    <button class="underline">{{ ucfirst($op) }}</button>
                </form>
            @endforeach
        </div>
    @endcan
    @can('resources.approve_safety')
        @if($item->review_status==='pending_review' && (!$item->assigned_to || $item->assigned_to===auth()->id()))
            <form class="grid gap-3 rounded-lg border p-5" method="post" action="{{ route('admin.resources.approve',$item) }}">
                @csrf <input type="hidden" name="version" value="{{ $item->version }}">
                @foreach($checks as $check)
                    <label><input type="checkbox" name="checks[]" value="{{ $check }}"> {{ $check }}</label>
                @endforeach
                <textarea name="comment" class="rounded text-slate-900" placeholder="Review observations"></textarea>
                <label>Next review <input type="date" name="next_review" class="text-slate-900"></label>
                <label>Publish in Lagos time (blank for immediate release) <input type="datetime-local" name="release" class="text-slate-900"></label>
                <button class="rounded bg-[#14532D] p-3 text-white">Approve and authorize release</button>
                <button formaction="{{ route('admin.resources.decide',[$item,'correct']) }}">Request corrections</button>
                <button formaction="{{ route('admin.resources.decide',[$item,'reject']) }}">Reject</button>
            </form>
        @endif
    @endcan
    <h2 class="font-bold">Decision history</h2>
    @foreach($history as $row)
        @php($snapshot=json_decode($row->snapshot,true))
        <details><summary>Compare version {{ $row->version }} · {{ $row->decision }}</summary>
        @foreach($snapshot['after'] ?? [] as $field=>$value)
            @php($beforeVal = $snapshot['before'][$field] ?? null)
            @if($value !== $beforeVal)
            <div class="grid gap-2 break-words border-b py-2 md:grid-cols-3">
                <strong>{{ str_replace('_',' ',$field) }}</strong>
                <del>{{ is_scalar($beforeVal) ? $beforeVal : ($beforeVal === null ? '—' : json_encode($beforeVal)) }}</del>
                <ins>{{ is_scalar($value) ? $value : ($value === null ? '—' : json_encode($value)) }}</ins>
            </div>
            @endif
        @endforeach
        </details>
        <p>{{ $row->created_at }} UTC · v{{ $row->version }} · User {{ $row->user_id }} · {{ $row->decision }} · {{ $row->comment }}</p>
    @endforeach
    {{ $history->links() }}
</div>
@endsection
