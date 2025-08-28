<?php

namespace App\Http\Livewire;

use Livewire\Component;
use App\Models\Chat;
use App\Events\NewMessageSent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class ChatMessages extends Component
{
    public $clientId;
    public $messageText;
    public $isSending = false;
    public Collection $chatMessages; // ← Cambia el nombre de la propiedad
    

    protected $listeners = [
        'refresh-chat' => 'loadMessages',
        'echo:cliente.{clientId},.mensaje-nuevo' => 'loadMessages'
    ];

    public function mount($clientId)
    {
        \Illuminate\Support\Facades\Log::info('ChatMessages Livewire - mount method called with clientId: ' . $clientId);
        $this->clientId = $clientId;
        $this->chatMessages = new Collection();
        $this->loadMessages();
    }

    public function loadMessages()
    {
        \Illuminate\Support\Facades\Log::info('ChatMessages Livewire - loadMessages method called for clientId: ' . $this->clientId);
        $this->chatMessages = Chat::with(['user', 'cliente'])
            ->where('cliente_id', $this->clientId)
            ->orderBy('created_at', 'asc')
            ->get();

            // 2️⃣ Marcar como leídos los mensajes que aún no tengan read_at
        foreach ($this->chatMessages as $chat) {
            // Solo marca como leído si el mensaje NO fue enviado por quien consulta
            if (is_null($chat->read_at) && $chat->user_id !== Auth::id()) {
                $chat->markAsRead();
            }
        }
    }

   public function sendMessage()
{
    \Illuminate\Support\Facades\Log::info('ChatMessages Livewire - sendMessage method called.');
    \Illuminate\Support\Facades\Log::info('ChatMessages Livewire - messageText before validation: ' . $this->messageText);
    $this->validate([
        'messageText' => ['required', 'string', 'max:500'],
    ]);

    try {
        $this->isSending = true;
        \Illuminate\Support\Facades\Log::info('ChatMessages Livewire - Attempting to send message: ' . $this->messageText);

        // 1️⃣ Crear el modelo y cargar relaciones
        $chat = Chat::create([
            'cliente_id' => $this->clientId,
            'user_id'    => auth()->id(),
            'message'    => $this->messageText,
        ]);
        $chat->load(['user', 'cliente']);
        \Illuminate\Support\Facades\Log::info('ChatMessages Livewire - Message created in DB with ID: ' . $chat->id);

        // 2️⃣ Mostrarlo ya en el emisor
        $this->chatMessages->push($chat);
        \Illuminate\Support\Facades\Log::info('ChatMessages Livewire - Message pushed to collection.');

        // 3️⃣ Emitir vía WebSocket a los demás
        broadcast(new NewMessageSent($chat, $this->clientId))->toOthers();

        // 4️⃣ Limpiar el input
        $this->reset('messageText');
        \Illuminate\Support\Facades\Log::info('ChatMessages Livewire - messageText reset.');

    } catch (\Exception $e) {
        logger()->error('Error en chat: ' . $e->getMessage());
        $this->addError('messageText', 'Error al enviar el mensaje');
    } finally {
        $this->isSending = false;
    }
}

    public function render()
    {
        return view('livewire.chat-messages', [
            'chatMessages' => $this->chatMessages // Actualiza el nombre aquí
        ]);
    }
}