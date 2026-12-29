<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->text('value')->nullable();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        foreach (['Computador', 'Impressora', 'Internet e rede', 'Telefonia', 'Sistema da loja', 'Máquina de cartão', 'E-mail e acessos', 'Câmeras', 'Financeiro', 'Outros'] as $name) {
            DB::table('categories')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::create('sla_policies', function (Blueprint $table) {
            $table->string('priority', 20)->primary();
            $table->unsignedInteger('response_minutes');
            $table->unsignedInteger('resolve_minutes');
        });
        foreach (['critica' => [30, 120], 'urgente' => [60, 240], 'alta' => [120, 480], 'normal' => [240, 1200], 'baixa' => [480, 3000]] as $priority => [$response, $resolve]) {
            DB::table('sla_policies')->insert(['priority' => $priority, 'response_minutes' => $response, 'resolve_minutes' => $resolve]);
        }

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('response_due_at')->nullable();
            $table->timestamp('resolve_due_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->string('external_id', 40)->nullable()->unique();
        });

        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('ticket_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->unsignedSmallInteger('minutes');
            $table->string('note', 200)->nullable();
            $table->date('worked_on');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('email_messages', function (Blueprint $table) {
            $table->id();
            $table->string('message_id')->unique();
            $table->string('sender', 180);
            $table->string('subject', 255)->nullable();
            $table->string('status', 20);
            $table->string('note', 255)->nullable();
            $table->foreignId('ticket_id')->nullable()->constrained();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('status', 12)->default('afazer')->index();
            $table->string('priority', 12)->default('normal');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable()->index();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']));
        foreach (['tasks', 'projects', 'email_messages', 'notifications', 'time_entries'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['response_due_at', 'resolve_due_at', 'paused_at', 'external_id']);
        });
        foreach (['sla_policies', 'categories', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
