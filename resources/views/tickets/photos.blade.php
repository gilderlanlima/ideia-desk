@if ($items->isNotEmpty())
    <div class="photo-grid">
        @foreach ($items as $photo)
            <a href="{{ route('tickets.photo', [$ticket, $photo]) }}" target="_blank" rel="noopener">
                <img src="{{ route('tickets.photo', [$ticket, $photo]) }}" alt="Foto {{ $loop->iteration }}: {{ $photo->name }}" loading="lazy">
            </a>
        @endforeach
    </div>
@endif
