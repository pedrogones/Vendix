<?php

namespace App\Filament\Central\Resources;

use App\Filament\Central\Resources\StoreResource\Pages\CreateStore;
use App\Filament\Central\Resources\StoreResource\Pages\EditStore;
use App\Filament\Central\Resources\StoreResource\Pages\ListStores;
use App\Jobs\PrepareStore;
use App\Models\Store;
use App\Models\StoreOwner;
use App\Support\BrMasks;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StoreResource extends Resource
{
    protected static ?string $model = Store::class;

    protected static ?string $slug = 'lojas';

    protected static ?string $modelLabel = 'loja';

    protected static ?string $pluralModelLabel = 'lojas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome da loja')->required()->maxLength(255),
            TextInput::make('slug')->label('Subdomínio')
                ->suffix('.'.config('tenancy.store_domain'))
                ->regex('/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/')
                ->disabledOn('edit')->required()->maxLength(63)->unique(ignoreRecord: true),
            Select::make('store_owner_id')->label('Proprietário da loja')
                ->relationship('owner', 'name')->searchable(['name', 'email'])
                ->getOptionLabelFromRecordUsing(fn (StoreOwner $record): string => "{$record->name} ({$record->email})")
                ->createOptionForm(fn (Schema $schema): Schema => StoreOwnerResource::form($schema->operation('create')))
                ->createOptionModalHeading('Novo proprietário')
                ->createOptionUsing(fn (array $data): int => StoreOwner::query()->create($data)->getKey())
                ->required()->visibleOn('create')
                ->helperText('O proprietário terá o perfil Admin na loja.'),
            TextInput::make('owner_name')->label('Nome do responsável')
                ->required(fn (?Store $record): bool => ! $record?->adopted)->maxLength(255)->visibleOn('edit'),
            TextInput::make('owner_email')->label('E-mail do responsável')->email()
                ->required(fn (?Store $record): bool => ! $record?->adopted)->maxLength(255)->visibleOn('edit')
                ->helperText(fn (string $operation): ?string => $operation === 'edit'
                    ? 'Em uma loja já provisionada, use o e-mail de uma conta administradora da própria loja.'
                    : null),
            BrMasks::cnpj(TextInput::make('cnpj')->label('CNPJ')),
            BrMasks::phone(TextInput::make('phone')->label('Telefone comercial')),
            TextInput::make('address')->label('Endereço comercial')->maxLength(255)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('domains'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Loja')->searchable(),
                TextColumn::make('domains.domain')->label('Endereço')->searchable(),
                TextColumn::make('owner_email')->label('Responsável')->placeholder('Conta existente'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Store::PENDING => 'Provisionando',
                        Store::ACTIVE => 'Ativa',
                        Store::SUSPENDED => 'Suspensa',
                        Store::FAILED => 'Provisionamento com falha',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        Store::ACTIVE => 'success',
                        Store::FAILED => 'danger',
                        Store::PENDING, Store::SUSPENDED => 'warning',
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('open')->label('Abrir loja')
                    ->url(fn (Store $record): string => $record->publicUrl(), true)
                    ->visible(fn (Store $record): bool => $record->status === Store::ACTIVE),
                Action::make('retry')->label('Tentar novamente')
                    ->visible(fn (Store $record): bool => in_array($record->status, [Store::PENDING, Store::FAILED], true) && ! $record->adopted)
                    ->action(function (Store $record): void {
                        $record->refresh();
                        if (in_array($record->status, [Store::PENDING, Store::FAILED], true) && ! $record->adopted) {
                            PrepareStore::dispatch($record->id)->onConnection('database');
                            Notification::make()->success()->title('Provisionamento encaminhado')->send();
                        }
                    }),
                Action::make('invite')->label('Reenviar convite')
                    ->visible(fn (Store $record): bool => $record->status === Store::ACTIVE && filled($record->owner_email))
                    ->action(function (Store $record): void {
                        PrepareStore::dispatch($record->id, inviteOnly: true)->onConnection('database');
                        Notification::make()->success()->title('Convite encaminhado para envio')->send();
                    }),
                Action::make('resetOwnerPassword')->label('Enviar redefinição de senha')
                    ->icon(Heroicon::OutlinedKey)
                    ->visible(fn (Store $record): bool => $record->status === Store::ACTIVE && filled($record->owner_email))
                    ->requiresConfirmation()
                    ->modalDescription(fn (Store $record): string => "O link para redefinir a senha desta loja será enviado para {$record->owner_email}.")
                    ->action(function (Store $record): void {
                        PrepareStore::dispatch($record->id, inviteOnly: true, resetPassword: true)->onConnection('database');
                        Notification::make()->success()->title('Redefinição encaminhada para envio')->send();
                    }),
                Action::make('suspend')->label('Suspender')->requiresConfirmation()
                    ->visible(fn (Store $record): bool => $record->status === Store::ACTIVE)
                    ->action(fn (Store $record) => Store::query()->whereKey($record->id)->where('status', Store::ACTIVE)->update(['status' => Store::SUSPENDED])),
                Action::make('activate')->label('Reativar')->requiresConfirmation()
                    ->visible(fn (Store $record): bool => $record->status === Store::SUSPENDED)
                    ->action(fn (Store $record) => Store::query()->whereKey($record->id)->where('status', Store::SUSPENDED)->update(['status' => Store::ACTIVE])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStores::route('/'),
            'create' => CreateStore::route('/create'),
            'edit' => EditStore::route('/{record}/edit'),
        ];
    }
}
