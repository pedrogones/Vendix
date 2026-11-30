<?php

namespace App\Filament\Resources\Deliveries;

use App\Filament\Resources\BaseAclResource;
use App\Filament\Resources\Deliveries\Pages\ManageDeliveries;
use App\Models\Delivery;
use App\Support\BrMasks;
use App\Services\Delivery\DeliveryPricingService;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class DeliveryResource extends BaseAclResource
{
    protected static ?string $model = Delivery::class;

    protected static string $permissionEntity = 'deliveries';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;
    protected static string|null|\UnitEnum $navigationGroup = 'Vendas';

    protected static ?string $recordTitleAttribute = 'customer_name';
    protected static ?string $modelLabel = 'Delivery';
    protected static ?string $pluralModelLabel = 'Deliveries';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('sale_id')
                    ->label('Venda')
                    ->relationship('sale', 'id')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->columnSpanFull(),

                TextInput::make('customer_name')
                    ->label('Nome do cliente')
                    ->required()
                    ->maxLength(255),

                BrMasks::phone(TextInput::make('customer_phone')
                    ->label('Telefone')
                    ->required()),

                TextInput::make('address')
                    ->label('Endereco')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                TextInput::make('neighborhood')
                    ->label('Bairro')
                    ->required()
                    ->maxLength(120),

                TextInput::make('distance_km')
                    ->label('Distancia (km)')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->live(onBlur: true)
                    ->afterStateHydrated(function ($state, callable $set): void {
                        self::syncDeliveryPreview($state, $set);
                    })
                    ->afterStateUpdated(function ($state, callable $set): void {
                        self::syncDeliveryPreview($state, $set);
                    })
                    ->rules([
                        static function (): Closure {
                            return function (string $attribute, mixed $value, Closure $fail): void {
                                $message = self::validateDistance($value);

                                if ($message !== null) {
                                    $fail($message);
                                }
                            };
                        },
                    ]),

                TextInput::make('delivery_fee')
                    ->label('Taxa de entrega')
                    ->numeric()
                    ->prefix('R$')
                    ->readOnly()
                    ->dehydrated()
                    ->required(),

                TextInput::make('estimated_time_minutes')
                    ->label('Tempo estimado (min)')
                    ->numeric()
                    ->readOnly()
                    ->dehydrated(false),

                Select::make('status')
                    ->label('Status')
                    ->options(Delivery::statusOptions())
                    ->default(Delivery::STATUS_PENDING)
                    ->required(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('sale_id')->label('Venda'),
                TextEntry::make('customer_name')->label('Cliente'),
                TextEntry::make('customer_phone')->label('Telefone'),
                TextEntry::make('address')->label('Endereco'),
                TextEntry::make('neighborhood')->label('Bairro'),
                TextEntry::make('distance_km')->label('Distancia (km)'),
                TextEntry::make('delivery_fee')->label('Taxa de entrega')->money('BRL'),
                TextEntry::make('estimated_time_minutes')->label('Tempo estimado (min)'),
                TextEntry::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (string $state): string => Delivery::statusOptions()[$state] ?? $state),
                TextEntry::make('created_at')->label('Criado em')->dateTime(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('customer_name')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('sale_id')
                    ->label('Venda')
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Cliente')
                    ->searchable(),
                TextColumn::make('customer_phone')
                    ->label('Telefone')
                    ->searchable(),
                TextColumn::make('distance_km')
                    ->label('Km')
                    ->numeric(2)
                    ->sortable(),
                TextColumn::make('delivery_fee')
                    ->label('Taxa')
                    ->money('BRL')
                    ->sortable(),
                TextColumn::make('estimated_time_minutes')
                    ->label('Tempo (min)')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Delivery::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        Delivery::STATUS_PENDING => 'gray',
                        Delivery::STATUS_PREPARING => 'warning',
                        Delivery::STATUS_OUT_FOR_DELIVERY => 'info',
                        Delivery::STATUS_DELIVERED => 'success',
                        Delivery::STATUS_CANCELED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Delivery::statusOptions()),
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
            'index' => ManageDeliveries::route('/'),
        ];
    }

    private static function syncDeliveryPreview(mixed $distanceKm, callable $set): void
    {
        if ($distanceKm === null || $distanceKm === '') {
            $set('delivery_fee', null);
            $set('estimated_time_minutes', null);

            return;
        }

        try {
            $quote = app(DeliveryPricingService::class)->quote((float) $distanceKm);
            $set('delivery_fee', number_format((float) $quote['delivery_fee'], 2, '.', ''));
            $set('estimated_time_minutes', (int) $quote['estimated_time_minutes']);
        } catch (ValidationException) {
            $set('delivery_fee', null);
            $set('estimated_time_minutes', null);
        }
    }

    private static function validateDistance(mixed $distanceKm): ?string
    {
        if ($distanceKm === null || $distanceKm === '') {
            return null;
        }

        try {
            app(DeliveryPricingService::class)->quote((float) $distanceKm);

            return null;
        } catch (ValidationException $exception) {
            return self::extractValidationError($exception);
        }
    }

    private static function extractValidationError(ValidationException $exception): string
    {
        $first = collect($exception->errors())->flatten()->first();

        if (is_string($first) && $first !== '') {
            return $first;
        }

        return 'Nao foi possivel validar a distancia de entrega.';
    }
}
