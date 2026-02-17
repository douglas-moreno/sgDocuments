<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\DocumentStatusService;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

final class AtualizarStatusDocumentosJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * ID da vendedora para filtrar (opcional)
     */
    public ?int $vendedoraId;

    /**
     * ID do cliente para filtrar (opcional)
     */
    public ?int $clienteId;

    /**
     * Create a new job instance.
     */
    public function __construct(?int $vendedoraId = null, ?int $clienteId = null)
    {
        $this->vendedoraId = $vendedoraId;
        $this->clienteId = $clienteId;
    }

    /**
     * Execute the job.
     */
    public function handle(DocumentStatusService $documentStatusService): void
    {
        Log::info('Iniciando job de atualização de status de documentos', [
            'vendedora_id' => $this->vendedoraId,
            'cliente_id' => $this->clienteId,
        ]);

        try {
            if ($this->clienteId) {
                // Atualizar apenas documentos de um cliente específico
                $documentosIds = \App\Models\Documento::where('cliente_id', $this->clienteId)
                    ->pluck('id')
                    ->toArray();

                $resultado = $documentStatusService->atualizarStatusEmLote($documentosIds);

                Log::info('Status atualizados para cliente específico', [
                    'cliente_id' => $this->clienteId,
                    'atualizados' => $resultado['atualizados'],
                    'total' => $resultado['total'],
                ]);
            } elseif ($this->vendedoraId) {
                // Atualizar documentos de uma vendedora específica
                $documentosIds = \App\Models\Documento::whereHas('cliente', function ($query) {
                    $query->where('vendedora_id', $this->vendedoraId);
                })->pluck('id')->toArray();

                $resultado = $documentStatusService->atualizarStatusEmLote($documentosIds);

                Log::info('Status atualizados para vendedora específica', [
                    'vendedora_id' => $this->vendedoraId,
                    'atualizados' => $resultado['atualizados'],
                    'total' => $resultado['total'],
                ]);
            } else {
                // Atualizar todos os documentos
                $resultado = $documentStatusService->atualizarTodosStatus();

                Log::info('Status atualizados para todos os documentos', [
                    'processados' => $resultado['processados'],
                    'atualizados' => $resultado['atualizados'],
                    'total' => $resultado['total'],
                ]);
            }
        } catch (Exception $e) {
            Log::error('Erro ao atualizar status de documentos', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }
}
