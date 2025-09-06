{{-- resources/views/vendor/filament/resources/gestion-cliente-resource/index.blade.php --}}

<x-filament-panels::page
    @class([
        'fi-resource-list-records-page',
        'fi-resource-' . str_replace('/', '-', $this->getResource()::getSlug()),
    ])
>
    <!-- Header personalizado con tema -->
    <div class="mb-6 p-6 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Gestión de Clientes</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">Administra y gestiona todos los clientes del sistema</p>
            </div>
            <div class="flex items-center space-x-3">
                <!-- Botón de tema personalizado -->
                <x-theme-toggle />
                
                <!-- Estadísticas rápidas -->
                <div class="flex space-x-4">
                    <div class="text-center">
                        <div class="text-lg font-semibold text-green-600 dark:text-green-400">
                            {{ \App\Models\Cliente::where('estado', 'activo')->count() }}
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Activos</div>
                    </div>
                    <div class="text-center">
                        <div class="text-lg font-semibold text-yellow-600 dark:text-yellow-400">
                            {{ \App\Models\Cliente::where('estado', 'pendiente')->count() }}
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Pendientes</div>
                    </div>
                    <div class="text-center">
                        <div class="text-lg font-semibold text-red-600 dark:text-red-400">
                            {{ \App\Models\Cliente::where('estado', 'rechazado')->count() }}
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Rechazados</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-col gap-y-6">
        <x-filament-panels::resources.tabs />

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE, scopes: $this->getRenderHookScopes()) }}

        <!-- Tabla personalizada con estilos -->
        <div class="fractal-card">
            {{ $this->table }}
        </div>

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER, scopes: $this->getRenderHookScopes()) }}
    </div>

    <!-- Footer personalizado -->
    <div class="mt-6 p-4 bg-gray-50 dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700">
        <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-400">
            <div>
                <span class="font-medium">Total de clientes:</span> 
                <span class="text-green-600 dark:text-green-400 font-semibold">{{ \App\Models\Cliente::count() }}</span>
            </div>
            <div class="flex space-x-4">
                <span>Última actualización: {{ now()->format('d/m/Y H:i') }}</span>
                <span>•</span>
                <span>Distritec Fractal</span>
            </div>
        </div>
    </div>
</x-filament-panels::page>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const params = new URLSearchParams(window.location.search);
        const record = params.get('record');
        const action = params.get('action');

        if (record && action === 'documentacion') {
            // Un pequeño retraso para que Filament pinte la tabla y los botones
            setTimeout(() => {
                const selector =
                  `button[wire\\:click*="mountTableAction('documentacion', '${record}')"]`;
                const btn = document.querySelector(selector);

                if (btn) {
                    btn.click();
                } else {
                    console.warn(
                      '[QR Loader] No encontré el botón documentacion para record=%s',
                      record
                    );
                }
            }, 300);
        }

        // Personalizar estilos de la tabla de Filament
        const table = document.querySelector('.fi-ta-table');
        if (table) {
            table.classList.add('fractal-table');
        }

        // Personalizar botones de Filament
        const buttons = document.querySelectorAll('.fi-btn');
        buttons.forEach(btn => {
            if (btn.classList.contains('fi-btn-primary')) {
                btn.classList.add('fractal-btn');
            } else if (btn.classList.contains('fi-btn-secondary')) {
                btn.classList.add('fractal-btn', 'fractal-btn-secondary');
            }
        });
    });
</script>
@endpush

@push('styles')
<style>
    /* Estilos personalizados para Filament */
    .fi-resource-list-records-page {
        background: var(--fractal-bg-primary);
        color: var(--fractal-text-primary);
    }

    /* Personalizar la tabla de Filament */
    .fi-ta-table {
        background: var(--fractal-bg-secondary);
        border: 1px solid var(--fractal-border-secondary);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: var(--fractal-shadow-sm);
    }

    .fi-ta-table th {
        background: var(--fractal-bg-tertiary);
        color: var(--fractal-text-primary);
        font-weight: 600;
    }

    .fi-ta-table td {
        border-top: 1px solid var(--fractal-border-secondary);
        color: var(--fractal-text-secondary);
    }

    .fi-ta-table tr:hover {
        background: rgba(16, 185, 129, 0.05);
    }

    /* Personalizar botones de Filament */
    .fi-btn-primary {
        background: var(--fractal-primary) !important;
        border-color: var(--fractal-primary) !important;
        color: white !important;
    }

    .fi-btn-primary:hover {
        background: var(--fractal-primary-dark) !important;
        border-color: var(--fractal-primary-dark) !important;
    }

    .fi-btn-secondary {
        background: transparent !important;
        border-color: var(--fractal-border-primary) !important;
        color: var(--fractal-text-primary) !important;
    }

    .fi-btn-secondary:hover {
        background: var(--fractal-primary) !important;
        color: white !important;
    }

    /* Personalizar tabs */
    .fi-tabs-tab {
        color: var(--fractal-text-secondary) !important;
        border-color: var(--fractal-border-secondary) !important;
    }

    .fi-tabs-tab--active {
        color: var(--fractal-primary) !important;
        border-color: var(--fractal-primary) !important;
        background: rgba(16, 185, 129, 0.1) !important;
    }

    /* Personalizar inputs */
    .fi-fo-text-input {
        background: var(--fractal-bg-secondary) !important;
        border-color: var(--fractal-border-secondary) !important;
        color: var(--fractal-text-primary) !important;
    }

    .fi-fo-text-input:focus {
        border-color: var(--fractal-primary) !important;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1) !important;
    }
</style>
@endpush
