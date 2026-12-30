<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ordem escolhida ao arrastar na lista do projeto; vazia = ordem pelo nome
        Schema::table('tickets', fn (Blueprint $table) => $table->unsignedInteger('project_position')->nullable());
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $table) => $table->dropColumn('project_position'));
    }
};
