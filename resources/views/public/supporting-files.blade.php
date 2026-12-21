<p class="break-words">{{ $document->tags }}</p>
@foreach($document->attachments ?? [] as $index=>$attachment)
    <a class="block py-2 underline" href="{{ route('resources.download',[$document->slug,'support'=>$index,'version'=>$document->version]) }}">Download {{ $attachment['label'] }}.pdf</a>
@endforeach
