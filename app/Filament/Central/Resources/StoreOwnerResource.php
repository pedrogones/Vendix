<?php

namespace App\Filament\Central\Resources;

use App\Filament\Central\Resources\StoreOwnerResource\Pages\ManageStoreOwners;
use App\Models\StoreOwner;
use App\Support\BrMasks;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;

class StoreOwnerResource extends Resource
{
    protected static ?string $model = StoreOwner::class;

    protected static ?string $slug = 'proprietarios';

    protected static ?string $modelLabel = 'proprietário';

    protected static ?string $pluralModelLabel = 'proprietários';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome completo')->required()->maxLength(255),
            TextInput::make('email')->label('E-mail')->email()->required()->maxLength(255)
                ->unique(StoreOwner::class, 'email', ignoreRecord: true)
                ->disabled(fn (?Model $record): bool => $record instanceof StoreOwner && $record->stores()->exists()),
            BrMasks::cpf(TextInput::make('cpf')->label('CPF'))
                ->regex('/\A(?:[0-9]{11}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2})\z/'),
            BrMasks::phone(TextInput::make('phone')->label('Telefone')),
            DatePicker::make('birth_date')->label('Data de nascimento')->native(false)->maxDate(today()),
            TextInput::make('password')->label('Senha inicial')->password()->visibleOn('create')
                ->rule(Password::min(12))->confirmed()
                ->helperText('Opcional. O proprietário também pode definir a senha pelo link enviado por e-mail.')
                ->dehydrated(fn (?string $state): bool => filled($state)),
            TextInput::make('password_confirmation')->label('Confirme a senha inicial')->password()->visibleOn('create')
                ->requiredWith('password')->dehydrated(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')->columns([
            TextColumn::make('name')->label('Nome')->searchable(),
            TextColumn::make('email')->label('E-mail')->searchable(),
            TextColumn::make('stores_count')->label('Lojas')->counts('stores'),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageStoreOwners::route('/')];
    }
}
