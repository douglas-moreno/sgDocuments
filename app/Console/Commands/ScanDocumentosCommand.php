<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Vendedora;
use App\Services\AliasMappingService;
use App\Services\DocumentStatusService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class ScanDocumentosCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'documentos:scan
                            {--path= : Caminho específico para scan (sobrescreve configuração)}
                            {--vendedora= : Nome ou ID da vendedora para filtrar}
                            {--cliente= : Nome ou ID do cliente para filtrar}
                            {--dry-run : Executa sem salvar no banco de dados}
                            {--force : Força re-scan mesmo se arquivo já registrado}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scaneia o diretório de rede e importa documentos para o sistema';

    /**
     * Serviço de mapeamento de aliases
     */
    protected AliasMappingService $aliasMappingService;

    /**
     * Serviço de cálculo de status
     */
    protected DocumentStatusService $documentStatusService;

    /**
     * Caminho base para scan
     */
    protected string $basePath;

    /**
     * Estatísticas da execução
     */
    protected array $stats = [
        'pastas_processadas' => 0,
        'arquivos_processados' => 0,
        'documentos_criados' => 0,
        'documentos_atualizados' => 0,
        'erros' => 0,
    ];

    /**
     * Create a new command instance.
     */
    public function __construct(
        AliasMappingService $aliasMappingService,
        DocumentStatusService $documentStatusService
    ) {
        parent::__construct();
        $this->aliasMappingService = $aliasMappingService;
        $this->documentStatusService = $documentStatusService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Iniciando scan de documentos...');

        // Determina o caminho base
        $this->determinarCaminhoBase();

        // Verifica se o diretório existe
        if (! is_dir($this->basePath)) {
            $this->error("Diretório não encontrado: {$this->basePath}");
            $this->error('Configure o caminho em config/documentos.php ou use --path');

            return 1;
        }

        $this->info("Scan no diretório: {$this->basePath}");

        // Processa a estrutura de diretórios
        $this->processarEstrutura();

        // Atualiza status de todos os documentos processados
        if (! $this->option('dry-run')) {
            $this->info('Atualizando status dos documentos...');
            $stats = $this->documentStatusService->atualizarTodosStatus();
            $this->stats['status_atualizados'] = $stats['atualizados'];
        }

        // Exibe resumo
        $this->exibirResumo();

        if ($this->option('dry-run')) {
            $this->info('✅ DRY RUN concluído - Nenhum dado foi salvo');
        } else {
            $this->info('✅ Scan concluído com sucesso!');
        }

        return 0;
    }

    /**
     * Determina o caminho base para scan
     */
    protected function determinarCaminhoBase(): void
    {
        $this->basePath = $this->option('path') ?? config('documentos.caminho_rede');

        // Remove trailing slash se existir
        $this->basePath = mb_rtrim($this->basePath, '/\\');
    }

    /**
     * Processa a estrutura de diretórios
     */
    protected function processarEstrutura(): void
    {
        $estrutura = config('documentos.estrutura_pastas', 'vendedora/cliente/ano');

        switch ($estrutura) {
            case 'vendedora/cliente/ano':
                $this->processarEstruturaVendedoraClienteAno();
                break;
            case 'cliente/vendedora/ano':
                $this->processarEstruturaClienteVendedoraAno();
                break;
            default:
                $this->error("Estrutura de pastas não suportada: {$estrutura}");
                break;
        }
    }

    /**
     * Processa estrutura: vendedora/cliente/ano
     */
    protected function processarEstruturaVendedoraClienteAno(): void
    {
        $vendedorasDirs = scandir($this->basePath);

        foreach ($vendedorasDirs as $vendedoraDir) {
            if (in_array($vendedoraDir, ['.', '..'])) {
                continue;
            }

            $vendedoraPath = $this->basePath.'/'.$vendedoraDir;

            if (! is_dir($vendedoraPath)) {
                continue;
            }

            // Tenta encontrar ou criar vendedora
            $vendedora = $this->encontrarOuCriarVendedora($vendedoraDir);
            if (! $vendedora) {
                $this->warn("Não foi possível processar vendedora: {$vendedoraDir}");

                continue;
            }

            // Filtro por vendedora
            if ($this->option('vendedora') &&
                ! $this->correspondeFiltro($vendedora, $this->option('vendedora'))) {
                continue;
            }

            $this->info("Processando vendedora: {$vendedora->nome}");

            // Processa clientes da vendedora
            $clientesDirs = scandir($vendedoraPath);
            foreach ($clientesDirs as $clienteDir) {
                if (in_array($clienteDir, ['.', '..'])) {
                    continue;
                }

                $clientePath = $vendedoraPath.'/'.$clienteDir;

                if (! is_dir($clientePath)) {
                    continue;
                }

                // Tenta encontrar ou criar cliente
                $cliente = $this->encontrarOuCriarCliente($clienteDir, $vendedora->id, $clientePath);
                if (! $cliente) {
                    $this->warn("Não foi possível processar cliente: {$clienteDir}");

                    continue;
                }

                // Filtro por cliente
                if ($this->option('cliente') &&
                    ! $this->correspondeFiltro($cliente, $this->option('cliente'))) {
                    continue;
                }

                $this->info("  Processando cliente: {$cliente->nome}");

                // Processa anos do cliente
                $anosDirs = scandir($clientePath);
                foreach ($anosDirs as $anoDir) {
                    if (in_array($anoDir, ['.', '..'])) {
                        continue;
                    }

                    $anoPath = $clientePath.'/'.$anoDir;

                    if (! is_dir($anoPath) || ! is_numeric($anoDir)) {
                        continue;
                    }

                    $ano = (int) $anoDir;
                    $this->info("    Processando ano: {$ano}");

                    // Processa arquivos do ano
                    $this->processarArquivosDiretorio($anoPath, $cliente, $ano);
                }
            }

            $this->stats['pastas_processadas']++;
        }
    }

    /**
     * Processa estrutura: cliente/vendedora/ano (similar, mas invertido)
     */
    protected function processarEstruturaClienteVendedoraAno(): void
    {
        // Implementação similar mas com ordem invertida
        // Por simplicidade, vamos focar na estrutura principal
        $this->error('Estrutura cliente/vendedora/ano ainda não implementada');
    }

    /**
     * Processa arquivos em um diretório específico
     */
    protected function processarArquivosDiretorio(string $diretorio, Cliente $cliente, ?int $ano = null): void
    {
        $extensoes = config('documentos.extensoes_permitidas', []);
        $arquivos = scandir($diretorio);

        foreach ($arquivos as $arquivo) {
            if (in_array($arquivo, ['.', '..'])) {
                continue;
            }

            $caminhoCompleto = $diretorio.'/'.$arquivo;

            // Verifica se é arquivo
            if (! is_file($caminhoCompleto)) {
                continue;
            }

            // Verifica extensão
            $extensao = mb_strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));
            if (! empty($extensoes) && ! in_array($extensao, $extensoes)) {
                $this->warn("      Extensão não permitida: {$arquivo}");

                continue;
            }

            $this->stats['arquivos_processados']++;

            if ($this->option('verbose')) {
                $this->line("      Arquivo: {$arquivo}");
            }

            // Processa o arquivo
            $this->processarArquivo($caminhoCompleto, $arquivo, $cliente, $ano);
        }
    }

    /**
     * Processa um arquivo individual
     */
    protected function processarArquivo(string $caminhoCompleto, string $nomeArquivo, Cliente $cliente, ?int $ano = null): void
    {
        try {
            // Analisa o arquivo usando o serviço de aliases
            $analise = $this->aliasMappingService->analisarArquivo($nomeArquivo);

            $tipoDocumento = $analise['tipo_documento'];
            $anoReferencia = $analise['ano_referencia'] ?? $ano;
            $dataValidade = $analise['data_validade'];

            // Se não conseguiu identificar o tipo de documento
            if (! $tipoDocumento) {
                if ($this->option('verbose')) {
                    $this->warn("      Tipo de documento não identificado: {$nomeArquivo}");
                }

                return;
            }

            // Verifica se o documento já existe
            $documentoExistente = Documento::where('cliente_id', $cliente->id)
                ->where('tipo_documento_id', $tipoDocumento->id)
                ->where('nome_arquivo', $nomeArquivo)
                ->first();

            if ($documentoExistente && ! $this->option('force')) {
                if ($this->option('verbose')) {
                    $this->info("      Documento já existe: {$nomeArquivo}");
                }

                return;
            }

            // Prepara dados do documento
            $dadosDocumento = [
                'cliente_id' => $cliente->id,
                'tipo_documento_id' => $tipoDocumento->id,
                'ano_referencia' => $anoReferencia,
                'nome_arquivo' => $nomeArquivo,
                'caminho_arquivo' => $caminhoCompleto,
                'data_validade' => $dataValidade,
                'metadata' => [
                    'importado_em' => now()->toISOString(),
                    'caminho_absoluto' => realpath($caminhoCompleto),
                    'tamanho_bytes' => filesize($caminhoCompleto),
                ],
            ];

            if ($this->option('dry-run')) {
                $this->info("      [DRY RUN] Criaria documento: {$nomeArquivo} ({$tipoDocumento->nome})");
                $this->stats['documentos_criados']++;

                return;
            }

            // Cria ou atualiza o documento
            if ($documentoExistente) {
                $documentoExistente->update($dadosDocumento);
                $this->stats['documentos_atualizados']++;

                if ($this->option('verbose')) {
                    $this->info("      Documento atualizado: {$nomeArquivo}");
                }
            } else {
                Documento::create($dadosDocumento);
                $this->stats['documentos_criados']++;

                if ($this->option('verbose')) {
                    $this->info("      Documento criado: {$nomeArquivo}");
                }
            }

        } catch (Exception $e) {
            $this->stats['erros']++;
            $this->error("      Erro ao processar {$nomeArquivo}: ".$e->getMessage());

            if ($this->option('verbose')) {
                $this->error($e->getTraceAsString());
            }
        }
    }

    /**
     * Encontra ou cria uma vendedora com base no nome do diretório
     */
    protected function encontrarOuCriarVendedora(string $nomeDiretorio): ?Vendedora
    {
        // Remove espaços e caracteres especiais para melhor matching
        $nomeFormatado = $this->formatarNome($nomeDiretorio);
        $nomeSlug = Str::slug($nomeDiretorio);

        // Estratégia de matching prioritizando dados importados
        // 1. Tenta encontrar por código externo (se o diretório for numérico)
        if (is_numeric($nomeDiretorio)) {
            $vendedora = Vendedora::where('codigo_externo', $nomeDiretorio)->first();
            if ($vendedora) {
                return $vendedora;
            }
        }

        // 2. Tenta encontrar por nome exato (com diferentes formatações)
        $vendedora = Vendedora::where('nome', $nomeFormatado)
            ->orWhere('nome', 'like', "%{$nomeDiretorio}%")
            ->orWhere('nome', 'like', "%{$nomeFormatado}%")
            ->first();

        if ($vendedora) {
            return $vendedora;
        }

        // 3. Tenta encontrar por nome reduzido (se houver campo)
        // (Não há campo nome_reduzido em vendedoras, então pulamos)

        // 4. Se não encontrou e não é dry-run, cria uma nova
        if (! $this->option('dry-run')) {
            return Vendedora::create([
                'nome' => $nomeFormatado,
                'email' => $nomeSlug.'@empresa.com',
                'codigo_externo' => is_numeric($nomeDiretorio) ? $nomeDiretorio : null,
                'ativo' => true,
            ]);
        }

        // No dry-run, retorna um objeto mock
        return new Vendedora([
            'id' => 0,
            'nome' => $nomeFormatado,
            'email' => $nomeSlug.'@empresa.com',
            'codigo_externo' => is_numeric($nomeDiretorio) ? $nomeDiretorio : null,
            'ativo' => true,
        ]);
    }

    /**
     * Encontra ou cria um cliente com base no nome do diretório
     */
    protected function encontrarOuCriarCliente(string $nomeDiretorio, int $vendedoraId, string $pastaRaiz): ?Cliente
    {
        $nomeFormatado = $this->formatarNome($nomeDiretorio);

        // Estratégia de matching prioritizando dados importados
        // 1. Tenta encontrar por pasta raiz (já existente)
        $cliente = Cliente::where('pasta_raiz', $pastaRaiz)->first();
        if ($cliente) {
            return $cliente;
        }

        // 2. Tenta encontrar por código externo (se o diretório for numérico)
        if (is_numeric($nomeDiretorio)) {
            $cliente = Cliente::where('codigo_externo', $nomeDiretorio)
                ->where('vendedora_id', $vendedoraId)
                ->first();
            if ($cliente) {
                // Atualiza pasta_raiz se for diferente
                if ($cliente->pasta_raiz !== $pastaRaiz && ! $this->option('dry-run')) {
                    $cliente->pasta_raiz = $pastaRaiz;
                    $cliente->save();
                }

                return $cliente;
            }
        }

        // 3. Tenta encontrar por nome exato (dentro da mesma vendedora)
        $cliente = Cliente::where('vendedora_id', $vendedoraId)
            ->where(function ($query) use ($nomeDiretorio, $nomeFormatado) {
                $query->where('nome', $nomeFormatado)
                    ->orWhere('nome', 'like', "%{$nomeDiretorio}%")
                    ->orWhere('nome_reduzido', $nomeDiretorio)
                    ->orWhere('nome_reduzido', $nomeFormatado);
            })
            ->first();

        if ($cliente) {
            // Atualiza pasta_raiz se for diferente
            if ($cliente->pasta_raiz !== $pastaRaiz && ! $this->option('dry-run')) {
                $cliente->pasta_raiz = $pastaRaiz;
                $cliente->save();
            }

            return $cliente;
        }

        // 4. Se não encontrou e não é dry-run, cria um novo cliente
        if (! $this->option('dry-run')) {
            return Cliente::create([
                'vendedora_id' => $vendedoraId,
                'nome' => $nomeFormatado,
                'codigo' => Str::slug($nomeDiretorio),
                'codigo_externo' => is_numeric($nomeDiretorio) ? $nomeDiretorio : null,
                'pasta_raiz' => $pastaRaiz,
                'ativo' => true,
            ]);
        }

        // No dry-run, retorna um objeto mock
        return new Cliente([
            'id' => 0,
            'vendedora_id' => $vendedoraId,
            'nome' => $nomeFormatado,
            'pasta_raiz' => $pastaRaiz,
            'ativo' => true,
        ]);
    }

    /**
     * Formata um nome de diretório para um nome legível
     */
    protected function formatarNome(string $nomeDiretorio): string
    {
        // Remove underlines, hífens e converte para título
        $nome = str_replace(['_', '-'], ' ', $nomeDiretorio);

        return Str::title($nome);
    }

    /**
     * Verifica se um modelo corresponde ao filtro
     */
    protected function correspondeFiltro($modelo, string $filtro): bool
    {
        // Verifica por ID
        if (is_numeric($filtro) && $modelo->id === (int) $filtro) {
            return true;
        }

        // Verifica por nome
        if (mb_stripos($modelo->nome, $filtro) !== false) {
            return true;
        }

        // Verifica por código (se existir)
        if (property_exists($modelo, 'codigo') &&
            $modelo->codigo &&
            mb_stripos($modelo->codigo, $filtro) !== false) {
            return true;
        }

        return false;
    }

    /**
     * Exibe resumo da execução
     */
    protected function exibirResumo(): void
    {
        $this->info("\n📊 Resumo do Scan:");
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Pastas processadas', $this->stats['pastas_processadas']],
                ['Arquivos processados', $this->stats['arquivos_processados']],
                ['Documentos criados', $this->stats['documentos_criados']],
                ['Documentos atualizados', $this->stats['documentos_atualizados']],
                ['Erros', $this->stats['erros']],
                isset($this->stats['status_atualizados'])
                    ? ['Status atualizados', $this->stats['status_atualizados']]
                    : ['Status atualizados', 'N/A (dry-run)'],
            ]
        );
    }
}
