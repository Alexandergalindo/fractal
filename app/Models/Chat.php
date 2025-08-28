<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chat extends Model
{
    protected $fillable = ['cliente_id', 'user_id', 'message', 'read_at',  'audio_path'];
    
    protected $with = ['user', 'cliente']; // Carga automática de relaciones

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id', 'id_cliente')
           ->withDefault(); // ← Añade esto para evitar bucles infinitos;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)
         ->withDefault();
    }


    public function markAsRead(): void
    {
        if (is_null($this->read_at)) {
            $this->read_at = now();
            $this->save();
        }
    }
}