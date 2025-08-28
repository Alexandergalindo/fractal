<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class UserMetrics extends Page
{
    protected static ?string $navigationIcon  = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'Métricas';
    protected static ?string $title           = 'Métricas';
    protected static ?string $navigationGroup = 'Reportes';
    protected static ?int    $navigationSort  = 50;

    protected static string $view = 'filament.pages.user-metrics';

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return true; // o tu lógica de acceso
    }

  
}
