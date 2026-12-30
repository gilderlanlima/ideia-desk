<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Company;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class TicketService
{
    public function __construct(private PhotoStorage $photos, private Sla $sla, private Notifier $notifier) {}

    /** @param array<int, UploadedFile> $files */
    public function open(Company $company, User $requester, string $title, string $description, bool $urgent, array $files = [], ?int $equipmentId = null, ?int $categoryId = null, string $origin = 'portal'): Ticket
    {
        return DB::transaction(function () use ($company, $requester, $title, $description, $urgent, $files, $equipmentId, $categoryId, $origin) {
            $ticket = Ticket::create([
                'company_id' => $company->id,
                'number' => $this->nextNumber(),
                'requester_id' => $requester->id,
                'equipment_id' => $equipmentId,
                'title' => $title,
                'description' => $description,
                'priority' => $urgent ? TicketPriority::Urgente : TicketPriority::Normal,
                'category_id' => $categoryId,
                'origin' => $origin,
            ]);
            $this->sla->apply($ticket);
            $ticket->save();
            $this->event($ticket, $requester, 'opened', 'abriu o chamado'.($urgent ? ' como urgente' : ''));
            $this->attach($ticket, $requester, $files);
            $this->notifier->opened($ticket, $requester);

            return $ticket;
        });
    }

    /** Item da lista de um projeto: é da equipe, então não tem prazo de SLA, não avisa ninguém e a loja não vê. */
    public function addToProject(Project $project, Company $company, User $user, string $title): Ticket
    {
        return DB::transaction(function () use ($project, $company, $user, $title) {
            $ticket = Ticket::create([
                'company_id' => $company->id, 'number' => $this->nextNumber(), 'requester_id' => $user->id, 'assignee_id' => $user->id,
                'title' => $title, 'description' => '', 'status' => TicketStatus::Aberto, 'origin' => 'projeto', 'project_id' => $project->id,
            ]);
            $this->event($ticket, $user, 'opened', 'incluiu no projeto');

            return $ticket;
        });
    }

    public function setPriority(Ticket $ticket, User $user, TicketPriority $priority): void
    {
        if ($ticket->priority === $priority) {
            return;
        }

        DB::transaction(function () use ($ticket, $user, $priority) {
            $ticket->priority = $priority;
            $this->event($ticket, $user, 'priority', 'mudou a prioridade para '.$priority->label());
            $this->sla->apply($ticket);
            $ticket->save();
        });
    }

    /** Passa o chamado para outra loja, com registros, anexos, linha do tempo e horas. */
    public function moveToCompany(Ticket $ticket, Company $company, User $user): void
    {
        if ($ticket->company_id === $company->id) {
            return;
        }

        DB::transaction(function () use ($ticket, $company, $user) {
            // O equipamento é da loja antiga, então sai junto da troca
            $ticket->forceFill(['company_id' => $company->id, 'equipment_id' => null])->save();
            DB::table('time_entries')->where('ticket_id', $ticket->id)->update(['company_id' => $company->id]);
            $this->event($ticket->unsetRelation('company'), $user, 'company', mb_substr("mudou para {$company->trade_name}", 0, 255));
        });
    }

    /** @param array<int, UploadedFile> $files */
    public function comment(Ticket $ticket, User $user, ?string $body, bool $internal, array $files = []): TicketComment
    {
        return DB::transaction(function () use ($ticket, $user, $body, $internal, $files) {
            $comment = $ticket->comments()->create([
                'company_id' => $ticket->company_id, 'user_id' => $user->id, 'body' => $body, 'is_internal' => $internal,
            ]);
            $this->attach($ticket, $user, $files, $comment);

            if (! $internal && $user->id !== $ticket->requester_id && ! $ticket->first_response_at) {
                $ticket->first_response_at = now();
            }

            // Resposta de quem pediu devolve o chamado para a fila do suporte
            if ($user->id === $ticket->requester_id && $ticket->status === TicketStatus::AguardandoSolicitante) {
                $this->moveTo($ticket, $user, $ticket->assignee_id ? TicketStatus::Atendimento : TicketStatus::Aberto, false);
            }

            $ticket->touch();
            $this->notifier->commented($ticket, $user, $internal);

            return $comment;
        });
    }

    /** @param array{status: string, priority: string, assignee_id: ?int, due_date: ?string} $data */
    public function update(Ticket $ticket, User $user, array $data): void
    {
        DB::transaction(function () use ($ticket, $user, $data) {
            $ticket->assignee_id = $data['assignee_id'] ?: null;
            if ($ticket->isDirty('assignee_id')) {
                $name = $ticket->assignee_id ? User::find($ticket->assignee_id)->name : 'ninguém';
                $this->event($ticket, $user, 'assignee', "definiu o responsável: {$name}");
                $this->notifier->assigned($ticket, $user);
            }

            $ticket->priority = TicketPriority::from($data['priority']);
            if ($ticket->isDirty('priority')) {
                $this->event($ticket, $user, 'priority', 'mudou a prioridade para '.$ticket->priority->label());
                $this->sla->apply($ticket);
            }

            $ticket->due_date = $data['due_date'] ?: null;
            if ($ticket->isDirty('due_date')) {
                $this->event($ticket, $user, 'due_date', $ticket->due_date
                    ? 'previu a conclusão para '.$ticket->due_date->format('d/m/Y') : 'retirou a data prevista');
            }

            if (array_key_exists('category_id', $data)) {
                $ticket->category_id = $data['category_id'] ?: null;
            }

            $this->moveTo($ticket, $user, TicketStatus::from($data['status']));
            $ticket->save();
        });
    }

    public function assume(Ticket $ticket, User $user): void
    {
        DB::transaction(function () use ($ticket, $user) {
            $ticket->assignee_id = $user->id;
            $this->event($ticket, $user, 'assignee', 'assumiu o chamado');
            $this->moveTo($ticket, $user, TicketStatus::Atendimento);
            $ticket->save();
        });
    }

    public function moveTo(Ticket $ticket, User $user, TicketStatus $status, bool $notify = true): void
    {
        if ($ticket->status === $status) {
            return;
        }

        $this->event($ticket, $user, 'status', 'mudou o status de '.$ticket->status->label().' para '.$status->label());
        $this->sla->onStatusChange($ticket, $status);
        $ticket->status = $status;
        $ticket->started_at ??= $status === TicketStatus::Atendimento ? now() : null;
        $ticket->resolved_at = match ($status) {
            TicketStatus::Resolvido, TicketStatus::Concluido => $ticket->resolved_at ?? now(),
            default => null,
        };
        $ticket->closed_at = $status->isFinished() ? now() : null;
        $ticket->save();

        if ($notify) {
            $this->notifier->statusChanged($ticket, $user);
        }
    }

    private function attach(Ticket $ticket, User $user, array $files, ?TicketComment $comment = null): void
    {
        foreach ($files as $file) {
            $ticket->attachments()->create($this->photos->store($file, $ticket->company_id) + [
                'company_id' => $ticket->company_id, 'user_id' => $user->id, 'comment_id' => $comment?->id,
            ]);
        }
    }

    private function event(Ticket $ticket, User $user, string $type, string $description): void
    {
        $ticket->events()->create([
            'company_id' => $ticket->company_id, 'user_id' => $user->id, 'type' => $type, 'description' => $description,
        ]);
    }

    public function nextNumber(?int $year = null): string
    {
        $year ??= (int) now(config('ideiadesk.timezone'))->year;
        DB::table('ticket_sequences')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
        $next = DB::table('ticket_sequences')->where('year', $year)->lockForUpdate()->value('last_number') + 1;
        DB::table('ticket_sequences')->where('year', $year)->update(['last_number' => $next]);

        return sprintf('%s-%d-%06d', config('ideiadesk.ticket_prefix'), $year, $next);
    }
}
