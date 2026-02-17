<?php

declare(strict_types=1);

namespace App\Filament\Resources\Clientes\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

final class ClienteForm
{
    public static function configure(Schema $schema): Schema
    {
        $user = Auth::user();
        $isAdmin = $user?->isAdmin() ?? false;
        $vendedoraId = $user?->vendedora?->id;

        return $schema
            ->components([
                // Campo vendedora_id: para admin é select, para vendedor é hidden
                $isAdmin ?
                Select::make('vendedora_id')
                    ->relationship('vendedora', 'nome')
                    ->label('Vendedora')
                    ->required()
                    ->searchable()
                    ->preload()
                :
                Hidden::make('vendedora_id')
                    ->default($vendedoraId)
                    ->required(),
                TextInput::make('nome')
                    ->label('Nome')
                    ->required()
                    ->maxLength(255),
                TextInput::make('codigo')
                    ->label('Código')
                    ->unique(ignoreRecord: true)
                    ->maxLength(50),
                TextInput::make('pasta_raiz')
                    ->label('Pasta Raiz')
                    ->required()
                    ->maxLength(500)
                    ->helperText('Caminho absoluto ou relativo na rede'),
                Toggle::make('ativo')
                    ->label('Ativo')
                    ->default(true)
                    ->required(),
            ]);
    }
}
