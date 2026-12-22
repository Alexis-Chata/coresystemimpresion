<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('impresoras', function (Blueprint $table) {
            $table->string('modo_impresion')->default('escpos')->after('line_spacing');
            $table->unsignedSmallInteger('font_size')->default(16)->after('modo_impresion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('impresoras', function (Blueprint $table) {
            $table->dropColumn(['modo_impresion', 'font_size']);
        });
    }
};
