<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Um contador por ano, travado na transação: número nunca se repete
        Schema::create('ticket_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('number', 20)->unique();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->string('status', 30)->default('novo');
            $table->string('priority', 20)->default('normal');
            $table->string('origin', 20)->default('portal');
            $table->date('due_date')->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'id']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'requester_id']);
            $table->index(['assignee_id', 'status']);
        });

        // A chave composta impede, no banco, ligar um registro a chamado de outra empresa
        $child = function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('ticket_id');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreign(['company_id', 'ticket_id'])->references(['company_id', 'id'])->on('tickets')->restrictOnDelete();
            $table->index(['ticket_id', 'id']);
        };

        Schema::create('ticket_comments', function (Blueprint $table) use ($child) {
            $child($table);
            $table->text('body')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
        });

        Schema::create('ticket_attachments', function (Blueprint $table) use ($child) {
            $child($table);
            $table->foreignId('comment_id')->nullable()->constrained('ticket_comments')->restrictOnDelete();
            $table->string('path');
            $table->string('name', 180);
            $table->unsignedInteger('size');
            $table->timestamps();
        });

        // Linha do tempo: só recebe inclusões
        Schema::create('ticket_events', function (Blueprint $table) use ($child) {
            $child($table);
            $table->string('type', 30);
            $table->string('description', 255);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['ticket_events', 'ticket_attachments', 'ticket_comments', 'tickets', 'ticket_sequences'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
