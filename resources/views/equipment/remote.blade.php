{{-- $tool: anydesk | teamviewer --}}
@if ($code)
    @php $plain = str_replace(' ', '', $code); @endphp
    <a class="fw-semibold" title="Abrir conexão" href="{{ $tool === 'anydesk' ? 'anydesk:'.$plain : 'https://start.teamviewer.com/'.$plain }}" @if ($tool === 'teamviewer') target="_blank" rel="noopener noreferrer" @endif>{{ $code }}</a>
    <button type="button" class="btn btn-sm btn-link p-0 ms-1" data-copy="{{ $plain }}" aria-label="Copiar código"><i class="bi bi-clipboard"></i></button>
@else
    —
@endif
