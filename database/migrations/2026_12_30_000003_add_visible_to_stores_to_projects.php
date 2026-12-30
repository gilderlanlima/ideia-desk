<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nasce desligado: o histórico do projeto é da equipe até alguém liberar
        Schema::table('projects', fn (Blueprint $table) => $table->boolean('visible_to_stores')->default(false));
    }

    public function down(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('visible_to_stores'));
    }
};
