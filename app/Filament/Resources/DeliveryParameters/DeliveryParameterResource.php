<?php

namespace App\Filament\Resources\DeliveryParameters;

use App\Filament\Resources\BaseAclResource;
use App\Filament\Resources\DeliveryParameters\Pages\ManageDeliveryParameters;
use App\Models\DeliveryParameter;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeliveryParameterResource extends BaseAclResource
{
    protected static ?string $model = DeliveryParameter::class;

    protected static string $permissionEntity = 'delivery-parameters';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;
    protected static string|null|\UnitEnum $navigationGroup = 'Vendas';

    protected static ?string $recordTitleAttribute = 'id';
    protected static ?string $modelLabel = 'Tarifa de entrega';
    protected static ?string $pluralModelLabel = 'Tarifas de entrega';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('max_radius_km')
                    ->label('Raio maximo (km)')
                    ->numeric()
                    ->required()
                    ->minValue(0.1),

                TextInput::make('price_per_km')
                    ->label('Preco por km')
                    ->numeric()
                    ->required()
                    ->minValue(0),

                TextInput::make('base_fee')
                    ->label('Taxa base')
                    ->numeric()
                    ->required()
                    ->minValue(0),

                TextInput::make('estimated_time_minutes')
                    ->label('Tempo por km (min)')
                    ->helperText('Usado para calcular o tempo dinamico por entrega: distancia x minutos por km.')
                    ->numeric()
                    ->required()
                    ->minValue(1),

                Toggle::make('is_active')
                    ->label('Ativo')
                    ->default(true)
                    ->required(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('max_radius_km')->label('Raio maximo (km)'),
                TextEntry::make('price_per_km')->label('Preco por km')->money('BRL'),
                TextEntry::make('base_fee')->label('Taxa base')->money('BRL'),
                TextEntry::make('estimated_time_minutes')->label('Tempo por km (min)'),
                IconEntry::make('is_active')->label('Ativo')->boolean(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('max_radius_km')
                    ->label('Raio maximo (km)')
                    ->numeric(2)
                    ->sortable(),
                TextColumn::make('price_per_km')
                    ->label('Preco por km')
                    ->money('BRL')
                    ->sortable(),
                TextColumn::make('base_fee')
                    ->label('Taxa base')
                    ->money('BRL')
                    ->sortable(),
                TextColumn::make('estimated_time_minutes')
                    ->label('Tempo por km (min)')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDeliveryParameters::route('/'),
        ];
    }
}
