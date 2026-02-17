<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\Documentos\DocumentoResource;
use App\Services\DocumentStatusService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class DocumentosStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $statusService = app(DocumentStatusService::class);
        $estatisticas = $statusService->obterEstatisticasGerais();

        return [
            Stat::make('Total Clientes', $estatisticas['total_clientes'])
                ->description('Clientes ativos')
                ->descriptionIcon('heroicon-o-user-group')
                ->color('success'),

            Stat::make('Documentos Vencidos', $estatisticas['documentos_vencidos'])
                ->description('Necessitam atenção')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color('danger')
                ->url(DocumentoResource::getUrl('index', [
                    'tableFilters' => [
                        'status' => 'vencido',
                    ],
                ])),

            Stat::make('Documentos a Vencer', $estatisticas['documentos_a_vencer'])
                ->description('Próximos do vencimento')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning')
                ->url(DocumentoResource::getUrl('index', [
                    'tableFilters' => [
                        'status' => 'a_vencer',
                    ],
                ])),

            Stat::make('Clientes Incompletos', $estatisticas['clientes_incompletos'])
                ->description('Documentação pendente')
                ->descriptionIcon('heroicon-o-document-minus')
                ->color('gray')
                ->descriptionColor('danger'),

            Stat::make('Percentual Completos', $estatisticas['percentual_completos'].'%')
                ->description('Clientes com documentação completa')
                ->descriptionIcon('heroicon-o-check-circle')
                ->color($estatisticas['percentual_completos'] > 80 ? 'success' : ($estatisticas['percentual_completos'] > 60 ? 'warning' : 'danger')),
        ];
    }

    protected function getColumns(): int
    {
        return 3;
    }
}
