{{-- resources/views/livewire/modals/documentation-modal.blade.php --}}


<div
    x-data="{
        show: false,
        showQRModal: false,
        fileUrl: '',
        currentIndex: 0,
        files: [],
        qrUrl: '{{ route('cliente.documentacion', ['cliente' => $cliente->id_cliente]) }}',
        open(index) {
            this.files = Array.from(document.querySelectorAll('[data-file]'))
                .map(el => el.dataset.file)
                .filter(Boolean);
            this.currentIndex = index;
            this.fileUrl = this.files[index];
            this.show = true;
            document.body.style.overflow = 'hidden';
        },
        close(event) {
            event.stopPropagation();
            this.show = false;
            this.fileUrl = '';
            document.body.style.overflow = '';
        },
        next(event) {
            event.stopPropagation();
            if (this.currentIndex < this.files.length - 1) {
                this.currentIndex++;
                this.fileUrl = this.files[this.currentIndex];
            }
        },
        prev(event) {
            event.stopPropagation();
            if (this.currentIndex > 0) {
                this.currentIndex--;
                this.fileUrl = this.files[this.currentIndex];
            }
        }
    }"
    @click.stop
    x-init="$nextTick(() => {
        this.files = Array.from(document.querySelectorAll('[data-file]'))
            .map(el => el.dataset.file)
            .filter(Boolean);


                // 2) Injerta tu CSS justo después
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = '{{ asset('css/documentacion.css') }}';
        document.head.appendChild(link);
            
    })"
    
