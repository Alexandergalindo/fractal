<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class NewMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;
    public $clientId;

    public function __construct($message, $clientId)
    {
        // Cargar relaciones necesarias
        $this->message = $message->load(['user', 'cliente']);
        $this->clientId = $clientId;
    }

    public function broadcastOn()
    {
        Log::info("Broadcasting en cliente.{$this->clientId}", [
            'message_id' => $this->message->id,
            'user' => $this->message->user->name
        ]);
        
        return new Channel('cliente.' . $this->clientId);
    }

   public function broadcastWith()
{
    return [
        'message' => [
            'id' => $this->message->id,
            'created_at' => $this->message->created_at->toDateTimeString(),
            'user' => $this->message->user->only('id', 'name'),
            'content' => $this->message->message
        ]
    ];
}

    public function broadcastAs()
    {
        return 'mensaje-nuevo';
    }
}