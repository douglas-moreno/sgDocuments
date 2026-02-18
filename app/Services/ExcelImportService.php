<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\ClienteImportDto;
use App\DTOs\VendedoraImportDto;
use App\Models\Cliente;
use App\Models\Vendedora;
use DateTimeImmutable;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

final class ExcelImportService
{
    private array $stats = [
        'total_linhas' => 0,
        'clientes_processados' => 0,
        'clientes_criados' => 0,
        'clientes_atualizados' => 0,
        'vendedoras_processadas' => 0,
        'vendedoras_criadas' => 0,
        'vendedoras_atualizadas' => 0,
        'erros' => 0,
    ];

    private Collection $vendedorasCache;

    public function __construct()
    {
        $this->vendedorasCache = collect();
    }

    public function importarClientes(string $caminhoArquivo, bool $dryRun = false): array
    {
        $this->resetStats();

        try {
            // Carrega todas as vendedoras existentes para cache
            $this->carregarVendedorasCache();

            // Importa o arquivo Excel
            $planilha = Excel::toCollection(new class implements ToCollection, WithHeadingRow
            {
                public function collection(Collection $collection)
                {
                    return $collection;
                }
            }, $caminhoArquivo);

            $linhas = $planilha->first();

            if ($linhas->isEmpty()) {
                throw new RuntimeException('O arquivo Excel está vazio ou não contém dados.');
            }

            $this->stats['total_linhas'] = $linhas->count();

            // Processa cada linha
            foreach ($linhas as $linha) {
                $this->processarLinha($linha->toArray(), $dryRun);
            }

            return $this->stats;
        } catch (Exception $e) {
            Log::error('Erro na importação de clientes: '.$e->getMessage(), [
                'arquivo' => $caminhoArquivo,
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    private function processarLinha(array $dadosLinha, bool $dryRun): void
    {
        try {
            Log::debug('Processando linha', ['dados' => array_keys($dadosLinha)]);
            // Converte dados da linha para DTOs
            $clienteDto = ClienteImportDto::fromArray($dadosLinha);
            Log::debug('Cliente DTO', ['codigo_externo' => $clienteDto->codigoExterno, 'nome' => $clienteDto->nome, 'cnpj' => $clienteDto->cnpj]);
            $vendedoraDto = VendedoraImportDto::fromClienteImportDto($clienteDto);
            Log::debug('Vendedora DTO', ['codigo_externo' => $vendedoraDto->codigoExterno, 'nome' => $vendedoraDto->nome]);

            // Processa vendedora
            $vendedora = $this->processarVendedora($vendedoraDto, $dryRun);

            // Processa cliente
            $this->processarCliente($clienteDto, $vendedora, $dryRun);

            $this->stats['clientes_processados']++;
        } catch (Exception $e) {
            $this->stats['erros']++;
            Log::warning('Erro ao processar linha: '.$e->getMessage(), [
                'dados' => $dadosLinha,
            ]);
        }
    }

    private function processarVendedora(VendedoraImportDto $dto, bool $dryRun): ?Vendedora
    {
        $this->stats['vendedoras_processadas']++;

        // Tenta encontrar vendedora por código externo
        $vendedora = $this->vendedorasCache->firstWhere('codigo_externo', $dto->codigoExterno);

        // Se não encontrou, tenta por nome
        if (! $vendedora && $dto->nome) {
            $vendedora = $this->vendedorasCache->firstWhere('nome', $dto->nome);
        }

        if ($vendedora) {
            // Atualiza dados se necessário
            $atualizado = false;
            if ($dto->codigoExterno && $vendedora->codigo_externo !== $dto->codigoExterno) {
                $vendedora->codigo_externo = $dto->codigoExterno;
                $atualizado = true;
            }
            if ($dto->nome && $vendedora->nome !== $dto->nome) {
                $vendedora->nome = $dto->nome;
                $atualizado = true;
            }
            if ($dto->email && $vendedora->email !== $dto->email) {
                $vendedora->email = $dto->email;
                $atualizado = true;
            }
            if ($dto->telefone && $vendedora->telefone !== $dto->telefone) {
                $vendedora->telefone = $dto->telefone;
                $atualizado = true;
            }
            if ($dto->dataNascimento && $vendedora->data_nascimento !== $dto->dataNascimento) {
                $vendedora->data_nascimento = $dto->dataNascimento;
                $atualizado = true;
            }
            if ($dto->endereco && $vendedora->endereco !== $dto->endereco) {
                $vendedora->endereco = $dto->endereco;
                $atualizado = true;
            }

            if ($atualizado && ! $dryRun) {
                $vendedora->save();
                $this->stats['vendedoras_atualizadas']++;
            }

            return $vendedora;
        }

        // Cria nova vendedora
        if (! $dryRun) {
            $vendedora = Vendedora::create([
                'nome' => $dto->nome,
                'email' => $dto->email ?? $this->gerarEmailVendedora($dto),
                'codigo_externo' => $dto->codigoExterno,
                'telefone' => $dto->telefone,
                'data_nascimento' => $dto->dataNascimento,
                'endereco' => $dto->endereco,
                'ativo' => true,
            ]);

            $this->vendedorasCache->push($vendedora);
            $this->stats['vendedoras_criadas']++;
        } else {
            // No dry-run, retorna um objeto mock
            $vendedora = new Vendedora([
                'id' => 0,
                'nome' => $dto->nome,
                'email' => $dto->email ?? $this->gerarEmailVendedora($dto),
                'codigo_externo' => $dto->codigoExterno,
                'ativo' => true,
            ]);
            $this->stats['vendedoras_criadas']++;
        }

        return $vendedora;
    }

    private function processarCliente(ClienteImportDto $dto, ?Vendedora $vendedora, bool $dryRun): void
    {
        Log::debug('Buscando cliente', ['codigo_externo' => $dto->codigoExterno, 'cnpj' => $dto->cnpj, 'nome' => $dto->nome, 'vendedora_id' => $vendedora?->id]);
        // Tenta encontrar cliente por código externo
        $cliente = Cliente::where('codigo_externo', $dto->codigoExterno)->first();

        // Se não encontrou, tenta por CNPJ
        if (! $cliente && $dto->cnpj) {
            $cliente = Cliente::where('cnpj', $dto->cnpj)->first();
        }

        // Se não encontrou, tenta por nome e vendedora
        if (! $cliente && $vendedora) {
            $cliente = Cliente::where('nome', $dto->nome)
                ->where('vendedora_id', $vendedora->id)
                ->first();
        }

        Log::debug('Resultado busca cliente', ['encontrou' => ! is_null($cliente), 'cliente_id' => $cliente?->id]);

        $dadosCliente = [
            'vendedora_id' => $vendedora?->id,
            'nome' => $dto->nome,
            'codigo_externo' => $dto->codigoExterno,
            'cnpj' => $dto->cnpj,
            'segmento' => $dto->segmento,
            'categoria_cliente' => $dto->categoriaCliente,
            'categoria_cliente2' => $dto->categoriaCliente2,
            'nome_reduzido' => $dto->nomeReduzido,
            'observacoes' => $dto->observacoes,
            'endereco' => $dto->endereco,
            'bairro' => $dto->bairro,
            'cidade' => $dto->cidade,
            'estado' => $dto->estado,
            'cep' => $dto->cep,
            'telefone' => $dto->telefone,
            'email' => $dto->email,
            'primeira_compra' => $dto->primeiraCompra ? $this->parseData($dto->primeiraCompra) : null,
            'ultima_compra' => $dto->ultimaCompra ? $this->parseData($dto->ultimaCompra) : null,
            'ativo' => mb_strtolower((string) $dto->status) === 'ativo',
        ];

        if ($cliente) {
            // Atualiza cliente existente
            $atualizado = false;
            foreach ($dadosCliente as $campo => $valor) {
                if ($valor !== $cliente->$campo) {
                    $cliente->$campo = $valor;
                    $atualizado = true;
                }
            }

            if ($atualizado && ! $dryRun) {
                $cliente->save();
                $this->stats['clientes_atualizados']++;
            }
        } else {
            Log::debug('Criando novo cliente (dryRun='.($dryRun ? 'true' : 'false').')', ['nome' => $dto->nome, 'codigo_externo' => $dto->codigoExterno]);
            // Cria novo cliente
            if (! $dryRun) {
                // Adiciona pasta_raiz padrão (pode ser atualizada posteriormente pelo scan)
                $dadosCliente['pasta_raiz'] = $this->gerarPastaRaiz($dto, $vendedora);
                $dadosCliente['codigo'] = $dto->codigoExterno ?? $this->gerarCodigo($dto);

                Cliente::create($dadosCliente);
                $this->stats['clientes_criados']++;
            } else {
                $this->stats['clientes_criados']++;
            }
        }
    }

    private function carregarVendedorasCache(): void
    {
        $this->vendedorasCache = Vendedora::all();
    }

    private function gerarEmailVendedora(VendedoraImportDto $dto): string
    {
        $base = $dto->codigoExterno ?? mb_strtolower(mb_ereg_replace('[^a-zA-Z0-9]', '', $dto->nome));

        return $base.'@empresa.com';
    }

    private function gerarPastaRaiz(ClienteImportDto $dto, ?Vendedora $vendedora): string
    {
        // Lógica para gerar pasta raiz baseada no código ou nome
        // Pode ser personalizada conforme a estrutura de pastas da rede
        $nomePasta = $dto->codigoExterno ?? mb_strtolower(mb_ereg_replace('[^a-zA-Z0-9]', '-', $dto->nome));
        $vendedoraPasta = $vendedora?->codigo_externo ?? $vendedora?->nome ?? 'geral';

        return "/{$vendedoraPasta}/{$nomePasta}";
    }

    private function gerarCodigo(ClienteImportDto $dto): string
    {
        return $dto->codigoExterno ?? mb_strtolower(mb_substr(mb_ereg_replace('[^a-zA-Z0-9]', '', $dto->nome), 0, 10));
    }

    private function parseData(?string $data): ?string
    {
        if (empty($data)) {
            return null;
        }

        try {
            // Tenta vários formatos de data
            $formats = ['d/m/Y', 'm/d/Y', 'Y-m-d', 'Y/m/d'];
            foreach ($formats as $format) {
                $date = DateTimeImmutable::createFromFormat($format, $data);
                if ($date !== false) {
                    return $date->format('Y-m-d');
                }
            }

            // Se não conseguir, retorna null
            return null;
        } catch (Exception $e) {
            return null;
        }
    }

    private function resetStats(): void
    {
        $this->stats = [
            'total_linhas' => 0,
            'clientes_processados' => 0,
            'clientes_criados' => 0,
            'clientes_atualizados' => 0,
            'vendedoras_processadas' => 0,
            'vendedoras_criadas' => 0,
            'vendedoras_atualizadas' => 0,
            'erros' => 0,
        ];
    }
}
