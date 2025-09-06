<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Aquí puedes agregar la lógica para obtener datos del dashboard
        // Por ejemplo: estadísticas, actividad reciente, etc.
        
        return view('dashboard');
    }
}
