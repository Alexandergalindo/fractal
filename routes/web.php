<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\ClienteDocumentacionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;

use App\Http\Livewire\ClienteDocumentacion;
use App\Models\Cliente;
use App\Models\Imagenes;
use App\Http\Livewire\ClienteDocumentacionStandalone;

// routes/web.php
BeyondCode\LaravelWebSockets\Statistics\Http\Middleware\Authorize::class;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/ping', function () {
    return 'pong';
});

Route::get('/test-event', function () {
    $cliente = \App\Models\Cliente::first();
    \Log::debug('🔔 [TEST] Disparando ClienteUpdated manualmente');
    event(new \App\Events\ClienteUpdated($cliente));
    \Log::debug('✅ [TEST] Evento ClienteUpdated disparado');
    return 'Evento disparado';
});

Route::post('/filament/chat/set-client/{client}', function ($clientId) {
    session()->put('chatClientId', $clientId);
    return response()->noContent();
})->middleware(['auth','admin']); // ajusta tus middlewares

Route::get('/chats/{clientId}/unread-count', [ChatController::class, 'unreadCount']);

Route::get('/debug-cliente-tipo-documento', function () {
    $cliente = \App\Models\Cliente::first();
    if ($cliente) {
        $tipoDocumento = $cliente->tipoDocumento; // Acceder a la relación
        if ($tipoDocumento) {
            return 'Cliente ID: ' . $cliente->id_cliente . ' - Tipo Documento: ' . $tipoDocumento->desc_identificacion;
        } else {
            return 'Cliente ID: ' . $cliente->id_cliente . ' - Relación tipoDocumento es NULL para ID_Identificacion_Cliente: ' . $cliente->ID_Identificacion_Cliente;
        }
    } else {
        return 'No se encontró ningún cliente en la base de datos.';
    }
});

Route::get('/acceso/{token}', [ClienteController::class, 'mostrarLoginToken'])->name('link.temporal');
Route::post('/acceso/{token}', [\App\Http\Controllers\Api\ClienteController::class, 'procesarLoginToken'])->name('token.login.submit');
Route::get('/pdf/entrega-producto/{id_cliente}', [\App\Http\Controllers\Api\ClienteController::class, 'generarEntregaProducto'])->name('pdf.entrega-producto');
Route::get('/pdf/carta-antifraude/{id_cliente}', [\App\Http\Controllers\Api\ClienteController::class, 'generarCartaAntifraude'])->name('pdf.carta-antifraude');
Route::get('/pdf/crediminuto-antifraude/{id_cliente}', [\App\Http\Controllers\Api\ClienteController::class, 'generarCrediminutoAntifraude'])->name('pdf.crediminuto-antifraude');
Route::get('/pdf/krediya-antifraude/{id_cliente}', [\App\Http\Controllers\Api\ClienteController::class, 'generarKrediyaAntifraude'])->name('pdf.krediya-antifraude');
Route::get('/pdf/alo-antifraude/{id_cliente}', [\App\Http\Controllers\Api\ClienteController::class, 'generarAloAntifraude'])->name('pdf.alo-antifraude');
Route::post('/cliente/finalizar', [\App\Http\Controllers\Api\ClienteController::class, 'finalizarProceso'])->name('cliente.finalizar');
Route::post('/finalizar-proceso', [ClienteController::class, 'finalizarProceso'])->name('finalizar.proceso');
Route::post('/guardar-termino', [ClienteController::class, 'guardarTermino'])->name('guardar.termino');

// Rutas para administradores - gestión de PDFs
Route::get('/admin/pdfs', [\App\Http\Controllers\Api\ClienteController::class, 'listarPDFs'])->name('admin.pdfs.list');
Route::get('/admin/pdfs/descargar/{filename}', [\App\Http\Controllers\Api\ClienteController::class, 'descargarPDF'])->name('admin.pdfs.download');
Route::get('/admin/pdfs/view', function() {
    return view('admin.pdfs');
})->name('admin.pdfs.view');

Route::get('/phpinfo', function () {
    phpinfo();
});

Route::post('/clientes/{cliente}/documentacion', [ClienteDocumentacionController::class, 'store'])
    ->name('clientes.documentacion.store');

Route::get('/cliente/{cliente}/documentacion', ClienteDocumentacionStandalone::class)
    ->name('cliente.documentacion');

// Solo usuarios autenticados con el permiso "reports.view"
Route::get('/reporte', [ReportController::class, 'index'])
    ->middleware(['auth','permission:reports.view'])
    ->name('reporte');

// CRUD de usuarios solo para rol "admin"
Route::resource('users', UserController::class)
    ->middleware(['auth', 'role:admin']);

// ===== NUEVAS RUTAS PARA EL FRONTEND PERSONALIZADO =====
Route::middleware(['auth'])->group(function () {
    // Dashboard personalizado
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Clientes (nuevo controlador)
    Route::resource('clients', ClientController::class);
    
    // Configuración
    Route::get('/settings', [SettingController::class, 'index'])->name('settings');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    
    // Rutas adicionales
    Route::get('/privacy', function () {
        return view('pages.privacy');
    })->name('privacy');
    
    Route::get('/terms', function () {
        return view('pages.terms');
    })->name('terms');
    
    Route::get('/support', function () {
        return view('pages.support');
    })->name('support');
});