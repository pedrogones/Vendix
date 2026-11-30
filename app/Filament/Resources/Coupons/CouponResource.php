<?php

namespace App\Filament\Resources\Coupons;

use App\Filament\Resources\BaseAclResource;
use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Models\Coupon;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CouponResource extends BaseAclResource
{
    protected static ?string $model = Coupon::class;

    protected static string $permissionEntity = 'coupons';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|null|\UnitEnum $navigationGroup = 'Vendas';

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $modelLabel = 'Cupom';

    protected static ?string $pluralModelLabel = 'Cupons';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nome')->required()->maxLength(120),
                TextInput::make('code')
                    ->label('Código')
                    ->required()
                    ->maxLength(40)
                    ->unique(ignoreRecord: true)
                    ->placeholder('BEMVINDO10')
                    ->extraInputAttributes(['style' => 'text-transform:uppercase'])
                    ->dehydrateStateUsing(fn (?string $state) => strtoupper(trim((string) $state))),
                Select::make('type')
                    ->label('Tipo')
                    ->options([Coupon::PERCENT => 'Porcentagem', Coupon::FIXED => 'Valor fixo (R$)'])
                    ->required(),
                TextInput::make('value')->label('Valor')->numeric()->required()->minValue(0.01),
                TextInput::make('min_subtotal')->label('Pedido mínimo (R$)')->numeric()->minValue(0)->nullable(),
                DateTimePicker::make('starts_at')->label('Início')->nullable(),
                DateTimePicker::make('ends_at')->label('Fim')->nullable(),
                Toggle::make('is_active')->label('Ativo')->default(true),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label('Nome'),
            TextEntry::make('code')->label('Código'),
            TextEntry::make('type')->label('Tipo'),
            TextEntry::make('value')->label('Valor'),
            TextEntry::make('min_subtotal')->label('Pedido mínimo'),
            TextEntry::make('starts_at')->dateTime()->placeholder('—'),
            TextEntry::make('ends_at')->dateTime()->placeholder('—'),
            IconEntry::make('is_active')->boolean()->label('Ativo'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Código')->searchable()->sortable(),
                TextColumn::make('name')->label('Nome')->searchable(),
                TextColumn::make('type')->label('Tipo'),
                TextColumn::make('value')->label('Valor')->numeric(2),
                IconColumn::make('is_active')->boolean()->label('Ativo'),
                TextColumn::make('ends_at')->dateTime()->placeholder('—')->label('Validade'),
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
            'index' => ManageCoupons::route('/'),
        ];
    }
}
