<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Models\TipoDocumento;
use App\Services\AliasMappingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AliasMappingServiceTest extends TestCase
{
    use RefreshDatabase;

    private AliasMappingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AliasMappingService::class);

        // Criar tipo de documento de teste
        TipoDocumento::factory()->create([
            'codigo' => 'crt',
            'nome' => 'Certificado de Responsável Técnico',
            'aliases' => ['crt', 'certificado responsavel tecnico'],
        ]);

        TipoDocumento::factory()->create([
            'codigo' => 'cnpj',
            'nome' => 'CNPJ',
            'aliases' => ['cnpj', 'cadastro nacional'],
        ]);
    }

    public function test_mapear_para_tipo_documento_por_codigo(): void
    {
        $resultado = $this->service->mapearParaTipoDocumento('crt_2024.pdf');

        $this->assertNotNull($resultado);
        $this->assertEquals('crt', $resultado->codigo);
    }

    public function test_mapear_para_tipo_documento_por_alias(): void
    {
        $resultado = $this->service->mapearParaTipoDocumento('certificado responsavel tecnico 2023.pdf');

        $this->assertNotNull($resultado);
        $this->assertEquals('crt', $resultado->codigo);
    }

    public function test_mapear_para_tipo_documento_por_nome(): void
    {
        $resultado = $this->service->mapearParaTipoDocumento('CNPJ empresa.pdf');

        $this->assertNotNull($resultado);
        $this->assertEquals('cnpj', $resultado->codigo);
    }

    public function test_extrair_ano_referencia(): void
    {
        $ano = $this->service->extrairAnoReferencia('documento_2024.pdf');

        $this->assertEquals(2024, $ano);
    }

    public function test_extrair_ano_referencia_quando_nao_encontrado(): void
    {
        $ano = $this->service->extrairAnoReferencia('documento.pdf');

        $this->assertNull($ano);
    }

    public function test_extrair_data_validade(): void
    {
        $data = $this->service->extrairDataValidade('documento_31-12-2025.pdf');

        $this->assertNotNull($data);
        $this->assertEquals('2025-12-31', $data->format('Y-m-d'));
    }

    public function test_analisar_arquivo_completo(): void
    {
        $analise = $this->service->analisarArquivo('crt_2024_31-12-2025.pdf');

        $this->assertNotNull($analise['tipo_documento']);
        $this->assertEquals('crt', $analise['tipo_documento']->codigo);
        $this->assertEquals(2024, $analise['ano_referencia']);
        $this->assertEquals('2025-12-31', $analise['data_validade']->format('Y-m-d'));
    }
}
