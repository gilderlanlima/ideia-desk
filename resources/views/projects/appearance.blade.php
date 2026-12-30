<fieldset>
    <legend class="form-label small mb-1">Cor</legend>
    <div class="d-flex flex-wrap gap-2">
        @foreach (\App\Models\Project::COLORS as $key => $label)
            <label class="swatch pc-{{ $key }}" title="{{ $label }}"><input type="radio" name="color" value="{{ $key }}" @checked(($project->color ?? 'verde') === $key)><span class="visually-hidden">{{ $label }}</span></label>
        @endforeach
    </div>
</fieldset>
<label class="form-label small mb-0">Importância
    <select class="form-select mt-1" name="priority">
        @foreach (\App\Enums\TicketPriority::cases() as $priority)<option value="{{ $priority->value }}" @selected(($project->priority?->value ?? 'normal') === $priority->value)>{{ $priority->label() }}</option>@endforeach
    </select>
</label>
