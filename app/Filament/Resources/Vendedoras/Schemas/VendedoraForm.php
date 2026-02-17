<?php

declare(strict_types=1);

namespace App\Filament\Resources\Vendedoras\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

final class VendedoraForm
{
    public static function configure(Schema $schema, ?object $record = null): Schema
    {
        return $schema
            ->components([
                TextInput::make('nome')
                    ->label('Nome')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('E-mail')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Select::make('user_id')
                    ->label('Usuário Associado')
                    ->relationship(
                        name: 'user',
                        titleAttribute: 'name',
                        modifyQueryUsing: function ($query) use ($record) {
                            // Permitir usuários sem vendedora OU o usuário já associado a esta vendedora (se houver)
                            $userId = $record?->user_id;

                            return $query->where(function ($q) use ($userId) {
                                $q->whereDoesntHave('vendedora');
                                if ($userId) {
                                    $q->orWhere('id', $userId);
                                }
                            });
                        }
                    )
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->rules([
                        'nullable',
                        'integer',
                        Rule::unique('vendedoras', 'user_id')->ignore($record?->id),
                    ])
                    ->helperText('Associe esta vendedora a um usuário para permitir login. Deixe em branco para não associar.'),
                Toggle::make('ativo')
                    ->label('Ativa')
                    ->default(true)
                    ->required(),
            ]);
    }
}
