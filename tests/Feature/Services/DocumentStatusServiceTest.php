<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Models\Cliente;
use App\Models\Documento;
use App\Models\TipoDocumento;
use App\Models\Vendedora;
use App\Services\DocumentStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DocumentStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    private DocumentStatusService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(DocumentStatusService::class);
    }

    public function test_calcular_status_ausente_quando_sem_caminho(): void
    {
        $documento = Documento::factory()->create([
            'caminho_arquivo' => '',
        ]);

        $status = $this->service->calcularStatus($documento);

        $this->assertEquals('ausente', $status);
    }

    public function test_calcular_status_valido_quando_tipo_nao_possui_validade(): void
    {
        $tipo = TipoDocumento::factory()->create([
            'possui_validade' => false,
        ]);

        $documento = Documento::factory()->create([
            'tipo_documento_id' => $tipo->id,
            'caminho_arquivo' => '/caminho/arquivo.pdf',
            'data_validade' => null,
        ]);

        $status = $this->service->calcularStatus($documento);

        $this->assertEquals('valido', $status);
    }

    public function test_calcular_status_valido_quando_sem_data_validade(): void
    {
        $tipo = TipoDocumento::factory()->create([
            'possui_validade' => true,
        ]);

        $documento = Documento::factory()->create([
            'tipo_documento_id' => $tipo->id,
            'caminho_arquivo' => '/caminho/arquivo.pdf',
            'data_validade' => null,
        ]);

        $status = $this->service->calcularStatus($documento);

        $this->assertEquals('valido', $status);
    }

    public function test_calcular_status_vencido(): void
    {
        $tipo = TipoDocumento::factory()->create([
            'possui_validade' => true,
            'dias_alerta' => 30,
        ]);

        $documento = Documento::factory()->create([
            'tipo_documento_id' => $tipo->id,
            'caminho_arquivo' => '/caminho/arquivo.pdf',
            'data_validade' => now()->subDays(10),
        ]);

        $status = $this->service->calcularStatus($documento);

        $this->assertEquals('vencido', $status);
    }

    public function test_calcular_status_a_vencer(): void
    {
        $tipo = TipoDocumento::factory()->create([
            'possui_validade' => true,
            'dias_alerta' => 30,
        ]);

        $documento = Documento::factory()->create([
            'tipo_documento_id' => $tipo->id,
            'caminho_arquivo' => '/caminho/arquivo.pdf',
            'data_validade' => now()->addDays(15),
        ]);

        $status = $this->service->calcularStatus($documento);

        $this->assertEquals('a_vencer', $status);
    }

    public function test_calcular_status_valido_quando_fora_alerta(): void
    {
        $tipo = TipoDocumento::factory()->create([
            'possui_validade' => true,
            'dias_alerta' => 30,
        ]);

        $documento = Documento::factory()->create([
            'tipo_documento_id' => $tipo->id,
            'caminho_arquivo' => '/caminho/arquivo.pdf',
            'data_validade' => now()->addDays(45),
        ]);

        $status = $this->service->calcularStatus($documento);

        $this->assertEquals('valido', $status);
    }

    public function test_atualizar_status_altera_quando_diferente(): void
    {
        $tipo = TipoDocumento::factory()->create([
            'possui_validade' => true,
            'dias_alerta' => 30,
        ]);

        $documento = Documento::factory()->forTipoDocumento($tipo)->create([
            'status' => 'valido',
            'caminho_arquivo' => '/caminho/arquivo.pdf',
            'data_validade' => now()->subDays(1), // vencido
        ]);

        $resultado = $this->service->atualizarStatus($documento);

        $this->assertTrue($resultado);
        $this->assertEquals('vencido', $documento->fresh()->status);
    }

    public function test_atualizar_status_nao_altera_quando_igual(): void
    {
        $tipo = TipoDocumento::factory()->create([
            'possui_validade' => true,
            'dias_alerta' => 30,
        ]);

        $documento = Documento::factory()->forTipoDocumento($tipo)->create([
            'status' => 'valido',
            'caminho_arquivo' => '/caminho/arquivo.pdf',
            'data_validade' => now()->addDays(60), // válido
        ]);

        $resultado = $this->service->atualizarStatus($documento);

        $this->assertFalse($resultado);
        $this->assertEquals('valido', $documento->fresh()->status);
    }

    public function test_atualizar_status_em_lote(): void
    {
        $tipo = TipoDocumento::factory()->create([
            'possui_validade' => true,
            'dias_alerta' => 30,
        ]);

        $documentos = Documento::factory()->forTipoDocumento($tipo)->count(5)->create([
            'status' => 'valido',
            'data_validade' => now()->subDays(1), // vencido
        ]);

        $ids = $documentos->pluck('id')->toArray();

        $resultado = $this->service->atualizarStatusEmLote($ids);

        $this->assertEquals(5, $resultado['total']);
        $this->assertEquals(5, $resultado['atualizados']);

        foreach ($documentos as $documento) {
            $this->assertEquals('vencido', $documento->fresh()->status);
        }
    }

    public function test_atualizar_todos_status(): void
    {
        $tipo = TipoDocumento::factory()->create([
            'possui_validade' => true,
            'dias_alerta' => 30,
        ]);

        Documento::factory()->forTipoDocumento($tipo)->count(3)->create([
            'status' => 'valido',
            'data_validade' => now()->subDays(1),
        ]);

        Documento::factory()->forTipoDocumento($tipo)->count(2)->create([
            'status' => 'vencido',
            'data_validade' => now()->subDays(10),
        ]);

        $resultado = $this->service->atualizarTodosStatus();

        $this->assertEquals(5, $resultado['total']);
        $this->assertEquals(5, $resultado['processados']);
        $this->assertEquals(3, $resultado['atualizados']); // apenas os 3 que mudaram de válido para vencido
    }

    public function test_obter_documentos_vencidos(): void
    {
        $vendedora = Vendedora::factory()->create();
        $cliente = Cliente::factory()->forVendedora($vendedora)->create();

        Documento::factory()->count(2)->forCliente($cliente)->create([
            'status' => 'vencido',
        ]);

        Documento::factory()->count(1)->forCliente($cliente)->create([
            'status' => 'valido',
        ]);

        // Sem filtro
        $resultado = $this->service->obterDocumentosVencidos();

        $this->assertEquals(2, $resultado['total']);
        $this->assertCount(2, $resultado['documentos']);

        // Com filtro de vendedora
        $resultadoFiltrado = $this->service->obterDocumentosVencidos($vendedora->id);

        $this->assertEquals(2, $resultadoFiltrado['total']);

        // Com filtro de cliente
        $resultadoCliente = $this->service->obterDocumentosVencidos(null, $cliente->id);

        $this->assertEquals(2, $resultadoCliente['total']);
    }

    public function test_obter_documentos_a_vencer(): void
    {
        $vendedora = Vendedora::factory()->create();
        $cliente = Cliente::factory()->forVendedora($vendedora)->create();

        Documento::factory()->count(3)->forCliente($cliente)->create([
            'status' => 'a_vencer',
        ]);

        Documento::factory()->count(1)->forCliente($cliente)->create([
            'status' => 'valido',
        ]);

        $resultado = $this->service->obterDocumentosAVencer();

        $this->assertEquals(3, $resultado['total']);
        $this->assertCount(3, $resultado['documentos']);
    }

    public function test_obter_clientes_incompletos(): void
    {
        $tipoObrigatorio = TipoDocumento::factory()->create([
            'obrigatorio' => true,
            'ativo' => true,
        ]);

        $tipoNaoObrigatorio = TipoDocumento::factory()->create([
            'obrigatorio' => false,
            'ativo' => true,
        ]);

        $vendedora = Vendedora::factory()->create();
        $clienteCompleto = Cliente::factory()->forVendedora($vendedora)->create();
        $clienteIncompleto = Cliente::factory()->forVendedora($vendedora)->create();

        // Cliente completo: possui o documento obrigatório
        Documento::factory()->forCliente($clienteCompleto)->forTipoDocumento($tipoObrigatorio)->create([
            'status' => 'valido',
        ]);

        // Cliente incompleto: não possui o documento obrigatório
        Documento::factory()->forCliente($clienteIncompleto)->forTipoDocumento($tipoNaoObrigatorio)->create([
            'status' => 'valido',
        ]);

        $resultado = $this->service->obterClientesIncompletos();

        $this->assertEquals(1, $resultado['total']);
        $this->assertCount(1, $resultado['clientes']);
        $this->assertEquals($clienteIncompleto->id, $resultado['clientes'][0]['cliente']->id);
        $this->assertEquals(1, $resultado['clientes'][0]['total_faltantes']);
    }

    public function test_obter_estatisticas_gerais(): void
    {
        $vendedora = Vendedora::factory()->create();
        $cliente = Cliente::factory()->forVendedora($vendedora)->create();

        // Criar documentos com diferentes status
        Documento::factory()->count(2)->forCliente($cliente)->create(['status' => 'vencido']);
        Documento::factory()->count(3)->forCliente($cliente)->create(['status' => 'a_vencer']);
        Documento::factory()->count(5)->forCliente($cliente)->create(['status' => 'valido']);

        // Criar tipo obrigatório sem documento para cliente (incompleto)
        TipoDocumento::factory()->create([
            'obrigatorio' => true,
            'ativo' => true,
        ]);

        $resultado = $this->service->obterEstatisticasGerais();

        $this->assertEquals(1, $resultado['total_clientes']);
        $this->assertEquals(10, $resultado['total_documentos']);
        $this->assertEquals(2, $resultado['documentos_vencidos']);
        $this->assertEquals(3, $resultado['documentos_a_vencer']);
        $this->assertEquals(1, $resultado['clientes_incompletos']);
        $this->assertEquals(0.0, $resultado['percentual_completos']); // 0% porque o cliente está incompleto

        // Estatísticas filtradas por vendedora
        $resultadoFiltrado = $this->service->obterEstatisticasGerais($vendedora->id);

        $this->assertEquals(1, $resultadoFiltrado['total_clientes']);
    }
}
