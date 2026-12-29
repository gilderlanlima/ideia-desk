{{-- $title, $items [label, value], $empty --}}
<div class="card h-100"><div class="card-body">
    <h2 class="h6 fw-bold mb-3">{{ $title }}</h2>
    @php $max = max(1, collect($items)->max('value') ?? 0); @endphp
    @forelse ($items as $item)
        <div class="hbar">
            <div class="d-flex justify-content-between gap-2 small"><span class="text-truncate">{{ $item['label'] }}</span><strong>{{ $item['value'] }}</strong></div>
            <div class="track"><div style="width: {{ round($item['value'] / $max * 100) }}%"></div></div>
        </div>
    @empty
        <p class="text-secondary small mb-0">{{ $empty }}</p>
    @endforelse
</div></div>
