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
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('codigo_externo')->nullable()->unique()->after('codigo');
            $table->string('cnpj')->nullable()->unique()->after('codigo_externo');
            $table->string('segmento')->nullable()->after('cnpj');
            $table->string('categoria_cliente')->nullable()->after('segmento');
            $table->string('categoria_cliente2')->nullable()->after('categoria_cliente');
            $table->string('nome_reduzido')->nullable()->after('categoria_cliente2');
            $table->text('observacoes')->nullable()->after('nome_reduzido');
            $table->string('endereco')->nullable()->after('observacoes');
            $table->string('bairro')->nullable()->after('endereco');
            $table->string('cidade')->nullable()->after('bairro');
            $table->string('estado', 2)->nullable()->after('cidade');
            $table->string('cep', 9)->nullable()->after('estado');
            $table->string('telefone')->nullable()->after('cep');
            $table->string('email')->nullable()->after('telefone');
            $table->date('primeira_compra')->nullable()->after('email');
            $table->date('ultima_compra')->nullable()->after('primeira_compra');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn([
                'codigo_externo',
                'cnpj',
                'segmento',
                'categoria_cliente',
                'categoria_cliente2',
                'nome_reduzido',
                'observacoes',
                'endereco',
                'bairro',
                'cidade',
                'estado',
                'cep',
                'telefone',
                'email',
                'primeira_compra',
                'ultima_compra',
            ]);
        });
    }
};
