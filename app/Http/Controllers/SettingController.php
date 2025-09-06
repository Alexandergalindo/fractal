<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('settings.index');
    }

    public function update(Request $request)
    {
        // Lógica para actualizar configuraciones
        return redirect()->route('settings')->with('success', 'Configuración actualizada exitosamente');
    }
}
