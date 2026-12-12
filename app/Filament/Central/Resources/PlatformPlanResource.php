<?php

namespace App\Filament\Central\Resources;

use App\Filament\Central\Resources\PlatformPlanResource\Pages\ManagePlatformPlans;
use App\Models\PlatformPlan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlatformPlanResource extends Resource
{
    protected static ?string $model = PlatformPlan::class;

    protected static ?string $slug = 'planos';

    protected static ?string $modelLabel = 'plano';

    protected static ?string $pluralModelLabel = 'planos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->required()->maxLength(80),
            TextInput::make('tagline')->label('Linha de apoio')->maxLength(160),
            Textarea::make('includes')->label('O que entra (uma linha por item)')->required()->rows(6),
            TextInput::make('price_label')->label('Preço')->default('Sob consulta')->required()->maxLength(40),
            TextInput::make('sort')->label('Ordem')->numeric()->default(0),
            Toggle::make('is_active')->label('Visível na home')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->label('Plano')->searchable(),
                TextColumn::make('price_label')->label('Preço'),
                TextColumn::make('sort')->label('Ordem'),
                IconColumn::make('is_active')->label('Ativo')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePlatformPlans::route('/')];
    }
}
