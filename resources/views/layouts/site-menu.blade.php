@foreach($menu->whereNull('parent') as $id => $entry)
    @php($children = $menu->where('parent',$id))
    @if($children->isNotEmpty())
        <details class="relative">
            <summary class="cursor-pointer p-2">{{ $entry['label'] }}</summary>
            <div class="z-50 grid gap-2 rounded-lg bg-white p-3 text-slate-900 shadow lg:absolute lg:min-w-48">
    @endif
    @foreach([$entry, ...$children->all()] as $link)
        <a class="block break-words px-3 py-2 hover:underline" href="{{ $link['href'] ?? (str_starts_with($link['target'],'https://') ? $link['target'] : route($link['target'])) }}" @if(!empty($link['blank'])) target="_blank" rel="noopener noreferrer" @endif>{{ $link['label'] }}</a>
    @endforeach
    @if($children->isNotEmpty())
            </div>
        </details>
    @endif
@endforeach
