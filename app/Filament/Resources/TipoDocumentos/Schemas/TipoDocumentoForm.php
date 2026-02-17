<?php

declare(strict_types=1);

namespace App\Filament\Resources\TipoDocumentos\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

final class TipoDocumentoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('codigo')
                    ->label('Código')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(50)
                    ->helperText('Identificador único (ex: cnpj, crt)'),
                TextInput::make('nome')
                    ->label('Nome')
                    ->required()
                    ->maxLength(255),
                Toggle::make('obrigatorio')
                    ->label('Obrigatório')
                    ->default(false)
                    ->required(),
                Toggle::make('possui_validade')
                    ->label('Possui Validade')
                    ->default(false)
                    ->required()
                    ->live(),
                TextInput::make('dias_alerta')
                    ->label('Dias para Alerta')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(365)
                    ->default(30)
                    ->helperText('Número de dias antes do vencimento para alerta')
                    ->visible(fn ($get) => $get('possui_validade')),
                KeyValue::make('aliases')
                    ->label('Aliases/Nomes Alternativos')
                    ->keyLabel('Alias')
                    ->valueLabel('Descrição')
                    ->helperText('Palavras-chave para identificar este tipo de documento nos nomes de arquivo')
                    ->columnSpanFull(),
                Toggle::make('ativo')
                    ->label('Ativo')
                    ->default(true)
                    ->required(),
            ]);
    }
}
