<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('company_id')->nullable()->constrained();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 500);
            $table->boolean('is_done')->default(true);
            $table->unsignedSmallInteger('minutes')->nullable();
            $table->date('happened_on');
            $table->timestamps();
            $table->index(['user_id', 'happened_on']);
        });

        // O que já veio do Asana ganha o projeto de origem, anotado no fim da descrição
        $projects = [];
        foreach (DB::table('tickets')->where('origin', 'asana')->orderBy('id')->get(['id', 'description']) as $ticket) {
            if (! preg_match_all('/^Importado do Asana · projeto ?(.*)$/mu', $ticket->description, $found)) {
                continue;
            }
            $name = mb_substr(trim(explode(',', end($found[1]))[0]), 0, 120) ?: 'Sem projeto';
            $projects[$name] ??= DB::table('projects')->whereNull('company_id')->where('name', $name)->value('id')
                ?? DB::table('projects')->insertGetId(['name' => $name, 'description' => 'Importado do Asana', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('tickets')->where('id', $ticket->id)->update(['project_id' => $projects[$name]]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
        Schema::table('tickets', fn (Blueprint $t) => $t->dropConstrainedForeignId('project_id'));
    }
};
