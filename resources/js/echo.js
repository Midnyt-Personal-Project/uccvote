import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const scheme = import.meta.env.VITE_REVERB_SCHEME ?? (window.location.protocol === 'https:' ? 'https' : 'http');
const port = import.meta.env.VITE_REVERB_PORT;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
    wsPort: port ?? 80,
    wssPort: port ?? 443,
    forceTLS: scheme === 'https',
    enabledTransports: ['ws', 'wss'],
    // Private channels are authorised through axios so the XSRF-TOKEN cookie
    // is sent automatically; pages don't need a csrf-token meta tag.
    authorizer: (channel) => ({
        authorize: (socketId, callback) => {
            window.axios
                .post('/broadcasting/auth', { socket_id: socketId, channel_name: channel.name })
                .then((response) => callback(null, response.data))
                .catch((error) => callback(error));
        },
    }),
});

/**
 * Reload the page (debounced) when any poll opens or closes, so voter and
 * admin pages always show the current set of running elections.
 */
window.uccLive = {
    onPollStatusChange(handler) {
        window.Echo.channel('polls').listen('.poll.updated', handler);
    },
    onTurnout(handler) {
        window.Echo.channel('polls').listen('.poll.turnout', handler);
    },
    reloadSoon(ms = 1500) {
        clearTimeout(window.uccLive._t);
        window.uccLive._t = setTimeout(() => window.location.reload(), ms);
    },
};
