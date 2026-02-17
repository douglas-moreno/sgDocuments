<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Documento;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

final class DocumentsAVencerWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        return Documento::where('status', 'a_vencer')->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Documento::query()
                    ->where('status', 'a_vencer')
                    ->with(['cliente', 'tipoDocumento'])
                    ->orderBy('data_validade')
            )
            ->columns([
                Tables\Columns\TextColumn::make('cliente.nome')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tipoDocumento.nome')
                    ->label('Tipo')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('data_validade')
                    ->label('Vencimento')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color('warning'),
                Tables\Columns\TextColumn::make('nome_arquivo')
                    ->label('Arquivo')
                    ->searchable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Atualizado')
                    ->since()
                    ->sortable(),
            ])
            ->actions([])
            ->emptyStateHeading('Nenhum documento a vencer')
            ->emptyStateDescription('Todos os documentos estão válidos!')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
