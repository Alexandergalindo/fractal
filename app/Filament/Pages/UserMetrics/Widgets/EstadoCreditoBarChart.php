<?php

namespace App\Filament\Pages\UserMetrics\Widgets;

use App\Models\Cliente;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

class EstadoCreditoBarChart extends ChartWidget
{
    protected static ?string $heading = 'Clientes por estado de crédito';
    protected int|string|array $columnSpan = 'full';

    private function scopeOwned(Builder $q): Builder
    {
        $u = auth()->user();
        $super = config('filament-shield.super_admin.name', 'super_admin');
        return $u?->hasAnyRole([$super, 'admin', 'gestor cartera']) ? $q : $q->where('clientes.user_id', $u->id);
    }

    protected function getData(): array
    {
        // Tablas reales: gestion (g) y z_estdo_credito (ec) con columna Estado_Credito
        $rows = $this->scopeOwned(Cliente::query())
            ->leftJoin('gestion as g', 'g.id_cliente', '=', 'clientes.id_cliente')
            ->leftJoin('z_estdo_credito as ec', 'ec.ID_Estado_cr', '=', 'g.ID_Estado_cr')
            ->selectRaw('COALESCE(ec.Estado_Credito, "Sin estado") as estado, COUNT(*) as total')
            ->groupBy('estado')
            ->orderByDesc('total')
            ->get();

        $labels = $rows->pluck('estado')->all();
        $data   = $rows->pluck('total')->all();

        return [
            'datasets' => [[ 'label' => 'Clientes', 'data' => $data ]],
            'labels'   => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
