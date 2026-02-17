<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Widgets\DocumentosStatsWidget;
use App\Filament\Widgets\DocumentsAVencerWidget;
use App\Filament\Widgets\DocumentsVencidosWidget;
use Filament\Pages\Dashboard as BaseDashboard;

final class DashboardDocumentos extends BaseDashboard
{
    public function getWidgets(): array
    {
        return [
            DocumentosStatsWidget::class,
            DocumentsVencidosWidget::class,
            DocumentsAVencerWidget::class,
        ];
    }
}
