<?php

namespace App\Filament\Resources\ClienteResource\Pages;

use App\Filament\Resources\ClienteResource;
use App\Filament\Resources\GestionClienteResource;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;

class EditCliente extends EditRecord
{
    protected static string $resource = ClienteResource::class;

    /**
     * ¿El acceso viene por enlace firmado / sesión temporal?
     * Valida también la expiración guardada en sesión.
     */
    protected function viaToken(): bool
    {
        $userId = (int) auth()->id();
        $recId  = (int) ($this->record?->getKey() ?? 0);

        $isSigned = request()->hasValidSignature()
            && request()->query('via') === 'token'
            && (int) request()->query('uid') === $userId;

        // Sesión temporal: guardas un timestamp de expiración
        $exp = (int) session("allow_edit_client.$recId", 0);
        $isSessionAllowed = $exp > 0 && now()->timestamp <= $exp;

        return $isSigned || $isSessionAllowed;
    }

    protected function getHeaderActions(): array
    {
        $viaToken = $this->viaToken();

        return [
            // Oculta borrar si vino por enlace firmado
            Actions\DeleteAction::make()->visible(! $viaToken),

            Action::make('chat')
                ->icon('heroicon-o-chat-bubble-left')
                ->color('primary')
                ->tooltip('Abrir chat')
                ->modalContent(fn () => view('filament.chat-modal', [
                    'clientId' => $this->record->id_cliente,
                ]))
                ->modalHeading('Chat con cliente')
                ->modalWidth('sm')
                ->modalCloseButton(true)
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->stickyModalHeader()
                ->stickyModalFooter(),
        ];
    }

    // Debe ser PUBLIC
    public function getBreadcrumbs(): array
    {
        return $this->viaToken()
            ? []                                  // sin migas en flujo token
            : parent::getBreadcrumbs();           // normal
    }

    public function mount($record): void
    {
        parent::mount($record);

        // Si viene por enlace firmado, concede una ventana de edición de 10 min
        if (
            request()->hasValidSignature()
            && request()->query('via') === 'token'
            && (int) request()->query('uid') === (int) auth()->id()
        ) {
            session()->put(
                "allow_edit_client.{$this->record->getKey()}",
                now()->addMinutes(10)->timestamp
            );
        }

        $cliente = $this->getRecord();
        Log::info('EditCliente Mount:', [
            'cliente_id' => $cliente->id_cliente,
            'is_relation_loaded' => $cliente->relationLoaded('clientesNombreCompleto'),
            'clientesNombreCompleto_data' => $cliente->clientesNombreCompleto ? $cliente->clientesNombreCompleto->toArray() : null,
        ]);
    }

    /**
     * Redirección post-guardar:
     * - Si viene por token: vuelve al módulo de token
     * - Si NO viene por token: comportamiento normal (índice del recurso)
     */
    protected function getRedirectUrl(): string
    {
        if ($this->viaToken()) {
            return GestionClienteResource::getUrl('token', [
                'record' => $this->record->getKey(),
            ]);
        }

        // Flujo normal (no token): vuelve al index del recurso
        return static::getResource()::getUrl('index');
        // (Opcional: podrías usar parent::getRedirectUrl() si prefieres el default de Filament)
    }

    public function hydrate(): void
    {
        $cliente = $this->getRecord();
        Log::info('EditCliente Hydrate:', [
            'cliente_id' => $cliente->id_cliente ?? 'N/A (record not set yet)',
            'is_relation_loaded' => $cliente ? $cliente->relationLoaded('clientesNombreCompleto') : false,
            'clientesNombreCompleto_data' => ($cliente && $cliente->clientesNombreCompleto) ? $cliente->clientesNombreCompleto->toArray() : null,
        ]);
    }
}
