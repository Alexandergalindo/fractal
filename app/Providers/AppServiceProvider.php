<?php

namespace App\Providers;

use Livewire\Livewire;
use App\Http\Livewire\ChatMessages;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Arr;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Models\Chat;
use App\Repositories\Interfaces\TercerosRepositoryInterface;
use App\Repositories\TercerosApiRepository;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TercerosRepositoryInterface::class, TercerosApiRepository::class);
    }

    public function boot(): void
    {
        Livewire::component('chat-messages', ChatMessages::class);

      

        Action::macro('modalMinimizeButton', function (bool $shouldShow = true): Action {
            if (! $shouldShow) {
                return $this;
            }

            // Recogemos las acciones de header ya configuradas (si las hubiera)
            $existing = method_exists($this, 'getModalHeaderActions')
                ? $this->getModalHeaderActions()
                : [];

            // Reconfiguramos el header poniendo primero "minimize" y luego el resto
            $this->modalHeaderActions(array_merge([
                Action::make('minimize')
                    ->icon('heroicon-o-minus')
                    ->tooltip('Minimizar')
                    ->button()
                    ->attributes([
                        'x-on:click.prevent' => 'isMinimized = ! isMinimized',
                    ]),
            ], Arr::wrap($existing)));

            return $this;
        });


         // Cada vez que se renderice cualquier vista, inyectamos `globalChatClientIds`
        View::composer('*', function ($view) {
            if (Auth::check()) {
                // Obtenemos todos los cliente_id donde el usuario actual ha escrito o recibido mensajes
                $clientIds = Chat::where('user_id', Auth::id())
                                 ->orWhere('cliente_id', Auth::id()) // si también filtras por cliente
                                 ->pluck('cliente_id')
                                 ->unique()
                                 ->values()
                                 ->toArray();

                $view->with('globalChatClientIds', $clientIds);
            }
        });
    }
}
