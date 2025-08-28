<?php

namespace App\Http\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\Imagenes;
use App\Models\Cliente;
use App\Models\ClientesContacto;

class ClienteDocumentacion extends Component
{
    use WithFileUploads;

    public Cliente $cliente;
    public Imagenes $imagenes;
    public array $data = [];

    public function mount(Cliente $cliente, Imagenes $imagenes)
    {
        $this->cliente = $cliente;
        $this->imagenes = $imagenes;
    }

    public function guardarDocumentos()
    {
        $fields = $this->getCamposSegunCondicion();

        // Validación: todos los campos deben tener archivo
        foreach (array_keys($fields) as $key) {
            if (empty($this->data[$key])) {
                $this->addError($key, 'Este archivo es obligatorio.');
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        foreach ($this->data as $campo => $archivo) {
            if ($archivo instanceof \Illuminate\Http\UploadedFile) {
                $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
                $ext = $archivo->getClientOriginalExtension();
                $nombre = $this->cliente->id_cliente . '_' . $campo . '_' . $timestamp . '.' . $ext;
                $archivo->storeAs('public/pdfs/' . $this->cliente->id_cliente, $nombre);
                $this->imagenes->{$campo} = $nombre;
            }
        }

        $this->imagenes->id_cliente = $this->cliente->id_cliente;
        $this->imagenes->save();

        session()->flash('success', 'Documentos guardados correctamente.');
    }

    public function getCamposSegunCondicion(): array
    {
        $fields = [
            'imagen_cedula_cara_delantera' => 'Cédula Cara Delantera',
            'imagen_cedula_cara_trasera'   => 'Cédula Cara Trasera',
            'imagen_persona_con_telefono'  => 'Persona con Teléfono',
            'imagen_persona_con_cedula'    => 'Persona con Cédula',
            'Carta_de_Garantías'          => 'Carta de Garantías',
            'Carta_antifraude'             => 'Carta Antifraude',
            'recibo_publico'               => 'Recibo Público',
        ];

        if ($this->cliente->ID_Tipo_credito == 2) {
            return [
                'imagen_cedula_cara_delantera' => 'Cédula Cara Delantera (ambas caras)',
                'imagen_persona_con_telefono'  => 'Persona con Teléfono',
                'imagen_persona_con_cedula'    => 'Persona con Cédula',
                'Carta_de_Garantías'           => 'Carta de Garantías',
            ];
        }

        if ($this->cliente->ID_Identificacion_Cliente == 44) {
            $contacto = ClientesContacto::where('id_cliente', $this->cliente->id_cliente)->first();
            if (!$contacto || !in_array($contacto->residencia_id_municipio, [54001, 54874])) {
                unset($fields['recibo_publico']);
            }
        } else {
            unset($fields['recibo_publico']);
        }

        return $fields;
    }

    public function render()
    {
        return view('livewire.modals.documentation-modal');
    }
}
