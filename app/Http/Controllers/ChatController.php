<?php
// app/Http/Controllers/ChatController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Chat;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function unreadCount($clientId)
    {
        // Solo contamos mensajes NO leídos donde el remitente NO sea el usuario actual
        $count = Chat::where('cliente_id', $clientId)
            ->whereNull('read_at')
            ->where('user_id', '!=', Auth::id())
            ->count();

        return response()->json(['unread' => $count]);
    }
}
