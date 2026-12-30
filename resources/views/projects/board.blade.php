<div class="board board-4">
    @foreach (\App\Http\Controllers\ProjectItemController::COLUMNS as $key => [$label, $statuses])
        <section class="board-column" data-column="{{ $key }}">
            <h2 class="h6 fw-bold">{{ $label }} <span class="badge badge-off" data-count>{{ $columns[$key]->count() }}</span></h2>
            <div class="board-list">
                @foreach ($columns[$key] as $item)
                    <a @class(['board-card', 'active' => $selected?->id === $item->id]) href="{{ request()->fullUrlWithQuery(['item' => $item->id]) }}" draggable="true" data-id="{{ $item->id }}" data-move="{{ route('projects.items.move', [$project, $item]) }}">
                        <div class="fw-semibold text-break">{{ $item->title }}</div>
                        <div class="small text-secondary">{{ $item->company->trade_name }}</div>
                        <div class="d-flex flex-wrap gap-2 align-items-center small text-secondary mt-1">
                            @if ($item->priority->value !== 'normal')<span class="badge text-bg-{{ $item->priority->color() }}">{{ $item->priority->label() }}</span>@endif
                            @if ($item->comments_count)<span>{{ $item->comments_count }} <i class="bi bi-chat"></i></span>@endif
                            @if ($item->attachments_count)<span>{{ $item->attachments_count }} <i class="bi bi-paperclip"></i></span>@endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
<p class="small text-secondary mt-1">Arraste o cartão para mudar a etapa. Em "Concluído" aparecem os 30 mais recentes.</p>
<meta name="board-token" content="{{ csrf_token() }}">
