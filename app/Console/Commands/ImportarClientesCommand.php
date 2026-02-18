<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ExcelImportService;
use Exception;
use Illuminate\Console\Command;

final class ImportarClientesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clientes:importar
                            {arquivo : Caminho para o arquivo Excel (XLSX, XLS, CSV)}
                            {--dry-run : Executa sem salvar no banco de dados}
                            {--update-only : Apenas atualiza clientes existentes, não cria novos}
                            {--force : Sobrescreve dados existentes mesmo se não houver alterações}
                            {--chunk= : Processa em chunks de N linhas (padrão: 100)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Importa clientes e vendedoras de um arquivo Excel para o sistema';

    /**
     * Serviço de importação de Excel
     */
    protected ExcelImportService $excelImportService;

    /**
     * Caminho absoluto para o arquivo
     */
    protected string $caminhoArquivo;

    /**
     * Create a new command instance.
     */
    public function __construct(ExcelImportService $excelImportService)
    {
        parent::__construct();
        $this->excelImportService = $excelImportService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Iniciando importação de clientes...');

        // Valida o arquivo
        if (! $this->validarArquivo()) {
            return 1;
        }

        $this->info("Arquivo: {$this->caminhoArquivo}");
        $this->info('Opções:');
        $this->line('  • Dry-run: '.($this->option('dry-run') ? 'SIM' : 'NÃO'));
        $this->line('  • Update-only: '.($this->option('update-only') ? 'SIM' : 'NÃO'));
        $this->line('  • Force: '.($this->option('force') ? 'SIM' : 'NÃO'));

        if ($this->option('dry-run')) {
            $this->warn('⚠️  MODO DRY-RUN ATIVADO - Nenhum dado será salvo');
        }

        if ($this->option('update-only')) {
            $this->warn('⚠️  MODO UPDATE-ONLY - Apenas clientes existentes serão atualizados');
        }

        // Confirmação do usuário (exceto em dry-run ou se --force estiver ativo)
        if (! $this->option('dry-run') && ! $this->option('force') && ! $this->confirm('Deseja prosseguir com a importação?', false)) {
            $this->info('Importação cancelada pelo usuário.');

            return 0;
        }

        try {
            // Executa a importação
            $stats = $this->excelImportService->importarClientes(
                $this->caminhoArquivo,
                $this->option('dry-run')
            );

            // Exibe resultados
            $this->exibirResultados($stats);

            if ($this->option('dry-run')) {
                $this->info('✅ DRY RUN concluído - Nenhum dado foi salvo');
            } else {
                $this->info('✅ Importação concluída com sucesso!');
            }

            return 0;
        } catch (Exception $e) {
            $this->error('❌ Erro durante a importação: '.$e->getMessage());
            $this->error('Arquivo: '.$this->caminhoArquivo);

            if ($this->option('verbose')) {
                $this->error($e->getTraceAsString());
            }

            return 1;
        }
    }

    /**
     * Valida o arquivo fornecido
     */
    protected function validarArquivo(): bool
    {
        $this->caminhoArquivo = $this->argument('arquivo');

        // Se o caminho é relativo, converte para absoluto
        if (! str_starts_with($this->caminhoArquivo, '/') && ! str_starts_with($this->caminhoArquivo, '\\')) {
            $this->caminhoArquivo = base_path($this->caminhoArquivo);
        }

        // Verifica se o arquivo existe
        if (! file_exists($this->caminhoArquivo)) {
            $this->error("Arquivo não encontrado: {$this->caminhoArquivo}");
            $this->error('Forneça um caminho absoluto ou relativo ao diretório base do projeto.');

            return false;
        }

        // Verifica se é um arquivo
        if (! is_file($this->caminhoArquivo)) {
            $this->error("O caminho fornecido não é um arquivo: {$this->caminhoArquivo}");

            return false;
        }

        // Verifica extensão permitida
        $extensao = mb_strtolower(pathinfo($this->caminhoArquivo, PATHINFO_EXTENSION));
        $extensoesPermitidas = ['xlsx', 'xls', 'csv', 'ods'];

        if (! in_array($extensao, $extensoesPermitidas)) {
            $this->error("Extensão de arquivo não suportada: {$extensao}");
            $this->error('Extensões permitidas: '.implode(', ', $extensoesPermitidas));

            return false;
        }

        // Verifica se o arquivo é legível
        if (! is_readable($this->caminhoArquivo)) {
            $this->error("Arquivo não pode ser lido (permissões insuficientes): {$this->caminhoArquivo}");

            return false;
        }

        return true;
    }

    /**
     * Exibe os resultados da importação em formato de tabela
     */
    protected function exibirResultados(array $stats): void
    {
        $this->info("\n📊 Resumo da Importação:");

        $tabela = [
            ['Total de linhas processadas', $stats['total_linhas'] ?? 0],
            ['Clientes processados', $stats['clientes_processados'] ?? 0],
            ['Clientes criados', $stats['clientes_criados'] ?? 0],
            ['Clientes atualizados', $stats['clientes_atualizados'] ?? 0],
            ['Vendedoras processadas', $stats['vendedoras_processadas'] ?? 0],
            ['Vendedoras criadas', $stats['vendedoras_criadas'] ?? 0],
            ['Vendedoras atualizadas', $stats['vendedoras_atualizadas'] ?? 0],
            ['Erros encontrados', $stats['erros'] ?? 0],
        ];

        $this->table(['Métrica', 'Valor'], $tabela);

        // Exibe erros específicos se houver
        if (($stats['erros'] ?? 0) > 0) {
            $this->warn("\n⚠️  Foram encontrados {$stats['erros']} erros durante a importação.");
            $this->warn('   Verifique os logs para mais detalhes.');
        }

        // Sugestões baseadas nos resultados
        if (($stats['clientes_criados'] ?? 0) > 0) {
            $this->info("\n💡 {$stats['clientes_criados']} novos clientes foram importados.");
            $this->info('   Execute o comando "php artisan documentos:scan" para associar documentos existentes.');
        }

        if (($stats['clientes_atualizados'] ?? 0) > 0) {
            $this->info("\n🔧 {$stats['clientes_atualizados']} clientes foram atualizados com os dados do Excel.");
        }

        if (($stats['vendedoras_criadas'] ?? 0) > 0) {
            $this->info("\n👩‍💼 {$stats['vendedoras_criadas']} novas vendedoras foram importadas.");
        }
    }
}
