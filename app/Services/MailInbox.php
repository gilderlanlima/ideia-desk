<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

/** E-mail recebido vira chamado novo ou resposta. Só de quem já está cadastrado. */
class MailInbox
{
    public function __construct(private TicketService $tickets) {}

    /**
     * @param  array{message_id: string, from: string, subject: string, body: string, headers?: string, files?: array<int, UploadedFile>}  $mail
     */
    public function process(array $mail): string
    {
        $id = mb_substr($mail['message_id'], 0, 250);
        if (DB::table('email_messages')->where('message_id', $id)->exists()) {
            return 'repetido';
        }

        $from = mb_strtolower(trim($mail['from']));
        $subject = trim($mail['subject']) ?: '(sem assunto)';
        $headers = mb_strtolower($mail['headers'] ?? '');

        // Respostas automáticas e devoluções gerariam um vai e vem sem fim
        if (preg_match('/^auto-submitted:\s*(?!no)/m', $headers) || preg_match('/^(mailer-daemon|postmaster|no-?reply)@/', $from)
            || $from === mb_strtolower((string) Settings::get('mail_from', Settings::get('smtp_user')))) {
            return $this->record($id, $from, $subject, 'ignorado', 'resposta automática');
        }
        if (preg_match('/\b(spf|dmarc)=fail\b/', $headers)) {
            return $this->record($id, $from, $subject, 'recusado', 'remetente não autenticado');
        }

        $user = User::where('email', $from)->where('is_active', true)->first();
        if (! $user) {
            return $this->record($id, $from, $subject, 'recusado', 'e-mail não cadastrado');
        }

        $body = $this->newText($mail['body']) ?: '(sem texto)';
        $files = array_slice($mail['files'] ?? [], 0, 6);

        if (preg_match('/\['.preg_quote(config('ideiadesk.ticket_prefix'), '/').'-\d{4}-\d{6}\]/', $subject, $m)) {
            $ticket = Ticket::where('number', trim($m[0], '[]'))->first();
            if (! $ticket || ! Gate::forUser($user)->allows('comment', $ticket)) {
                return $this->record($id, $from, $subject, 'recusado', 'sem acesso ou chamado encerrado');
            }
            $this->tickets->comment($ticket, $user, $body, false, $files);

            return $this->record($id, $from, $subject, 'resposta', null, $ticket->id);
        }

        $companies = $user->activeMemberships()->pluck('company')->filter(fn ($c) => Gate::forUser($user)->allows('createIn', [Ticket::class, $c]))->values();
        if ($companies->count() !== 1) {
            return $this->record($id, $from, $subject, 'recusado', 'não dá para saber a empresa: abra pelo sistema');
        }

        $title = mb_substr(trim(preg_replace('/^((re|res|enc|fw|fwd)\s*:\s*)+/i', '', $subject)) ?: '(sem assunto)', 0, 180);
        $ticket = $this->tickets->open($companies->first(), $user, $title, mb_substr($body, 0, 10000),
            (bool) preg_match('/\burgente\b/iu', $subject), $files, origin: 'email');
        Audit::log('ticket.email', $ticket, userId: $user->id);

        return $this->record($id, $from, $subject, 'chamado', null, $ticket->id);
    }

    /** Tira o histórico citado que os programas de e-mail repetem na resposta. */
    public function newText(string $body): string
    {
        $lines = [];
        foreach (preg_split('/\R/u', $body) as $line) {
            if (preg_match('/^\s*(>|-{3,}\s*(mensagem original|original message)|(em|on) .{6,120}(escreveu|wrote):|de:\s.+@)/iu', $line)) {
                break;
            }
            $lines[] = $line;
        }

        return mb_substr(trim(implode("\n", $lines)), 0, 10000);
    }

    private function record(string $id, string $from, string $subject, string $status, ?string $note, ?int $ticketId = null): string
    {
        DB::table('email_messages')->insertOrIgnore([
            'message_id' => $id, 'sender' => mb_substr($from, 0, 180), 'subject' => mb_substr($subject, 0, 255),
            'status' => $status, 'note' => $note, 'ticket_id' => $ticketId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $status;
    }
}
