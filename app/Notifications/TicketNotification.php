<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Ticket $ticket, public string $message)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return Settings::mailReady() ? ['database', 'mail'] : ['database'];
    }

    /** O aviso na tela sai na hora; o e-mail vai para a fila. */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toArray(object $notifiable): array
    {
        return ['ticket_id' => $this->ticket->id, 'number' => $this->ticket->number, 'title' => $this->ticket->title, 'message' => $this->message];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // O número no assunto é o que liga a resposta por e-mail ao chamado
        return (new MailMessage)
            ->subject("[{$this->ticket->number}] {$this->ticket->title}")
            ->greeting('Olá!')
            ->line($this->message)
            ->action('Abrir o chamado', route('tickets.show', $this->ticket))
            ->line('Você também pode responder este e-mail para escrever no chamado.')
            ->salutation('Ideia Desk · '.config('ideiadesk.owner'));
    }
}
