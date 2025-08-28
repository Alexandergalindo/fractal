<div
  x-data="{ open: false, clientId: null }"
  x-on:open-chat.window="clientId = $event.detail.clientId; open = true"
  x-show="open"
  class="fixed bottom-6 left-6 w-80 bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden"
  style="display: none;"
>
  {{-- Header --}}
  <div class="flex items-center justify-between bg-blue-600 text-white px-4 py-2">
    <span> </span>
    <button @click="open = false" class="text-xl leading-none">—</button>
  </div>

  {{-- Contenido Livewire (la burbuja se renderizará con mount) --}}
  <div class="h-96 overflow-auto">
    @livewire('chat-messages', ['clientId' => null], key('chat-bubble'))
  </div>

    @push('scripts')
<script>
document.addEventListener('open-chat', e => {
  // emitimos a Livewire para que remonte con el nuevo clientId
  Livewire.emit('clientIdUpdated', e.detail.clientId);
});

console.log('🔔 Reproduciendo sonido de notificación de chat');

</script>

    @endpush
</div>

@vite(['resources/css/app.css', 'resources/js/app.js'])