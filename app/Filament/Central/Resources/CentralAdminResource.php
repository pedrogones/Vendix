<?php

namespace App\Filament\Central\Resources;

use App\Filament\Central\Resources\CentralAdminResource\Pages\ManageCentralAdmins;
use App\Models\CentralAdmin;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Password;

class CentralAdminResource extends Resource
{
    protected static ?string $model = CentralAdmin::class;

    protected static ?string $slug = 'administradores';

    protected static ?string $modelLabel = 'administrador';

    protected static ?string $pluralModelLabel = 'administradores';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->required()->maxLength(255),
            TextInput::make('email')->label('E-mail')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('password')->label('Senha')
                ->password()->required(fn (string $operation): bool => $operation === 'create')
                ->rule(Password::min(12))->confirmed()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText(fn (string $operation): string => $operation === 'create'
                    ? 'Use pelo menos 12 caracteres.'
                    : 'Preencha para definir uma nova senha com pelo menos 12 caracteres.'),
            TextInput::make('password_confirmation')->label('Confirme a senha')
                ->password()->requiredWith('password')->dehydrated(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable()->sortable(),
                TextColumn::make('email')->label('E-mail')->searchable()->sortable(),
                TextColumn::make('created_at')->label('Cadastro')->dateTime('d/m/Y H:i')
                    ->timezone(config('app.business_timezone'))->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCentralAdmins::route('/')];
    }
}
