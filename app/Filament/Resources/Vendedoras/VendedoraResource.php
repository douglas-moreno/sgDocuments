<?php

declare(strict_types=1);

namespace App\Filament\Resources\Vendedoras;

use App\Filament\Resources\Vendedoras\Pages\CreateVendedora;
use App\Filament\Resources\Vendedoras\Pages\EditVendedora;
use App\Filament\Resources\Vendedoras\Pages\ListVendedoras;
use App\Filament\Resources\Vendedoras\Schemas\VendedoraForm;
use App\Filament\Resources\Vendedoras\Tables\VendedorasTable;
use App\Models\Vendedora;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class VendedoraResource extends Resource
{
    protected static ?string $model = Vendedora::class;

    protected static string|UnitEnum|null $navigationGroup = 'Configurações';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return VendedoraForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VendedorasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVendedoras::route('/'),
            'create' => CreateVendedora::route('/create'),
            'edit' => EditVendedora::route('/{record}/edit'),
        ];
    }
}
