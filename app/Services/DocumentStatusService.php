<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Documento;
use Carbon\Carbon;

final class DocumentStatusService
{
    /**
     * Calcula o status de um documento com base em suas propriedades
     *
     * @return string Status calculado: 'valido', 'vencido', 'a_vencer', 'ausente'
     */
    public function calcularStatus(Documento $documento): string
    {
        // Se não há caminho de arquivo, considera ausente
        if (empty($documento->caminho_arquivo)) {
            return 'ausente';
        }

        // Se o tipo de documento não possui validade, considera válido
        if (! $documento->tipoDocumento || ! $documento->tipoDocumento->possui_validade) {
            return 'valido';
        }

        // Se não há data de validade, considera válido (mas sem controle de validade)
        if (! $documento->data_validade) {
            return 'valido';
        }

        $hoje = Carbon::today();
        $dataValidade = Carbon::parse($documento->data_validade);

        // Documento vencido
        if ($dataValidade->lt($hoje)) {
            return 'vencido';
        }

        // Documento a vencer (dentro do período de alerta)
        $diasAlerta = $documento->tipoDocumento->dias_alerta ?? config('documentos.dias_alerta_padrao', 30);
        $dataAlerta = $hoje->copy()->addDays($diasAlerta);

        if ($dataValidade->lte($dataAlerta)) {
            return 'a_vencer';
        }

        // Documento válido (ainda não está no período de alerta)
        return 'valido';
    }

    /**
     * Atualiza o status de um documento específico
     *
     * @return bool True se o status foi alterado
     */
    public function atualizarStatus(Documento $documento): bool
    {
        $novoStatus = $this->calcularStatus($documento);

        if ($documento->status !== $novoStatus) {
            $documento->status = $novoStatus;

            return $documento->save();
        }

        return false;
    }

    /**
     * Atualiza o status de múltiplos documentos em lote
     *
     * @param  array  $documentoIds  IDs dos documentos para atualizar
     * @return array Estatísticas: ['atualizados' => int, 'total' => int]
     */
    public function atualizarStatusEmLote(array $documentoIds): array
    {
        $total = count($documentoIds);
        $atualizados = 0;

        // Processa em chunks para evitar sobrecarga de memória
        foreach (array_chunk($documentoIds, 100) as $chunk) {
            $documentos = Documento::whereIn('id', $chunk)
                ->with('tipoDocumento')
                ->get();

            foreach ($documentos as $documento) {
                if ($this->atualizarStatus($documento)) {
                    $atualizados++;
                }
            }
        }

        return [
            'atualizados' => $atualizados,
            'total' => $total,
        ];
    }

    /**
     * Atualiza o status de todos os documentos do sistema
     *
     * @return array Estatísticas da operação
     */
    public function atualizarTodosStatus(): array
    {
        $total = Documento::count();
        $atualizados = 0;
        $processados = 0;

        Documento::with('tipoDocumento')
            ->chunkById(200, function ($documentos) use (&$atualizados, &$processados) {
                foreach ($documentos as $documento) {
                    $processados++;
                    if ($this->atualizarStatus($documento)) {
                        $atualizados++;
                    }
                }
            });

        return [
            'processados' => $processados,
            'atualizados' => $atualizados,
            'total' => $total,
        ];
    }

    /**
     * Verifica documentos vencidos e retorna estatísticas
     *
     * @param  int|null  $vendedoraId  Filtro por vendedora
     * @param  int|null  $clienteId  Filtro por cliente
     * @return array Estatísticas e lista de documentos
     */
    public function obterDocumentosVencidos(?int $vendedoraId = null, ?int $clienteId = null): array
    {
        $query = Documento::where('status', 'vencido')
            ->with(['cliente', 'tipoDocumento', 'cliente.vendedora']);

        if ($vendedoraId) {
            $query->whereHas('cliente', function ($q) use ($vendedoraId) {
                $q->where('vendedora_id', $vendedoraId);
            });
        }

        if ($clienteId) {
            $query->where('cliente_id', $clienteId);
        }

        $documentos = $query->get();

        return [
            'total' => $documentos->count(),
            'documentos' => $documentos,
        ];
    }

