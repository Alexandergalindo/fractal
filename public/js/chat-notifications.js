// ... dentro de tu chat-notifications.js

document.addEventListener('livewire:init', () => {
    const notificationSound = new Audio('https://notificationsounds.com/storage/sounds/file-sounds-1150-pristine.mp3');
    notificationSound.volume = 0.5;

    if (!window.Echo) {
        console.error('❌ ggggg.');
        return;
    }

    const channelName = `cliente.${window.chatClientId}`;
    console.log('➡️ Subscribiéndome a canal:', channelName);

    window.Echo
        .channel(channelName)
        .listen('.mensaje-nuevo', () => {
            console.log('🔔 Mensaje nuevo — reproduciendo sonido');
            notificationSound.play().catch(err => console.error(err));
        });
});
