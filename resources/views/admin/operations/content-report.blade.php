@extends('layouts.dashboard')
@section('page_title','Content and resource reports')
@section('title','Reports — ABSID')
@section('content')
<form class="flex flex-wrap gap-3 print:hidden">
    <select name="type" aria-label="Dataset" class="text-slate-900">
        @foreach($types as $key)<option value="{{ $key }}" @selected($key===$type)>{{ ucfirst(str_replace('_',' ',$key)) }}</option>@endforeach
    </select>
    <input name="q" class="text-slate-900" placeholder="Title" value="{{ request('q') }}">
    <label>Author or reviewer (except downloads) <input name="author" class="text-slate-900" value="{{ request('author') }}"></label>
    <input name="status" class="text-slate-900" placeholder="State or access" value="{{ request('status') }}">
    @foreach(['from','to'] as $key)
        <label>{{ ucfirst($key) }} UTC <input type="date" class="text-slate-900" name="{{ $key }}" value="{{ request($key) }}"></label>
    @endforeach
    <button>Apply filters</button>
    <button name="csv" value="1">Export CSV</button>
    <button type="button" x-data x-on:click="window.print()">Print page</button>
</form>
<h2 class="my-4 font-bold">{{ ucfirst(str_replace('_',' ',$type)) }} · {{ $rows->total() }} matching records</h2>
<section class="my-4 grid gap-3 md:grid-cols-3">
    <div><h3 class="font-bold">Breakdown</h3>
        @foreach($counts as $count)<p>{{ $count->bucket }} · {{ $count->total }}</p>@endforeach
        @if($counts->sum('total')!==$rows->total())<p role="alert">Records changed during reporting. Refresh before export.</p>@endif
    </div>
    <div><h3 class="font-bold">Latest 12 months with activity</h3>
    @foreach($monthly as $month)<p>{{ $month->yr }}-{{ sprintf('%02d',$month->mo) }} · {{ $month->total }}</p>@endforeach</div>
    <div>@foreach($distribution as $group)<p>{{ $group->category }} · {{ $group->access_level }} · {{ $group->total }}</p>@endforeach</div>
</section>
<div class="overflow-x-auto">
<table class="w-full text-left text-sm">
    <thead><tr><th>Title</th><th>State or access</th><th>Created UTC</th></tr></thead>
    <tbody>
        @foreach($rows as $row)
            <tr class="border-t"><td class="py-3">{{ $row->title }}</td><td>{{ $row->state }}</td><td>{{ $row->recorded }}</td></tr>
        @endforeach
    </tbody>
</table>
</div>
{{ $rows->links() }}
@endsection
