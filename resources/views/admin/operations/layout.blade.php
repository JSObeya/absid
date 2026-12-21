@extends('layouts.dashboard')
@section('title','Homepage and navigation')
@section('page_title','Homepage and navigation')
@section('content')
<form method="post" action="{{ route('admin.cms.layout.save') }}" class="space-y-6">
    @csrf
    <label class="block">Hero headline
        <input name="headline" class="w-full rounded-lg text-slate-900" value="{{ old('headline',$layout['headline']) }}" maxlength="160" placeholder="Use existing headline">
    </label>
    @php($hero = $layout['hero'])
    <details class="rounded-xl border p-4">
        <summary class="cursor-pointer font-bold">Banner, buttons and publication window</summary>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <label>Supporting text<textarea class="block w-full text-slate-900" name="hero[support]">{{ $hero['support'] ?? '' }}</textarea></label>
            <label>Approved background
                <select class="block w-full text-slate-900" name="hero[image]">
                    <option value="">No image</option>
                    @foreach($images as $id=>$title)<option value="{{ $id }}" @selected(($hero['image'] ?? null)==$id)>{{ $title }}</option>@endforeach
                </select>
            </label>
            <label>Image alternative text<input class="block w-full text-slate-900" name="hero[alt]" value="{{ $hero['alt'] ?? '' }}"></label>
            @foreach(['primary'=>'register','secondary'=>'verify.index'] as $button=>$default)
                <label>{{ ucfirst($button) }} button
                    <input class="block w-full text-slate-900" name="hero[{{ $button }}]" value="{{ $hero[$button] ?? '' }}" placeholder="Default label">
                    <select name="hero[{{ $button }}_route]" class="block w-full text-slate-900" aria-label="{{ $button }} destination">
                        @foreach(\App\Http\Controllers\Admin\SiteLayoutController::LINKS as $routeName)
                            <option @selected(($hero[$button.'_route'] ?? $default)===$routeName)>{{ $routeName }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            @foreach(['start','end'] as $key)
                <label>{{ ucfirst($key) }} in Lagos time<input type="datetime-local" class="block w-full text-slate-900" name="hero[{{ $key }}]" value="{{ $hero[$key] ?? '' }}"></label>
            @endforeach
        </div>
    </details>
    <fieldset class="grid gap-3 sm:grid-cols-2">
        <legend class="mb-3 font-bold">Visible sections and display order</legend>
        @foreach(\App\Http\Controllers\Admin\SiteLayoutController::SECTIONS as $id => $label)
            @php($position = array_search($id, $layout['sections']))
            <div class="flex items-center gap-3">
                <input class="w-20 rounded-lg text-slate-900" type="number" min="0" max="99" name="order[{{ $id }}]" aria-label="{{ $label }} position" value="{{ $position === false ? 99 : $position+1 }}">
                <label><input type="checkbox" name="visible[]" value="{{ $id }}" @checked($position !== false)> {{ $label }}</label>
            </div>
        @endforeach
    </fieldset>
    <p>Campaigns override the default hero in number order. Leave the headline blank to disable a campaign.</p>
    @foreach(range(0,2) as $slot)
    @php($hero=$layout['banners'][$slot] ?? [])
    <details class="border p-3">
        <summary>Campaign {{ $slot+1 }} · {{ $hero['headline'] ?? 'Inactive' }}</summary>
        <label>Headline <input class="w-full text-slate-900" name="banners[{{ $slot }}][headline]" value="{{ $hero['headline'] ?? '' }}"></label>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <label>Supporting text<textarea class="block w-full text-slate-900" name="banners[{{ $slot }}][support]">{{ $hero['support'] ?? '' }}</textarea></label>
            <label>Approved background
                <select class="block w-full text-slate-900" name="banners[{{ $slot }}][image]">
                    <option value="">No image</option>
                    @foreach($images as $id=>$title)<option value="{{ $id }}" @selected(($hero['image'] ?? null)==$id)>{{ $title }}</option>@endforeach
                </select>
            </label>
            <label>Image alternative text<input class="block w-full text-slate-900" name="banners[{{ $slot }}][alt]" value="{{ $hero['alt'] ?? '' }}"></label>
            @foreach(['primary'=>'register','secondary'=>'verify.index'] as $button=>$default)
                <label>{{ ucfirst($button) }} button
                    <input class="block w-full text-slate-900" name="banners[{{ $slot }}][{{ $button }}]" value="{{ $hero[$button] ?? '' }}" placeholder="Default label">
                    <select name="banners[{{ $slot }}][{{ $button }}_route]" class="block w-full text-slate-900" aria-label="{{ $button }} destination">
                        @foreach(\App\Http\Controllers\Admin\SiteLayoutController::LINKS as $routeName)
                            <option @selected(($hero[$button.'_route'] ?? $default)===$routeName)>{{ $routeName }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            @foreach(['start','end'] as $key)
                <label>{{ ucfirst($key) }} in Lagos time<input type="datetime-local" class="block w-full text-slate-900" name="banners[{{ $slot }}][{{ $key }}]" value="{{ $hero[$key] ?? '' }}"></label>
            @endforeach
        </div>

    </details>
    @endforeach

    <h2 class="font-bold">Navigation links</h2>
    <p>Choose a route or enter an HTTPS address. Use the row number of a top-level link as the parent. Leave the header empty for default navigation.</p>
    <datalist id="routes">
        @foreach(\App\Http\Controllers\Admin\SiteLayoutController::LINKS as $link)<option value="{{ $link }}"></option>@endforeach
    @foreach(\App\Models\Page::unexpired()->where('status','published')->get()->filter->isPublished() as $page)
        <option value="page:{{ $page->id }}">{{ $page->title }}</option>
        @endforeach
    </datalist>
    @for($i=1;$i<=24;$i++)
        @php($row = old('links.'.$i,$layout['menus'][$i] ?? []))
        <details class="rounded-lg border p-3">
            <summary class="cursor-pointer">{{ $i }} · {{ $row['label'] ?? 'Add link' }}</summary>
            <div class="grid gap-3 py-3 text-slate-900 md:grid-cols-3">
                <select aria-label="Menu" name="links[{{ $i }}][location]"><option value="header">Header</option><option value="footer" @selected(($row['location'] ?? '')==='footer')>Footer</option>
                @foreach(['quick','member','mobile'] as $location)<option value="{{ $location }}" @selected(($row['location']??'')===$location)>{{ ucfirst($location) }}</option>@endforeach
                </select>
                <select aria-label="Visibility" name="links[{{ $i }}][visibility]">
                @foreach(['all'=>'Everyone','signed'=>'Signed in','guest'=>'Guests'] as $key=>$label)<option value="{{ $key }}" @selected(($row['visibility']??'all')===$key)>{{ $label }}</option>@endforeach
                </select>
                @foreach(['label'=>'Label','target'=>'Destination','parent'=>'Parent number','order'=>'Position'] as $key=>$label)
                    <input name="links[{{ $i }}][{{ $key }}]" aria-label="{{ $label }}" placeholder="{{ $label }}" value="{{ $row[$key] ?? ($key==='order' ? $i : '') }}" @if($key==='target') list="routes" @endif>
                @endforeach
            </div>
            <label><input name="links[{{ $i }}][enabled]" type="checkbox" value="1" @checked(!empty($row['enabled']))> Enabled</label>
            <label><input name="links[{{ $i }}][blank]" type="checkbox" value="1" @checked(!empty($row['blank']))> New tab</label>
        </details>
    @endfor
    <div class="sticky bottom-0 flex flex-wrap gap-4 bg-slate-900 p-4 text-white">
        <button name="mode" value="draft">Save draft</button>
        <a href="{{ route('admin.cms.layout.preview') }}" target="_blank" rel="noopener">Preview saved draft</a>
        @can('cms.publish')<button name="mode" value="live">Publish layout</button>@endcan
    </div>
</form>
@endsection
