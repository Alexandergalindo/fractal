<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Cliente;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Nueva configuración para el canal del chat
Broadcast::channel('cliente.{clientId}', function ($user, $clientId) {
    // Verificar si el usuario está autenticado
    if (!$user) {
        return true;
    }

    // Buscar el cliente y verificar permisos
    $cliente = Cliente::find($clientId);
    
    // Permite acceso si el usuario está relacionado con el cliente
    // (Modifica esta lógica según tus necesidades)
    return $user->id === $cliente->user_id // Ejemplo: si el cliente tiene user_id
        || $user->hasRole('admin'); // Ejemplo: si usas roles de usuario
});

