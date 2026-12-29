<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('unit_label', 30)->nullable()->after('trade_name');
            $table->string('brand', 80)->nullable()->after('unit_label');
            $table->string('code', 20)->nullable()->unique()->after('brand');
            $table->string('tax_regime', 30)->nullable()->after('cnpj');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['unit_label', 'brand', 'code', 'tax_regime']);
        });
    }
};
