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
        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->onDelete('cascade');
            $table->foreignId('tipo_documento_id')->constrained('tipo_documentos')->onDelete('cascade');
            $table->integer('ano_referencia')->nullable();
            $table->string('nome_arquivo');
            $table->string('caminho_arquivo');
            $table->date('data_emissao')->nullable();
            $table->date('data_validade')->nullable();
            $table->enum('status', ['valido', 'vencido', 'ausente', 'a_vencer'])->default('valido');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['cliente_id', 'tipo_documento_id']);
            $table->index('data_validade');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documentos');
    }
};
