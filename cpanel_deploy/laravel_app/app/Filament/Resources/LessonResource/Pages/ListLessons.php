<?php

namespace App\Filament\Resources\LessonResource\Pages;

use App\Filament\Resources\LessonResource;
use App\Models\Lesson;
use App\Models\Level;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (! class_exists(\Filament\Resources\Components\Tab::class)) {
    class_alias(Tab::class, \Filament\Resources\Components\Tab::class);
}

class ListLessons extends ListRecords
{
    protected static string $resource = LessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('bulk_import')
                ->label('Importation en Masse (PDF & Images)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('primary')
                ->modalHeading('Importation en Masse de Cours (PDF & Images)')
                ->modalDescription('Sélectionnez le niveau scolaire cible puis glissez-déposez vos fichiers (.pdf, .png, .jpg, .jpeg, .webp). Les titres, chapitres, URLs SEO, descriptions et ordres d\'affichage seront générés automatiquement.')
                ->modalSubmitActionLabel('Importer les documents')
                ->modalWidth('2xl')
                ->schema([
                    Select::make('level_id')
                        ->label('Niveau scolaire cible')
                        ->options(fn (): array => Level::orderBy('order')
                            ->get()
                            ->groupBy('cycle')
                            ->map(fn ($levels) => $levels->pluck('name', 'id'))
                            ->toArray()
                        )
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('default_chapter')
                        ->label('Chapitre par défaut (optionnel)')
                        ->placeholder('Laisser vide pour utiliser automatiquement le titre du fichier')
                        ->maxLength(255)
                        ->helperText('Si renseigné, ce nom de chapitre sera appliqué à tous les cours importés dans ce lot.'),

                    Toggle::make('is_downloadable')
                        ->label('Activer le téléchargement direct des fichiers')
                        ->default(true)
                        ->inline(false),

                    FileUpload::make('uploaded_files')
                        ->label('Sélectionner les fichiers (PDF et/ou Images)')
                        ->multiple()
                        ->disk('public')
                        ->directory('lessons/imports')
                        ->acceptedFileTypes([
                            'application/pdf',
                            'image/png',
                            'image/jpeg',
                            'image/webp',
                        ])
                        ->storeFileNamesIn('original_file_names')
                        ->maxFiles(50)
                        ->maxSize(51200)
                        ->required()
                        ->helperText('Formats acceptés : .pdf, .png, .jpg, .jpeg, .webp (max 50 Mo/fichier). Les PDF seront classés dans lessons/pdfs/ et les images dans lessons/images/.'),
                ])
                ->action(function (array $data): void {
                    $level = Level::findOrFail($data['level_id']);
                    $uploadedFiles = $data['uploaded_files'] ?? [];
                    $originalNames = $data['original_file_names'] ?? [];
                    $defaultChapter = filled($data['default_chapter'] ?? null) ? trim($data['default_chapter']) : null;
                    $isDownloadable = (bool) ($data['is_downloadable'] ?? true);

                    $disk = Storage::disk('public');
                    $hasImageColumn = Schema::hasColumn('lessons', 'image_path');
                    $nextOrder = (int) Lesson::where('level_id', $level->id)->max('order') + 1;

                    $pdfCount = 0;
                    $imageCount = 0;

                    foreach ($uploadedFiles as $storedPath) {
                        $rawFilename = $originalNames[$storedPath] ?? basename($storedPath);
                        $ext = strtolower(pathinfo($rawFilename, PATHINFO_EXTENSION) ?: pathinfo($storedPath, PATHINFO_EXTENSION));
                        $isImage = in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true);

                        // 1. Déplacement vers le répertoire dédié (lessons/images/ ou lessons/pdfs/)
                        $targetDir = $isImage ? 'lessons/images' : 'lessons/pdfs';
                        $finalPath = $targetDir . '/' . basename($storedPath);

                        if ($storedPath !== $finalPath && $disk->exists($storedPath)) {
                            $disk->makeDirectory($targetDir);
                            $disk->move($storedPath, $finalPath);
                        } else {
                            $finalPath = $storedPath;
                        }

                        // 2. Nettoyage du nom de fichier pour générer le titre du cours
                        $nameWithoutExt = preg_replace('/\.(pdf|png|jpe?g|webp)$/i', '', basename($rawFilename));
                        $replaced = str_replace(['-', '_'], ' ', $nameWithoutExt);
                        $replaced = str_ireplace('steinmaths', 'SteinMath', $replaced);
                        $normalized = preg_replace('/\s+/', ' ', trim($replaced));
                        $cleanTitle = Str::ucfirst($normalized ?: 'Cours de Mathématiques');

                        // 3. Chapitre (valeur personnalisée ou titre nettoyé)
                        $chapter = $defaultChapter ?? $cleanTitle;

                        // 4. Slug (URL) SEO unique basé sur le titre + slug du niveau
                        $baseSlug = Str::slug($cleanTitle . '-' . $level->slug);
                        if (empty($baseSlug)) {
                            $baseSlug = 'cours-' . $level->slug;
                        }
                        $slug = $baseSlug;
                        $suffix = 2;
                        while (Lesson::where('slug', $slug)->exists()) {
                            $slug = $baseSlug . '-' . $suffix;
                            $suffix++;
                        }

                        // 5. Description / Résumé automatique adapté
                        $description = "Consultez le cours/document de mathématiques {$cleanTitle} pour le niveau {$level->name} sur SteinMath.";

                        // 6. Enregistrement en base de données
                        $lessonAttributes = [
                            'level_id'        => $level->id,
                            'title'           => $cleanTitle,
                            'slug'            => $slug,
                            'chapter'         => $chapter,
                            'description'     => $description,
                            'video_type'      => 'none',
                            'is_downloadable' => $isDownloadable,
                            'views_count'     => 0,
                            'order'           => $nextOrder++,
                        ];

                        if ($isImage) {
                            if ($hasImageColumn) {
                                $lessonAttributes['image_path'] = $finalPath;
                            } else {
                                $lessonAttributes['pdf_path'] = $finalPath;
                            }
                            $imageCount++;
                        } else {
                            $lessonAttributes['pdf_path'] = $finalPath;
                            $pdfCount++;
                        }

                        Lesson::create($lessonAttributes);
                    }

                    $total = $pdfCount + $imageCount;
                    $details = [];
                    if ($pdfCount > 0) {
                        $details[] = "{$pdfCount} PDF";
                    }
                    if ($imageCount > 0) {
                        $details[] = "{$imageCount} " . ($imageCount > 1 ? 'Images' : 'Image');
                    }
                    $breakdown = ! empty($details) ? ' (' . implode(', ', $details) . ')' : '';

                    Notification::make()
                        ->title('Importation en masse réussie !')
                        ->body("{$total} " . ($total > 1 ? 'ressources ont été ajoutées' : 'ressource a été ajoutée') . " dans le niveau « {$level->name} »{$breakdown}.")
                        ->success()
                        ->send();
                }),

            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Tous les cours')
                ->badge(Lesson::count()),
        ];

        $levels = Level::orderBy('order', 'asc')->get();

        foreach ($levels as $level) {
            $tabs[$level->slug] = Tab::make($level->code ?? $level->name)
                ->badge(Lesson::where('level_id', $level->id)->count())
                ->modifyQueryUsing(fn ($query) => $query->where('level_id', $level->id));
        }

        return $tabs;
    }
}
