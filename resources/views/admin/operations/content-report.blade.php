@extends('layouts.dashboard')
@section('page_title','Content and resource reports')
@section('title','Reports — ABSID')
@section('content')
<form class="flex flex-wrap gap-3 print:hidden">
    <select name="type" aria-label="Dataset" class="text-slate-900">
        @foreach($types as $key)<option value="{{ $key }}" @selected($key===$type)>{{ ucfirst(str_replace('_',' ',$key)) }}</option>@endforeach
    </select>
    <input name="q" class="text-slate-900" placeholder="Title" value="{{ request('q') }}">
    <input name="status" class="text-slate-900" placeholder="State or access" value="{{ request('status') }}">
    @foreach(['from','to'] as $key)
        <label>{{ ucfirst($key) }} UTC <input type="date" class="text-slate-900" name="{{ $key }}" value="{{ request($key) }}"></label>
    @endforeach
    <button>Apply filters</button>
    <button name="csv" value="1">Export CSV</button>
    <button type="button" x-data x-on:click="window.print()">Print page</button>
</form>
<h2 class="my-4 font-bold">{{ ucfirst(str_replace('_',' ',$type)) }} · {{ $rows->total() }} matching records</h2>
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
