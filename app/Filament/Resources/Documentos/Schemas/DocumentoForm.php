<?php

declare(strict_types=1);

namespace App\Filament\Resources\Documentos\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

final class DocumentoForm
{
    public static function configure(Schema $schema): Schema
    {
        $user = Auth::user();
        $isAdmin = $user?->isAdmin() ?? false;
        $vendedoraId = $user?->vendedora?->id;

        return $schema
            ->components([
                Select::make('cliente_id')
                    ->relationship(
                        name: 'cliente',
                        titleAttribute: 'nome',
                        modifyQueryUsing: function ($query) use ($isAdmin, $vendedoraId) {
                            if (! $isAdmin && $vendedoraId) {
                                // Filtrar clientes da vendedora do usuário
                                $query->where('vendedora_id', $vendedoraId);
                            }

                            // Admin: sem filtro
                            return $query;
                        }
                    )
                    ->label('Cliente')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function ($state, $set) {
                        if ($state) {
                            // Preenche automaticamente a pasta raiz do cliente?
                        }
                    }),
                Select::make('tipo_documento_id')
                    ->relationship('tipoDocumento', 'nome')
                    ->label('Tipo de Documento')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live(),
                TextInput::make('ano_referencia')
                    ->label('Ano de Referência')
                    ->numeric()
                    ->minValue(2000)
                    ->maxValue(2100),
                TextInput::make('nome_arquivo')
                    ->label('Nome do Arquivo')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Nome do arquivo físico'),
                TextInput::make('caminho_arquivo')
                    ->label('Caminho do Arquivo')
                    ->required()
                    ->maxLength(1000)
                    ->helperText('Caminho absoluto na rede')
                    ->columnSpanFull(),
                DatePicker::make('data_emissao')
                    ->label('Data de Emissão')
                    ->displayFormat('d/m/Y'),
                DatePicker::make('data_validade')
                    ->label('Data de Validade')
                    ->displayFormat('d/m/Y'),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'valido' => 'Válido',
                        'vencido' => 'Vencido',
                        'ausente' => 'Ausente',
                        'a_vencer' => 'A Vencer',
                    ])
                    ->default('valido')
                    ->required(),
                KeyValue::make('metadata')
                    ->label('Metadados')
                    ->keyLabel('Chave')
                    ->valueLabel('Valor')
                    ->columnSpanFull(),
            ]);
    }
}
