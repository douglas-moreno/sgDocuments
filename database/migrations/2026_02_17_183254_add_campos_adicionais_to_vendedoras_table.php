<?php

declare(strict_types=1);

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
        Schema::table('vendedoras', function (Blueprint $table) {
            $table->string('codigo_externo')->nullable()->unique()->after('nome');
            $table->string('telefone')->nullable()->after('codigo_externo');
            $table->date('data_nascimento')->nullable()->after('telefone');
            $table->string('endereco')->nullable()->after('data_nascimento');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendedoras', function (Blueprint $table) {
            $table->dropColumn(['codigo_externo', 'telefone', 'data_nascimento', 'endereco']);
        });
    }
};
