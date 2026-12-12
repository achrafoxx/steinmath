<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageSeoResource\Pages;
use App\Models\PageSeo;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class PageSeoResource extends Resource
{
    protected static ?string $model = PageSeo::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static string | \UnitEnum | null $navigationGroup = 'Configuration';

    protected static ?string $navigationLabel = 'SEO des Pages';

    protected static ?string $modelLabel = 'SEO Page';

    protected static ?string $pluralModelLabel = 'SEO des Pages';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identification de la Page')
                    ->schema([
                        Select::make('page_name')
                            ->label('Page')
                            ->options(PageSeo::getPageNames())
                            ->required()
                            ->unique(ignoreRecord: true),
                    ]),

                Section::make('Balises Meta')
                    ->schema([
                        TextInput::make('meta_title')
                            ->label('Titre Meta (meta_title)')
                            ->maxLength(70)
                            ->helperText('Recommandé: 50-60 caractères')
                            ->columnSpanFull(),

                        Textarea::make('meta_description')
                            ->label('Description Meta (meta_description)')
                            ->rows(3)
                            ->maxLength(160)
                            ->helperText('Recommandé: 150-160 caractères')
                            ->columnSpanFull(),

                        TextInput::make('meta_keywords')
                            ->label('Mots-clés (meta_keywords)')
                            ->maxLength(255)
                            ->helperText('Séparés par des virgules')
                            ->columnSpanFull(),
                    ]),

                Section::make('Open Graph')
                    ->schema([
                        FileUpload::make('og_image')
                            ->label('Image Open Graph (og:image)')
                            ->disk('public')
                            ->directory('seo/og-images')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->imagePreviewHeight('150')
                            ->helperText('Dimension recommandée: 1200x630 pixels'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('page_name')
                    ->label('Page')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => PageSeo::getPageNames()[$state] ?? $state)
                    ->sortable(),

                Tables\Columns\TextColumn::make('meta_title')
                    ->label('Titre Meta')
                    ->limit(50)
                    ->searchable(),

                Tables\Columns\TextColumn::make('meta_description')
                    ->label('Description')
                    ->limit(60),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Mis à jour')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPageSeos::route('/'),
            'create' => Pages\CreatePageSeo::route('/create'),
            'edit'   => Pages\EditPageSeo::route('/{record}/edit'),
        ];
    }
}
