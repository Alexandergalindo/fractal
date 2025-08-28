<?php

namespace App\Filament\Pages\UserMetrics\Widgets;

use App\Models\Cliente;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class UserMetricsStats extends BaseWidget
{
    protected static ?string $pollingInterval = '30s';

    private function scopeOwned(Builder $q): Builder
    {
        $u = auth()->user();
        $super = config('filament-shield.super_admin.name', 'super_admin');

        // Admin, super_admin y gestor cartera ven todo
        if ($u?->hasAnyRole([$super, 'admin', 'gestor cartera'])) {
            return $q;
        }

        return $q->where('clientes.user_id', $u->id);
    }

    protected function getStats(): array
    {
        $base = $this->scopeOwned(Cliente::query());

        $hoy       = Carbon::today();
        $inicio7   = Carbon::today()->subDays(6);
        $inicioMes = Carbon::now()->startOfMonth();

        $total      = (clone $base)->count();
        $hoyCount   = (clone $base)->whereDate('clientes.created_at', $hoy)->count();
        $ult7       = (clone $base)->whereBetween('clientes.created_at', [$inicio7, Carbon::now()])->count();
        $esteMes    = (clone $base)->whereBetween('clientes.created_at', [$inicioMes, Carbon::now()])->count();
        $conGestion = (clone $base)->whereHas('gestion')->count();

        return [
            Stat::make('Total clientes', number_format($total))->description('Acumulado')->icon('heroicon-o-users'),
            Stat::make('Hoy', number_format($hoyCount))->description('Creados hoy')->icon('heroicon-o-calendar'),
            Stat::make('Últimos 7 días', number_format($ult7))->description('Últimos 7 días')->icon('heroicon-o-clock'),
            Stat::make('Este mes', number_format($esteMes))->description('Mes actual')->icon('heroicon-o-chart-bar'),
            Stat::make('Con gestión', number_format($conGestion))->description('Clientes con gestión')->icon('heroicon-o-briefcase'),
        ];
    }
}
