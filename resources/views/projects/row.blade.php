@php $done = $item->status->isFinished() || $item->status === \App\Enums\TicketStatus::Resolvido; @endphp
<li @class(['plist-row', 'done' => $done, 'active' => $selected?->id === $item->id]) data-id="{{ $item->id }}" @if ($draggable) draggable="true" @endif>
    <form method="post" action="{{ route('projects.items.toggle', [$project, $item]) }}">
        @csrf
        <input type="hidden" name="aberto" value="{{ $selected?->id }}">
        <button class="plist-check" title="{{ $done ? 'Reabrir' : 'Concluir' }}" aria-label="{{ $done ? 'Reabrir' : 'Concluir' }} {{ $item->title }}"><i class="bi bi-{{ $done ? 'check-circle-fill' : 'check-circle' }}"></i></button>
    </form>
    <a class="plist-name" href="{{ request()->fullUrlWithQuery(['item' => $item->id]) }}">
        <span class="text-truncate">{{ $item->title }}</span>
        @if ($item->priority->value !== 'normal')<span class="badge text-bg-{{ $item->priority->color() }}">{{ $item->priority->label() }}</span>@endif
        @if ($item->comments_count)<span class="plist-count">{{ $item->comments_count }} <i class="bi bi-chat"></i></span>@endif
        @if ($item->attachments_count)<span class="plist-count">{{ $item->attachments_count }} <i class="bi bi-paperclip"></i></span>@endif
    </a>
    <span class="plist-store">{{ $item->company->trade_name }}</span>
    <span class="plist-who">{{ $item->assignee?->name }}</span>
    <span class="plist-date">{{ $item->due_date?->format('d/m/Y') }}</span>
</li>
