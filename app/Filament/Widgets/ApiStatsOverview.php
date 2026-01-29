<?php

namespace App\Filament\Widgets;

use App\Models\ActivityLog;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ApiStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Users', User::query()->count()),
            Stat::make('API requests (24h)', ActivityLog::query()->where('created_at', '>=', now()->subDay())->count()),
            Stat::make('Errors (24h)', ActivityLog::query()
                ->where('created_at', '>=', now()->subDay())
                ->where('status_code', '>=', 400)
                ->count()),
        ];
    }
}