    /**
     * Verifica documentos a vencer (dentro do período de alerta)
     *
     * @param  int  $dias  Número de dias para considerar (usa padrão do tipo de documento se null)
     * @param  int|null  $vendedoraId  Filtro por vendedora
     * @param  int|null  $clienteId  Filtro por cliente
     * @return array Estatísticas e lista de documentos
     */
    public function obterDocumentosAVencer(?int $dias = null, ?int $vendedoraId = null, ?int $clienteId = null): array
    {
        $query = Documento::where('status', 'a_vencer')
            ->with(['cliente', 'tipoDocumento', 'cliente.vendedora']);

        if ($vendedoraId) {
            $query->whereHas('cliente', function ($q) use ($vendedoraId) {
                $q->where('vendedora_id', $vendedoraId);
            });
        }

        if ($clienteId) {
            $query->where('cliente_id', $clienteId);
        }

        $documentos = $query->get();

        return [
            'total' => $documentos->count(),
            'documentos' => $documentos,
        ];
    }

    /**
     * Verifica clientes com documentação incompleta (documentos obrigatórios ausentes)
     *
     * @param  int|null  $vendedoraId  Filtro por vendedora
     * @return array Estatísticas e lista de clientes
     */
    public function obterClientesIncompletos(?int $vendedoraId = null): array
    {
        // Obtém todos os tipos de documentos obrigatórios
        $tiposObrigatorios = \App\Models\TipoDocumento::where('obrigatorio', true)
            ->where('ativo', true)
            ->pluck('id');

        if ($tiposObrigatorios->isEmpty()) {
            return ['total' => 0, 'clientes' => []];
        }

        // Query para clientes ativos
        $query = \App\Models\Cliente::where('ativo', true)
            ->with(['vendedora', 'documentos.tipoDocumento']);

        if ($vendedoraId) {
            $query->where('vendedora_id', $vendedoraId);
        }

        $clientes = $query->get();
        $clientesIncompletos = [];

        foreach ($clientes as $cliente) {
            $documentosExistentes = $cliente->documentos
                ->whereIn('tipo_documento_id', $tiposObrigatorios)
                ->where('status', '!=', 'ausente')
                ->pluck('tipo_documento_id')
                ->unique();

            $tiposFaltantes = $tiposObrigatorios->diff($documentosExistentes);

            if ($tiposFaltantes->isNotEmpty()) {
                $clientesIncompletos[] = [
                    'cliente' => $cliente,
                    'tipos_faltantes' => \App\Models\TipoDocumento::whereIn('id', $tiposFaltantes)->get(),
                    'total_faltantes' => $tiposFaltantes->count(),
                ];
            }
        }

        return [
            'total' => count($clientesIncompletos),
            'clientes' => $clientesIncompletos,
        ];
    }

    /**
     * Calcula estatísticas gerais de documentação
     *
     * @param  int|null  $vendedoraId  Filtro por vendedora
     * @return array Estatísticas consolidadas
     */
    public function obterEstatisticasGerais(?int $vendedoraId = null): array
    {
        $queryCliente = \App\Models\Cliente::where('ativo', true);
        $queryDocumento = Documento::query();

        if ($vendedoraId) {
            $queryCliente->where('vendedora_id', $vendedoraId);
            $queryDocumento->whereHas('cliente', function ($q) use ($vendedoraId) {
                $q->where('vendedora_id', $vendedoraId);
            });
        }

        $totalClientes = $queryCliente->count();
        $totalDocumentos = $queryDocumento->count();

        $documentosVencidos = $this->obterDocumentosVencidos($vendedoraId);
        $documentosAVencer = $this->obterDocumentosAVencer(null, $vendedoraId);
        $clientesIncompletos = $this->obterClientesIncompletos($vendedoraId);

        return [
            'total_clientes' => $totalClientes,
            'total_documentos' => $totalDocumentos,
            'documentos_vencidos' => $documentosVencidos['total'],
            'documentos_a_vencer' => $documentosAVencer['total'],
            'clientes_incompletos' => $clientesIncompletos['total'],
            'percentual_completos' => $totalClientes > 0
                ? round((($totalClientes - $clientesIncompletos['total']) / $totalClientes) * 100, 2)
                : 0,
        ];
    }
}
