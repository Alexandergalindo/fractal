<?php

namespace App\Filament\Pages\UserMetrics\Widgets;
use App\Models\Cliente;
use App\Models\CanalVentafd; // existe en tu proyecto (usado en formularios)
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

class TopChannelsPieChart extends ChartWidget
{
    protected static ?string $heading = 'Top canales de venta';
    protected int|string|array $columnSpan = 'full';

    private function scopeOwned(Builder $q): Builder
    {
        $u = auth()->user();
        $super = config('filament-shield.super_admin.name', 'super_admin');
        return $u?->hasAnyRole([$super, 'admin', 'gestor cartera']) ? $q : $q->where('clientes.user_id', $u->id);
    }

    protected function getData(): array
    {
        // agrupamos por ID_Canal_venta
        $rows = $this->scopeOwned(Cliente::query())
            ->selectRaw('clientes.ID_Canal_venta as canal_id, COUNT(*) as total')
            ->groupBy('canal_id')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        // Resolvemos nombre del canal via modelo (evitamos suposiciones del nombre de la tabla)
        $labels = $rows->map(function ($r) {
            $canal = optional(CanalVentafd::find($r->canal_id))->canal;
            return $canal ?: ('Canal '.$r->canal_id);
        })->all();

        $data = $rows->pluck('total')->all();

        return [
            'datasets' => [[ 'label' => 'Clientes', 'data' => $data ]],
            'labels'   => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
