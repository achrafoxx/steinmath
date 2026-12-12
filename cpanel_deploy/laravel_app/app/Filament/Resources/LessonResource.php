<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LessonResource\Pages;
use App\Models\Lesson;
use App\Models\Level;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\Str;

class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-book-open';

    protected static string | \UnitEnum | null $navigationGroup = 'Contenu';

    protected static ?string $navigationLabel = 'Cours';

    protected static ?string $modelLabel = 'Cours';

    protected static ?string $pluralModelLabel = 'Cours';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informations Générales')
                    ->schema([
                        Select::make('level_id')
                            ->label('Niveau')
                            ->options(
                                Level::orderBy('order')
                                    ->get()
                                    ->groupBy('cycle')
                                    ->map(fn ($levels) => $levels->pluck('name', 'id'))
                                    ->toArray()
                            )
                            ->searchable()
                            ->required(),

                        TextInput::make('title')
                            ->label('Titre du cours')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($set, ?string $state, string $operation) {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->label('Slug (URL)')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Généré automatiquement depuis le titre'),

                        TextInput::make('chapter')
                            ->label('Chapitre')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('ex: Analyse, Algèbre, Géométrie'),

                        TextInput::make('order')
                            ->label('Ordre d\'affichage')
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->required()
                            ->helperText('Ex: 1 pour afficher en premier, 2 en deuxième, 5 en cinquième, etc.'),

                        Textarea::make('description')
                            ->label('Description / Résumé')
                            ->rows(6)
                            ->maxLength(10000)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Supports Pédagogiques (PDF & Image)')
                    ->schema([
                        FileUpload::make('pdf_path')
                            ->label('Téléverser le PDF')
                            ->disk('public')
                            ->directory('lessons/pdfs')
                            ->acceptedFileTypes(fn (): array => DbSchema::hasColumn('lessons', 'image_path')
                                ? ['application/pdf']
                                : ['application/pdf', 'image/png', 'image/jpeg', 'image/webp']
                            )
                            ->maxSize(51200)
                            ->downloadable()
                            ->openable()
                            ->helperText('Format PDF uniquement. Taille max : 50 MB.'),

                        FileUpload::make('image_path')
                            ->label('Téléverser la fiche Image (optionnel)')
                            ->disk('public')
                            ->directory('lessons/images')
                            ->image()
                            ->maxSize(20480)
                            ->downloadable()
                            ->openable()
                            ->visible(fn (): bool => DbSchema::hasColumn('lessons', 'image_path'))
                            ->helperText('Formats acceptés : PNG, JPG, JPEG, WEBP. Taille max : 20 MB.'),

                        Toggle::make('is_downloadable')
                            ->label('Activer le téléchargement direct')
                            ->helperText('Si désactivé, le bouton de téléchargement sera masqué pour les visiteurs.')
                            ->default(true)
                            ->inline(false),
                    ])
                    ->columns(2),

                Section::make('Vidéo')
                    ->schema([
                        Radio::make('video_type')
                            ->label('Source de la vidéo')
                            ->options([
                                'none'    => 'Aucune vidéo',
                                'youtube' => 'Lien YouTube',
                                'local'   => 'Vidéo MP4 locale',
                            ])
                            ->default('none')
                            ->live()
                            ->inline(),

                        TextInput::make('video_url')
                            ->label('URL YouTube')
                            ->url()
                            ->placeholder('https://www.youtube.com/watch?v=...')
                            ->visible(fn ($get) => $get('video_type') === 'youtube'),

                        FileUpload::make('video_path')
                            ->label('Téléverser la vidéo MP4')
                            ->disk('public')
                            ->directory('lessons/videos')
                            ->acceptedFileTypes(['video/mp4'])
                            ->maxSize(512000)
                            ->helperText('Format MP4 uniquement. Taille max : 500 MB.')
                            ->visible(fn ($get) => $get('video_type') === 'local'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order')
                    ->label('Ordre')
                    ->sortable()
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('level.name')
                    ->label('Niveau')
                    ->badge()
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('chapter')
                    ->label('Chapitre')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('support_format')
                    ->label('Support')
                    ->badge()
                    ->getStateUsing(function (Lesson $record): string {
                        if ($record->hasPdf() && $record->hasImage()) {
                            return 'PDF + Image';
                        }
                        if ($record->hasPdf()) {
                            return 'PDF';
                        }
                        if ($record->hasImage()) {
                            return 'Image';
                        }
                        return 'Aucun';
                    })
                    ->color(fn (string $state) => match ($state) {
                        'PDF + Image' => 'primary',
                        'PDF'         => 'success',
                        'Image'       => 'info',
                        default       => 'gray',
                    }),

                Tables\Columns\TextColumn::make('video_type')
                    ->label('Vidéo')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'none'    => 'gray',
                        'youtube' => 'danger',
                        'local'   => 'success',
                        default   => 'gray',
                    })
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'none'    => 'Aucune',
                        'youtube' => 'YouTube',
                        'local'   => 'MP4 Local',
                        default   => $state,
                    }),

                Tables\Columns\ToggleColumn::make('is_downloadable')
                    ->label('Téléchargeable'),

                Tables\Columns\TextColumn::make('views_count')
                    ->label('Vues')
                    ->sortable()
                    ->numeric(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('level_id')
                    ->label('Filtrer par Niveau')
                    ->relationship('level', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('video_type')
                    ->label('Type de vidéo')
                    ->options([
                        'none'    => 'Aucune',
                        'youtube' => 'YouTube',
                        'local'   => 'MP4 Local',
                    ]),

                Tables\Filters\TernaryFilter::make('is_downloadable')
                    ->label('Téléchargeable'),
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('enable_download')
                        ->label('Activer le téléchargement')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_downloadable' => true]))
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('disable_download')
                        ->label('Désactiver le téléchargement')
                        ->icon('heroicon-o-no-symbol')
                        ->color('warning')
                        ->action(fn ($records) => $records->each->update(['is_downloadable' => false]))
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make(),
                ]),
            ])
            ->reorderable('order')
            ->defaultSort('order', 'asc');
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListLessons::route('/'),
            'create' => Pages\CreateLesson::route('/create'),
            'edit'   => Pages\EditLesson::route('/{record}/edit'),
        ];
    }
}
