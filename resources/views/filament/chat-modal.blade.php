{{-- resources/views/filament/chat-modal.blade.php --}}

{{-- ─── Inline CSS para forzar la posición abajo-derecha ─── --}}
<style>
  body .fi-modal-window {
      position: fixed !important;
      bottom:   1rem    !important;
      right:    1rem    !important;
      top:      auto    !important;
      left:     auto    !important;
      margin:   0       !important;
      transform:none    !important;
      border-radius: 10px !important;
      padding: auto;
      background-color: #0f172a !important;
  }

  .fi-modal-close-overlay {
      display: none !important;
  }

  .fi-modal-header {
      height: 5px !important;
      background-color: #0f172a !important;
  }

  /* El grid contenedor no captura clics */
  .relative.grid.min-h-full {
      pointer-events: none !important;
  }

  /* La ventana del modal sí captura clics */
  .relative.grid.min-h-full .fi-modal-window {
      pointer-events: auto !important;
  }

  html, body {
      overflow: auto !important;
  }

  /* Neutraliza cualquier inert que quede en el DOM */
  [inert] {
      pointer-events: auto !important;
  }

  .fi-modal-window .bg-gray-100 {
      --tw-bg-opacity: 1;
      background-color: #0f172a !important;
  }

  .fi-modal-heading {
      background-color: #0f172a !important;
      color : white !important;
  }

  .fi-modal-window  .px-6{
      padding-left: 0px !important;
      padding-right: 0px !important;
      padding-top: 0px !important;
      padding-bottom: 1px !important;
  }

  .fi-modal-window .p-4{
      padding: 0px !important;
  }

  .fi-modal-window  .p-4{
      padding-top: 0px !important;
      padding-bottom: 0px !important;
  }

  .fi-modal-window  .py-1{
      padding-top: 0px !important;
      padding-bottom: 0px !important;
  }
</style>



{{-- resources/views/filament/chat-modal.blade.php --}}

<div
    x-data="{
        minimized: false,
        initChat() {
            // 1. Remover atributos inert
            document.querySelectorAll('[inert]').forEach(el => el.removeAttribute('inert'));
            
            // 2. Ejecutar scripts principales
            console.log('Componente activado para cliente:', '{{ $clientId }}');
            
            // 3. Ejecutar scripts dinámicos (una vez que Livewire haya inicializado el componente)
            this.$nextTick(() => {
                if (window.Livewire) {
                    Livewire.hook('component.initialized', component => {
                        if (component.name === 'chat-messages') {
                            console.log('Componente Livewire chat-messages listo');
                        }
                    });
                }
                this.executeScripts();
            });
        },
        executeScripts() {
            document
              .querySelectorAll('script[data-executable]:not([data-executed])')
              .forEach(oldScript => {
                  try {
                      const newScript = document.createElement('script');
                      newScript.textContent = oldScript.textContent;
                      document.head.appendChild(newScript).remove();
                      oldScript.dataset.executed = true;
                  } catch (e) {
                      console.error('Error ejecutando script dinámico:', e);
                  }
              });
        }
    }"
    x-init="initChat()"
    data-client-id="{{ $clientId }}"
    class="chat-modal-wrapper flex flex-col bg-white rounded-lg shadow-xl overflow-hidden transition-[height] duration-300"
    x-bind:style="minimized 
        ? 'width: 200px;' 
        : 'width: 100%; max-width: 800px; '"
>
    {{-- HEADER: solo el botón de minimizar --}}
    <div class="flex items-center justify-start px-3 py-1 bg-gray-100 border-b">
        <button
            type="button"
            @click="minimized = !minimized"
            class="text-gray-600 hover:text-gray-800 focus:outline-none"
        >
            <span 
                class="text-2xl font-bold leading-none" 
                x-text="minimized ? '+' : '-'"
            ></span>
        </button>
    </div>

    {{-- CONTENIDO: oculto (pero no desmontado) cuando minimized = true --}}
    <div
        x-show="! minimized"
        x-transition
        class="flex-1 overflow-y-auto bg-gray-900 p-4"
        x-init="executeScripts()"
    >
        @livewire('chat-messages', ['clientId' => $clientId])
    </div>
</div>
@vite(['resources/css/app.css', 'resources/js/app.js'])