<input class="form-control" name="title" value="{{ old('title', $task->title ?? '') }}" placeholder="O que precisa ser feito?" aria-label="Título" maxlength="180" required>
<textarea class="form-control" name="description" rows="3" placeholder="Detalhes (opcional)" aria-label="Detalhes">{{ old('description', $task->description ?? '') }}</textarea>
<div class="row g-2">
    <div class="col-sm-6"><label class="form-label">Coluna</label><select class="form-select" name="status">@foreach (\App\Models\Task::STATUSES as $k => $v)<option value="{{ $k }}" @selected(($task->status ?? 'afazer') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-sm-6"><label class="form-label">Prioridade</label><select class="form-select" name="priority">@foreach (\App\Models\Task::PRIORITIES as $k => $v)<option value="{{ $k }}" @selected(($task->priority ?? 'normal') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-sm-6"><label class="form-label">Responsável</label><select class="form-select" name="assignee_id"><option value="">Nenhum</option>@foreach ($members as $member)<option value="{{ $member->id }}" @selected(($task->assignee_id ?? null) === $member->id)>{{ $member->name }}</option>@endforeach</select></div>
    <div class="col-sm-6"><label class="form-label">Prazo</label><input class="form-control" type="date" name="due_date" value="{{ isset($task) ? $task->due_date?->format('Y-m-d') : '' }}"></div>
</div>
