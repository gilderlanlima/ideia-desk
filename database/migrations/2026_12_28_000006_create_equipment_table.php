<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->string('name', 120);
            $table->string('sector', 80)->nullable();
            $table->string('user_name', 120)->nullable();
            $table->string('brand', 80)->nullable();
            $table->string('model', 120)->nullable();
            $table->string('serial', 80)->nullable();
            $table->string('asset_tag', 40)->nullable();
            $table->string('anydesk', 60)->nullable();
            $table->string('teamviewer', 60)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('os', 80)->nullable();
            $table->string('status', 20)->default('em_uso');
            $table->date('purchased_at')->nullable();
            $table->date('warranty_until')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'id']);
            $table->index(['company_id', 'type']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('equipment_id')->nullable()->after('assignee_id');
            // O banco recusa ligar um chamado ao equipamento de outra loja
            $table->foreign(['company_id', 'equipment_id'])->references(['company_id', 'id'])->on('equipment')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['company_id', 'equipment_id']);
            $table->dropColumn('equipment_id');
        });
        Schema::dropIfExists('equipment');
    }
};
