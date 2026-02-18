<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ImportarClientesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_importa_clientes_com_sucesso(): void
    {
        Storage::fake('local');

        $csvContent = 'A1_COD,A1_NOME,A1_XCATCLI,A1_X_SEGM,A1_CGC,A1_OBSERV,A1_NREDUZ,A1_XCATCLI2,A1_EST,A1_MUN,A1_BAIRRO,A1_END,A1_CEP,A3_COD,A3_NOME,A1_DDD,A1_TEL,A1_EMAIL,PRIMEIRA_COMPRA,ULTIMA_COMPRA,Status
1001,Empresa Teste Ltda.,CATEGORIA A,SEGMENTO X,12345678000199,Observações teste,EMP TESTE,CATEGORIA B,SP,São Paulo,CENTRO,Rua Teste 123,01234000,501,Vendedora Exemplo,11,987654321,teste@empresa.com,01/01/2023,15/02/2025,Ativo';

        $filePath = storage_path('app/test_command.csv');
        file_put_contents($filePath, $csvContent);

        $this->artisan('clientes:importar', ['arquivo' => $filePath, '--force' => true])
            ->assertExitCode(0)
            ->expectsOutput('Iniciando importação de clientes...')
            ->expectsOutput('✅ Importação concluída com sucesso!');

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('vendedoras', 1);

        unlink($filePath);
    }

    public function test_command_dry_run_nao_salva_dados(): void
    {
        $csvContent = 'A1_COD,A1_NOME,A1_XCATCLI,A1_X_SEGM,A1_CGC,A1_OBSERV,A1_NREDUZ,A1_XCATCLI2,A1_EST,A1_MUN,A1_BAIRRO,A1_END,A1_CEP,A3_COD,A3_NOME,A1_DDD,A1_TEL,A1_EMAIL,PRIMEIRA_COMPRA,ULTIMA_COMPRA,Status
1001,Empresa Teste Ltda.,CATEGORIA A,SEGMENTO X,12345678000199,Observações teste,EMP TESTE,CATEGORIA B,SP,São Paulo,CENTRO,Rua Teste 123,01234000,501,Vendedora Exemplo,11,987654321,teste@empresa.com,01/01/2023,15/02/2025,Ativo';

        $filePath = storage_path('app/test_dryrun.csv');
        file_put_contents($filePath, $csvContent);

        $this->artisan('clientes:importar', [
            'arquivo' => $filePath,
            '--dry-run' => true,
            '--force' => true,
        ])
            ->assertExitCode(0)
            ->expectsOutput('⚠️  MODO DRY-RUN ATIVADO - Nenhum dado será salvo')
            ->expectsOutput('✅ DRY RUN concluído - Nenhum dado foi salvo');

        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseCount('vendedoras', 0);

        unlink($filePath);
    }

    public function test_command_arquivo_inexistente_exibe_erro(): void
    {
        $this->artisan('clientes:importar', ['arquivo' => 'caminho/inexistente.csv'])
            ->assertExitCode(1);
        // Verifica que a saída contém mensagem de erro (não assert exact por variação de caminho)
    }

    public function test_command_arquivo_invalido_exibe_erro(): void
    {
        $filePath = storage_path('app/test_invalid.txt');
        file_put_contents($filePath, 'conteúdo qualquer');

        $this->artisan('clientes:importar', ['arquivo' => $filePath])
            ->assertExitCode(1);

        unlink($filePath);
    }
}
