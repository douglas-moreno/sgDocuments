<?php

declare(strict_types=1);

namespace App\Filament\Resources\Documentos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class DocumentosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('cliente.nome')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tipoDocumento.nome')
                    ->label('Tipo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ano_referencia')
                    ->label('Ano')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nome_arquivo')
                    ->label('Arquivo')
                    ->searchable()
                    ->sortable()
                    ->limit(30),
                TextColumn::make('data_validade')
                    ->label('Validade')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn ($record) => match ($record->status) {
                        'vencido' => 'danger',
                        'a_vencer' => 'warning',
                        default => null,
                    }),
                \Filament\Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'valido',
                        'danger' => 'vencido',
                        'warning' => 'a_vencer',
                        'gray' => 'ausente',
                    ])
                    ->icons([
                        'heroicon-o-check-circle' => 'valido',
                        'heroicon-o-x-circle' => 'vencido',
                        'heroicon-o-clock' => 'a_vencer',
                        'heroicon-o-document-minus' => 'ausente',
                    ])
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Atualizado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('cliente')
                    ->relationship('cliente', 'nome')
                    ->searchable()
                    ->preload(),
                \Filament\Tables\Filters\SelectFilter::make('tipoDocumento')
                    ->relationship('tipoDocumento', 'nome')
                    ->searchable()
                    ->preload(),
                \Filament\Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'valido' => 'Válido',
                        'vencido' => 'Vencido',
                        'ausente' => 'Ausente',
                        'a_vencer' => 'A Vencer',
                    ]),
                \Filament\Tables\Filters\Filter::make('data_validade')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('validade_de')
                            ->label('De'),
                        \Filament\Forms\Components\DatePicker::make('validade_ate')
                            ->label('Até'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['validade_de'], fn ($q, $date) => $q->where('data_validade', '>=', $date))
                            ->when($data['validade_ate'], fn ($q, $date) => $q->where('data_validade', '<=', $date));
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
