<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Services\ExcelImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

final class ExcelImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private ExcelImportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ExcelImportService::class);
        Storage::fake('local');
    }

    public function test_importar_clientes_dry_run(): void
    {
        // Cria um arquivo CSV de teste
        $csvContent = 'A1_COD,A1_NOME,A1_XCATCLI,A1_X_SEGM,A1_CGC,A1_OBSERV,A1_NREDUZ,A1_XCATCLI2,A1_EST,A1_MUN,A1_BAIRRO,A1_END,A1_CEP,A3_COD,A3_NOME,A1_DDD,A1_TEL,A1_EMAIL,PRIMEIRA_COMPRA,ULTIMA_COMPRA,Status
1001,Empresa Teste Ltda.,CATEGORIA A,SEGMENTO X,12345678000199,Observações teste,EMP TESTE,CATEGORIA B,SP,São Paulo,CENTRO,Rua Teste 123,01234000,501,Vendedora Exemplo,11,987654321,teste@empresa.com,01/01/2023,15/02/2025,Ativo';

        $filePath = storage_path('app/test_import.csv');
        file_put_contents($filePath, $csvContent);

        $stats = $this->service->importarClientes($filePath, true);

        $this->assertEquals(1, $stats['total_linhas']);
        $this->assertEquals(1, $stats['clientes_processados']);
        $this->assertEquals(1, $stats['clientes_criados']);
        $this->assertEquals(0, $stats['clientes_atualizados']);
        $this->assertEquals(1, $stats['vendedoras_processadas']);
        $this->assertEquals(1, $stats['vendedoras_criadas']);
        $this->assertEquals(0, $stats['vendedoras_atualizadas']);
        $this->assertEquals(0, $stats['erros']);

        // Verifica que nenhum dado foi realmente salvo (dry-run)
        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseCount('vendedoras', 0);

        unlink($filePath);
    }

    public function test_importar_clientes_real(): void
    {
        $csvContent = 'A1_COD,A1_NOME,A1_XCATCLI,A1_X_SEGM,A1_CGC,A1_OBSERV,A1_NREDUZ,A1_XCATCLI2,A1_EST,A1_MUN,A1_BAIRRO,A1_END,A1_CEP,A3_COD,A3_NOME,A1_DDD,A1_TEL,A1_EMAIL,PRIMEIRA_COMPRA,ULTIMA_COMPRA,Status
1001,Empresa Teste Ltda.,CATEGORIA A,SEGMENTO X,12345678000199,Observações teste,EMP TESTE,CATEGORIA B,SP,São Paulo,CENTRO,Rua Teste 123,01234000,501,Vendedora Exemplo,11,987654321,teste@empresa.com,01/01/2023,15/02/2025,Ativo';

        $filePath = storage_path('app/test_import_real.csv');
        file_put_contents($filePath, $csvContent);

        $stats = $this->service->importarClientes($filePath, false);

        $this->assertEquals(1, $stats['total_linhas']);
        $this->assertEquals(1, $stats['clientes_processados']);
        $this->assertEquals(1, $stats['clientes_criados']);
        $this->assertEquals(0, $stats['clientes_atualizados']);
        $this->assertEquals(1, $stats['vendedoras_processadas']);
        $this->assertEquals(1, $stats['vendedoras_criadas']);
        $this->assertEquals(0, $stats['vendedoras_atualizadas']);
        $this->assertEquals(0, $stats['erros']);

        // Verifica que os dados foram salvos
        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('vendedoras', 1);

        $this->assertDatabaseHas('vendedoras', [
            'codigo_externo' => '501',
            'nome' => 'Vendedora Exemplo',
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('clientes', [
            'codigo_externo' => '1001',
            'cnpj' => '12345678000199',
            'nome' => 'Empresa Teste Ltda.',
            'ativo' => true,
            'segmento' => 'SEGMENTO X',
            'categoria_cliente' => 'CATEGORIA A',
        ]);

        unlink($filePath);
    }

    public function test_importar_cliente_existente_atualiza_dados(): void
    {
        // Cria vendedora existente
        $vendedora = \App\Models\Vendedora::factory()->create([
            'codigo_externo' => '501',
            'nome' => 'Vendedora Antiga',
        ]);

        // Cria cliente existente com código externo
        $cliente = \App\Models\Cliente::factory()->create([
            'vendedora_id' => $vendedora->id,
            'codigo_externo' => '1001',
            'nome' => 'Cliente Antigo',
            'segmento' => 'SEGMENTO ANTIGO',
            'ativo' => false,
        ]);

        $csvContent = 'A1_COD,A1_NOME,A1_XCATCLI,A1_X_SEGM,A1_CGC,A1_OBSERV,A1_NREDUZ,A1_XCATCLI2,A1_EST,A1_MUN,A1_BAIRRO,A1_END,A1_CEP,A3_COD,A3_NOME,A1_DDD,A1_TEL,A1_EMAIL,PRIMEIRA_COMPRA,ULTIMA_COMPRA,Status
1001,Empresa Teste Ltda.,CATEGORIA A,SEGMENTO X,12345678000199,Observações teste,EMP TESTE,CATEGORIA B,SP,São Paulo,CENTRO,Rua Teste 123,01234000,501,Vendedora Exemplo,11,987654321,teste@empresa.com,01/01/2023,15/02/2025,Ativo';

        $filePath = storage_path('app/test_update.csv');
        file_put_contents($filePath, $csvContent);

        $stats = $this->service->importarClientes($filePath, false);

        $this->assertEquals(1, $stats['total_linhas']);
        $this->assertEquals(1, $stats['clientes_processados']);
        $this->assertEquals(0, $stats['clientes_criados']);
        $this->assertEquals(1, $stats['clientes_atualizados']);
        $this->assertEquals(1, $stats['vendedoras_processadas']);
        $this->assertEquals(0, $stats['vendedoras_criadas']);
        $this->assertEquals(1, $stats['vendedoras_atualizadas']);
        $this->assertEquals(0, $stats['erros']);

        // Verifica que os dados foram atualizados
        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('vendedoras', 1);

        $this->assertDatabaseHas('vendedoras', [
            'id' => $vendedora->id,
            'nome' => 'Vendedora Exemplo', // Nome atualizado
        ]);

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'nome' => 'Empresa Teste Ltda.',
            'segmento' => 'SEGMENTO X',
            'categoria_cliente' => 'CATEGORIA A',
            'ativo' => true,
        ]);

        unlink($filePath);
    }

    public function test_importar_arquivo_vazio_lanca_excecao(): void
    {
        $csvContent = "A1_COD,A1_NOME\n";
        $filePath = storage_path('app/test_vazio.csv');
        file_put_contents($filePath, $csvContent);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('O arquivo Excel está vazio ou não contém dados.');

        $this->service->importarClientes($filePath, false);

        unlink($filePath);
    }
}
