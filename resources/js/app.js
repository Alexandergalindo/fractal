
import './bootstrap';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Configura Pusher como variable global
window.Pusher = Pusher;

// Inicializa Echo (Filament inyecta el constructor en window.EchoFactory)
window.Echo = new Echo({
  broadcaster: 'pusher',
  key: import.meta.env.VITE_PUSHER_APP_KEY,
  cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
  wsHost: window.location.hostname,
  wsPort: 443,
  wssPort: 443,
  forceTLS: true,
  encrypted: true,
  enabledTransports: ['ws', 'wss'],
});

// Espera a que Filament inyecte Echo correctamente
window.addEventListener('EchoLoaded', () => {
  //console.log('✅ Echo cargado, suscribiendo canales...');

 ['cliente', 'gestion-clientes'].forEach((canal) => {
    window.Echo.channel(canal)
      .listen('.ClienteUpdated', (e) => {
        console.log(`🔥 Evento ClienteUpdated recibido en ${canal}:`, e);
        Livewire.dispatch('refresh');
      })
      .error((err) => {
        console.error(`❌ Error al suscribirse a ${canal}:`, err);
      });
  });

  // Canal público "person"
  window.Echo.channel('person')
    .listen('PersonUpdated', (e) => {
      console.log('🌟 Evento PersonUpdated recibido:', e);
      Livewire.dispatch('refresh');
    })
    .error((err) => {
      console.error('❌ Error al suscribirse a person:', err);
    });


  
});



