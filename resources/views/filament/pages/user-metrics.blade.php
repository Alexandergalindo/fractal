<x-filament-panels::page>
    <x-filament-widgets::widgets :widgets="[
        \App\Filament\Pages\UserMetrics\Widgets\UserMetricsStats::class,
        \App\Filament\Pages\UserMetrics\Widgets\ClientsPerDayChart::class,
        \App\Filament\Pages\UserMetrics\Widgets\TopChannelsPieChart::class,
        \App\Filament\Pages\UserMetrics\Widgets\EstadoCreditoBarChart::class,
    ]" />
</x-filament-panels::page>
