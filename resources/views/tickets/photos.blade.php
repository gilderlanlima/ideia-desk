@php([$images, $files] = $items->partition(fn ($item) => $item->isImage()))
@if ($images->isNotEmpty())
    <div class="photo-grid">
        @foreach ($images as $photo)
            <a href="{{ route('tickets.photo', [$ticket, $photo]) }}" target="_blank" rel="noopener">
                <img src="{{ route('tickets.photo', [$ticket, $photo]) }}" alt="Foto {{ $loop->iteration }}: {{ $photo->name }}" loading="lazy">
            </a>
        @endforeach
    </div>
@endif
@foreach ($files as $file)
    <a class="d-inline-flex align-items-center gap-2 small me-3 mt-1 text-break" href="{{ route('tickets.photo', [$ticket, $file]) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-arrow-down"></i> {{ $file->name }}</a>
@endforeach
