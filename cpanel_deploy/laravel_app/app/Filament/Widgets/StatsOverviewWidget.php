<?php

namespace App\Filament\Widgets;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\ContactMessage;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        return [
            Stat::make('Total des Cours', Lesson::count())
                ->description('Cours publiés')
                ->descriptionIcon('heroicon-m-book-open')
                ->color('primary'),

            Stat::make('Cours Vidéo', Lesson::where('video_type', '!=', 'none')->count())
                ->description('Avec vidéo YouTube ou MP4')
                ->descriptionIcon('heroicon-m-play-circle')
                ->color('success'),

            Stat::make('Niveaux', Level::count())
                ->description('Niveaux scolaires')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('info'),

            Stat::make('Messages', ContactMessage::where('is_read', false)->count())
                ->description('Messages non lus')
                ->descriptionIcon('heroicon-m-envelope')
                ->color('warning'),
        ];
    }
}
