<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PartnerResource\Pages;
use App\Models\Partner;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PartnerResource extends Resource
{
    protected static ?string $model = Partner::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string | \UnitEnum | null $navigationGroup = 'Contenu';

    protected static ?string $navigationLabel = 'Collaborateurs & Logos';

    protected static ?string $modelLabel = 'Collaborateur / Partenaire';

    protected static ?string $pluralModelLabel = 'Collaborateurs & Partenaires';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informations du Partenaire')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nom du collaborateur / partenaire')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('ex: Université Hassan II / Académie Régionale'),

                        FileUpload::make('logo_path')
                            ->label('Logo (PNG, SVG, WebP, JPG)')
                            ->disk('public')
                            ->directory('partners/logos')
                            ->image()
                            ->required()
                            ->helperText('Image transparente recommandée (PNG ou SVG).'),

                        TextInput::make('website_url')
                            ->label('Lien du site web (optionnel)')
                            ->url()
                            ->placeholder('https://...')
                            ->maxLength(255),

                        TextInput::make('sort_order')
                            ->label('Ordre d\'affichage')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),

                        Toggle::make('is_active')
                            ->label('Actif (Afficher sur le site)')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo_path')
                    ->label('Logo')
                    ->disk('public')
                    ->height(40),

                TextColumn::make('name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('website_url')
                    ->label('Site Web')
                    ->limit(30)
                    ->placeholder('—')
                    ->url(fn (?string $state): ?string => $state, true),

                ToggleColumn::make('is_active')
                    ->label('Actif'),

                TextColumn::make('sort_order')
                    ->label('Ordre')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPartners::route('/'),
            'create' => Pages\CreatePartner::route('/create'),
            'edit'   => Pages\EditPartner::route('/{record}/edit'),
        ];
    }
}
