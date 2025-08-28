<?php

namespace App\Filament\Pages\UserMetrics\Widgets;

use App\Models\Cliente;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

class ClientsPerDayChart extends ChartWidget
{
    protected static ?string $heading = 'Clientes por día (30 días)';
    protected int|string|array $columnSpan = 'full';

    private function scopeOwned(Builder $q): Builder
    {
        $u = auth()->user();
        $super = config('filament-shield.super_admin.name', 'super_admin');
        return $u?->hasAnyRole([$super, 'admin', 'gestor cartera']) ? $q : $q->where('clientes.user_id', $u->id);
    }

    protected function getData(): array
    {
        $inicio = Carbon::today()->subDays(29);
        $fin    = Carbon::today();

        $rows = $this->scopeOwned(Cliente::query())
            ->selectRaw('DATE(clientes.created_at) as d, COUNT(*) as c')
            ->whereBetween('clientes.created_at', [$inicio->startOfDay(), $fin->endOfDay()])
            ->groupBy('d')
            ->orderBy('d')
            ->get()
            ->keyBy('d');

        $labels = [];
        $data   = [];

        for ($day = $inicio->copy(); $day->lte($fin); $day->addDay()) {
            $key = $day->toDateString();
            $labels[] = $day->format('d/m');
            $data[]   = (int) ($rows[$key]->c ?? 0);
        }

        return [
            'datasets' => [[ 'label' => 'Clientes', 'data' => $data ]],
            'labels'   => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