>





    {{-- 📱 Botón para Generar QR Móvil --}}
    <div class="mb-4" @click.stop>
        <button
            @click.prevent.stop="showQRModal = true"
            class="btn-qr"
        >
            📱 Generar QR Móvil
        </button>
    </div>

    {{-- Modal pequeño para mostrar el QR --}}
    <div
        x-show="showQRModal"
        x-cloak
        class="fixed inset-0 z-40 flex items-center justify-center bg-black/50"
        @click="showQRModal = false"
    >
        <div class="bg-white p-6 rounded-lg shadow-lg" @click.stop>
            <img
                alt="QR para móvil"
                class="mx-auto mb-4"
                :src="`https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(qrUrl)}`"
            />
            <p class="text-center text-gray-700 mb-4">
                Escanea para abrir la carga de documentos<br>cliente #{{ $cliente->id_cliente }}
            </p>
            <button
                @click.prevent.stop="showQRModal = false"
                class="btn-close-qr"
            >Cerrar</button>
        </div>
    </div>

    {{-- Modal de vista completa --}}
    <div
        wire:ignore.self
        x-show="show"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 overflow-auto"
        @click.prevent.stop
    >
    
        <div
            class="modal-viewer mx-4 md:mx-auto flex flex-col"
            @click.prevent.stop
        >
            <!-- Botón cerrar -->
            <button
                @click.prevent.stop="close"
                class="modal-close"
            >✖</button>

            <!-- Controles de navegación -->
            <div class="modal-controls">
                <button
                    @click.prevent.stop="prev"
                    class="px-4 py-2 bg-gray-200 rounded disabled:opacity-50"
                    :disabled="currentIndex === 0"
                >⬅️</button>
                <button
                    @click.prevent.stop="next"
                    class="px-4 py-2 bg-gray-200 rounded disabled:opacity-50"
                    :disabled="currentIndex >= files.length - 1"
                >➡️</button>
            </div>

            <!-- Contenedor centrado para PDF o imagen -->
            <div class="flex-1 flex items-center justify-center p-4 overflow-auto">
                <!-- PDF -->
                <template x-if="fileUrl.endsWith('.pdf')">
                    <iframe
                        :src="fileUrl"
                        class="modal-iframe max-w-full max-h-[calc(100vh-6rem)]"
                    ></iframe>
                </template>
                <!-- Imagen -->
                <template x-if="!fileUrl.endsWith('.pdf')">
                    <img
                        :src="fileUrl"
                        class="max-w-full max-h-[calc(100vh-6rem)] object-contain rounded"
                        alt="Vista previa"
                    />
                </template>
            </div>
        </div>
    </div>

    {{-- Formulario principal --}}
    <div class="doc-wrapper">
        <h2 class="doc-title">Documentación de Cliente</h2>

         {{-- Depuración --}}
    <div class="p-2 text-xs bg-gray-100 rounded mb-2">
        <strong>Debug Data:</strong>
        <pre>{{ json_encode($data, JSON_PRETTY_PRINT) }}</pre>
    </div>
    <div class="p-2 text-xs bg-red-100 text-red-800 rounded mb-2">
        <strong>Debug Errors:</strong>
        <pre>{{ json_encode($errors->all(), JSON_PRETTY_PRINT) }}</pre>
    </div>

        @if ($successMessage)
            <div class="p-3 mb-4 text-green-800 bg-green-100 rounded">
                {{ $successMessage }}
            </div>
        @endif

        <form wire:submit.prevent="guardarDocumentos">
            <div class="docs-grid">
                 @php
                    use Illuminate\Support\Str;
                    use App\Models\ClientesContacto;

                    // Definimos aquí las mismas condiciones que en el componente
                    $fields = [
                        'imagen_cedula_cara_delantera' => 'Cédula Cara Delantera',
                        'imagen_cedula_cara_trasera'   => 'Cédula Cara Trasera',
                        'imagen_persona_con_telefono'  => 'Persona con Teléfono',
                        'imagen_persona_con_cedula'    => 'Persona con Cédula',
                        'Carta_de_Garantías'           => 'Carta de Garantías',
                        'Carta_antifraude'             => 'Carta Antifraude',
                        'recibo_publico'               => 'Recibo Público',
                    ];

                    if ($cliente->ID_Tipo_credito == 2) {
                        $fields = [
                            'imagen_cedula_cara_delantera' => 'Cédula Cara Delantera (ambas caras)',
                            'imagen_persona_con_telefono'  => 'Persona con Teléfono',
                            'imagen_persona_con_cedula'    => 'Persona con Cédula',
                            'Carta_de_Garantías'           => 'Carta de Garantías',
                        ];
                    } elseif ($cliente->ID_Identificacion_Cliente == 44) {
                        $contacto = ClientesContacto::where('id_cliente', $cliente->id_cliente)->first();
                        if ($contacto && in_array($contacto->residencia_id_municipio, [54001, 54874])) {
                            // dejamos recibo_publico
                        } else {
                            unset($fields['recibo_publico']);
                        }
                    } else {
                        unset($fields['recibo_publico']);
                    }
                @endphp

                @foreach ($fields as $key => $label)
                    @php
                        $existingFile = $imagenes->{$key} ?? null;
                        $url          = $existingFile
                            ? Storage::url("public/pdfs/{$cliente->id_cliente}/{$existingFile}")
                            : null;
                        $uploaded     = $data[$key] ?? null;
                    @endphp

                    <div class="doc-card" data-file="{{ $url ?? '' }}">
                        <div class="doc-label">{{ $label }}</div>

                        <div class="doc-preview">
                            @if ($uploaded)
                                @php $ext = Str::lower($uploaded->getClientOriginalExtension()); @endphp
                                @if ($ext === 'pdf')
                                    <div class="text-gray-700 p-2">
                                        📄 PDF cargado: {{ $uploaded->getClientOriginalName() }}
                                    </div>
                                @else
                                    <img src="{{ $uploaded->temporaryUrl() }}"
                                         class="w-full h-full object-contain rounded" />
                                @endif

                            @elseif ($url)
                                @if (Str::endsWith($existingFile, '.pdf'))
                                    <embed src="{{ $url }}" type="application/pdf"
                                           class="w-full h-full rounded"/>
                                @else
                                    <img src="{{ $url }}" class="w-full h-full object-contain rounded"/>
                                @endif

                            @else
                                <span class="doc-empty">Sin archivo</span>
                            @endif
                        </div>

                        {{-- Solo inputs para casillas sin archivo existente --}}
                        @if (! $url)
                            <div class="doc-input">
                                <label class="block w-full bg-green-500 text-white p-2 text-center rounded cursor-pointer">
                                    Seleccionar archivo
                                    <input
                                        type="file"
                                        wire:model="data.{{ $key }}"
                                        accept=".jpg,.jpeg,.png,.pdf"
                                        class="hidden"
                                    />
                                </label>
                                @error("data.{$key}")
                                    <p class="mt-1 text-red-600 text-sm">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        @if ($url)
                            <div class="doc-actions">
                                <button type="button" class="view-btn"
                                        @click="open(files.indexOf('{{ $url }}'))">
                                    👁️ Ver
                                </button>
                                <a href="{{ $url }}" target="_blank" class="download-btn">
                                    ⬇️ Descargar
                                </a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="footer-actions mt-6">
                <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded">
                    Guardar Documentos
                </button>
            </div>
        </form>

        <div class="text-xs text-gray-500 mt-4 text-center">
            <p x-text="`Archivos encontrados: ${files.length}`"></p>
        </div>
    </div>
</div>
