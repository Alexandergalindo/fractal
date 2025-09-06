<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(): View
    {
        // Lógica para listar clientes
        return view('clients.index');
    }

    public function create(): View
    {
        return view('clients.create');
    }

    public function store(Request $request)
    {
        // Lógica para crear cliente
        return redirect()->route('clients.index')->with('success', 'Cliente creado exitosamente');
    }

    public function show($id): View
    {
        // Lógica para mostrar cliente
        return view('clients.show', compact('id'));
    }

    public function edit($id): View
    {
        // Lógica para editar cliente
        return view('clients.edit', compact('id'));
    }

    public function update(Request $request, $id)
    {
        // Lógica para actualizar cliente
        return redirect()->route('clients.index')->with('success', 'Cliente actualizado exitosamente');
    }

    public function destroy($id)
    {
        // Lógica para eliminar cliente
        return redirect()->route('clients.index')->with('success', 'Cliente eliminado exitosamente');
    }
}
