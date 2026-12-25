@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'Technical Resources & Knowledge Centre — ABSID')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'Technical solar PV guides and knowledge resources from ABSID.'))

@section('content')
<div class="bg-[#0F172A] text-white py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold">{{ $cmsPage?->title ?: 'Technical Resources & Knowledge Centre' }}</h1>
        <p class="text-slate-300 mt-2 text-sm max-w-2xl">
            {{ $cmsPage?->excerpt ?: 'Structured renewable-energy guides covering Solar PV installation, electrical safety, battery storage, system design, testing, maintenance, and professional ethics.' }}
        </p>
    </div>
</div>

@if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 prose-absid">
        {!! $cmsPage->sanitizedBody() !!}
    </div>
</div>
@endif

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 lg:grid-cols-4 gap-8">
    <aside class="space-y-2">
        @if($isMember)
            <h2 class="font-bold">My knowledge centre</h2>
            @foreach(['saved'=>'Saved resources','downloads'=>'Previously downloaded','safety'=>'Safety updates'] as $key=>$label)
                <a class="block px-2 py-1 underline" href="{{ route('resources.index',['collection'=>$key]) }}">{{ $label }}</a>
            @endforeach
        @else
            <a href="{{ route('membership.info') }}" class="block underline">Explore membership for more resources</a>
        @endif
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 px-2 mb-2">Categories</h2>
        <a href="{{ route('resources.index') }}" class="block rounded-lg px-3 py-2 text-sm {{ !request('category') ? 'bg-emerald-50 text-[#14532D] font-semibold' : 'text-slate-700 hover:bg-slate-100' }}">All Categories</a>
        @foreach($categories as $cat)
            <a href="{{ route('resources.index', ['category' => $cat->slug]) }}" class="block rounded-lg px-3 py-2 text-sm {{ request('category') === $cat->slug ? 'bg-emerald-50 text-[#14532D] font-semibold' : 'text-slate-700 hover:bg-slate-100' }}">
                {{ $cat->name }}
            </a>
        @endforeach
    </aside>

    <div class="min-w-0 lg:col-span-3 space-y-6">
        <form method="GET" action="{{ route('resources.index') }}" class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
            @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
            @if(request('collection'))<input type="hidden" name="collection" value="{{ request('collection') }}">@endif
            <label>Since <input name="from" type="date" value="{{ request('from') }}"></label>
            <select aria-label="Type" name="type"><option value="">All types</option>
                @foreach(\App\Models\TechnicalResource::TYPES as $type)<option value="{{ $type }}" @selected(request('type')===$type)>{{ ucfirst(str_replace('_',' ',$type)) }}</option>@endforeach
            </select>
            <input type="text" name="q" aria-label="Search technical guides" value="{{ request('q') }}" placeholder="Search technical guides..." class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
            <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold px-5 py-2.5 text-sm">Search</button>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @forelse($resources as $res)
                <a href="{{ route('resources.show', $res->slug) }}" class="bg-white rounded-2xl border border-slate-200 p-6 hover:border-[#16A34A] transition">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-[#14532D]">{{ $res->category?->name }}</span>
                        <span class="rounded-full px-2 py-0.5 {{ $res->access_level === 'members_only' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $res->access_level === 'members_only' ? 'Members Only' : 'Public' }}
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-[#0F172A] mt-2">{{ $res->title }}</h3>
                    @if($res->summary)<p class="text-sm text-slate-600 mt-2 line-clamp-3">{{ $res->summary }}</p>@endif
                    <p class="text-[11px] text-slate-400 mt-3">{{ strtoupper($res->resource_type) }} &bull; {{ $res->published_at?->format('d M Y') }}</p>
                </a>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center text-slate-600">
                    No approved technical resources published in this category yet.
                </div>
            @endforelse
        </div>
        <div>{{ $resources->links() }}</div>
    </div>
</div>
@endsection
