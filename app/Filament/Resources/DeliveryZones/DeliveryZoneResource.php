<?php

namespace App\Filament\Resources\DeliveryZones;

use App\Filament\Resources\BaseAclResource;
use App\Filament\Resources\DeliveryZones\Pages\ManageDeliveryZones;
use App\Models\DeliveryZone;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeliveryZoneResource extends BaseAclResource
{
    protected static ?string $model = DeliveryZone::class;

    protected static string $permissionEntity = 'delivery-zones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|null|\UnitEnum $navigationGroup = 'Vendas';

    protected static ?string $modelLabel = 'Bairro de entrega';

    protected static ?string $pluralModelLabel = 'Bairros de entrega';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Bairro')
                ->required()
                ->maxLength(120)
                ->rules([
                    fn (?DeliveryZone $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        $name = DeliveryZone::normalizeName((string) $value);
                        if ($name === '') {
                            $fail('Informe um nome de bairro válido.');

                            return;
                        }
                        if (DeliveryZone::query()->where('normalized_name', $name)
                            ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))->exists()) {
                            $fail('Este bairro já está cadastrado.');
                        }
                    },
                ]),
            TextInput::make('distance_km')
                ->label('Distância de referência (km)')
                ->helperText('Informe a distância usada pela loja para calcular o frete deste bairro.')
                ->numeric()
                ->minValue(0)
                ->maxValue(999999.99)
                ->step(0.01)
                ->required(),
            Toggle::make('is_active')->label('Atender este bairro')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Bairro')->searchable()->sortable(),
            TextColumn::make('distance_km')->label('Distância (km)')->numeric(2),
            IconColumn::make('is_active')->label('Ativo')->boolean(),
        ])->defaultSort('name')->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDeliveryZones::route('/')];
    }
}
