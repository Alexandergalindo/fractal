<?php

namespace App\Filament\Resources\GestionClienteResource\Widgets;


use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Cliente;
use Illuminate\Support\Carbon;

class GestionClienteStats extends BaseWidget
{
    protected function getStats(): array
    {
        $u = auth()->user();
        $super = config('filament-shield.super_admin.name', 'super_admin');
        $adminish = $u?->hasAnyRole([$super, 'admin']) ?? false;

        $base = Cliente::query();
        if (! $adminish) {
            $base->where('user_id', $u->id);
        }

        $total = (clone $base)->count();
        $hoy = (clone $base)->whereDate('created_at', now()->toDateString())->count();
        $ult7 = (clone $base)->where('created_at', '>=', now()->subDays(7))->count();

        return [
            Stat::make('Total registros', $total)
                ->description($adminish ? 'Global' : 'Tuyos')
                ->extraAttributes(['class' => 'text-lg']),
            Stat::make('Hoy', $hoy),
            Stat::make('Últimos 7 días', $ult7),
        ];
    }
}
