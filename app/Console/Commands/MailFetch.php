<?php

namespace App\Console\Commands;

use App\Services\MailInbox;
use App\Support\Settings;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Throwable;
use Webklex\PHPIMAP\ClientManager;

class MailFetch extends Command
{
    protected $signature = 'mail:fetch';

    protected $description = 'Lê a caixa de entrada e transforma os e-mails em chamados';

    public function handle(MailInbox $inbox): int
    {
        if (! Settings::get('imap_host')) {
            return self::SUCCESS;
        }

        $client = (new ClientManager)->make([
            'host' => Settings::get('imap_host'), 'port' => (int) Settings::get('imap_port', '993'),
            'encryption' => 'ssl', 'validate_cert' => true, 'protocol' => 'imap',
            'username' => Settings::get('imap_user'), 'password' => Settings::get('imap_password'),
        ]);
        $client->connect();

        // Só os não lidos; cada um é marcado como lido depois de tratado
        foreach ($client->getFolder('INBOX')->query()->unseen()->leaveUnread()->limit(30)->get() as $message) {
            $temp = [];
            try {
                $files = [];
                foreach ($message->getAttachments() as $attachment) {
                    $content = $attachment->getContent();
                    $info = @getimagesizefromstring($content);
                    if (! $info || strlen($content) > 8 * 1024 * 1024 || $info[0] > 8000 || $info[1] > 8000
                        || ! in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
                        continue;
                    }
                    file_put_contents($temp[] = $path = tempnam(sys_get_temp_dir(), 'mail'), $content);
                    $files[] = new UploadedFile($path, basename((string) $attachment->getName()) ?: 'foto.jpg', $info['mime'], null, true);
                }

                $text = (string) $message->getTextBody() ?: html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/div)[^>]*>/i', "\n", (string) $message->getHTMLBody())));
                $header = $message->getHeader();
                $this->line($inbox->process([
                    'message_id' => (string) $message->getMessageId() ?: sha1($header->raw ?? $text),
                    'from' => $message->getFrom()[0]->mail ?? '',
                    'subject' => (string) $message->getSubject()->toString(),
                    'body' => $text, 'headers' => (string) ($header->raw ?? ''), 'files' => $files,
                ]));
                $message->setFlag('Seen');
            } catch (Throwable $e) {
                report($e); // um e-mail com problema não para os outros
            } finally {
                array_map(fn ($p) => @unlink($p), $temp);
            }
        }

        $client->disconnect();

        return self::SUCCESS;
    }
}
