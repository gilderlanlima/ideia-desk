<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Trocar a loja de um chamado leva junto os registros, anexos e a linha do tempo (chave composta). */
    public function up(): void
    {
        $this->rebuild(true);
    }

    public function down(): void
    {
        $this->rebuild(false);
    }

    private function rebuild(bool $cascade): void
    {
        foreach (['ticket_comments', 'ticket_attachments', 'ticket_events'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropForeign(['company_id', 'ticket_id']));
            Schema::table($name, function (Blueprint $table) use ($cascade) {
                $key = $table->foreign(['company_id', 'ticket_id'])->references(['company_id', 'id'])->on('tickets')->restrictOnDelete();
                if ($cascade) {
                    $key->cascadeOnUpdate();
                }
            });
        }
    }
};
