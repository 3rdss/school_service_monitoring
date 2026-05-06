// firebase-messaging-sw.js
// This service worker handles BACKGROUND push notifications (app closed / tab in background).
// It uses Firebase compat SDK because service workers do not support ES modules natively.

importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js');

// Firebase config is injected at service worker registration time via postMessage.
let messaging = null;

self.addEventListener('message', function (event) {
    if (event.data && event.data.type === 'FIREBASE_CONFIG') {
        const firebaseConfig = event.data.config;

        if (!firebase.apps.length) {
            firebase.initializeApp(firebaseConfig);
        }

        messaging = firebase.messaging();

        // Handle background push messages.
        messaging.onBackgroundMessage(function (payload) {
            console.log('[firebase-messaging-sw.js] Background message received:', payload);

            const notificationTitle = payload.notification?.title || 'School Service Monitoring';
            const notificationOptions = {
                body: payload.notification?.body || 'You have a new notification.',
                icon: '/favicon.ico',
                badge: '/favicon.ico',
                data: payload.data || {}
            };

            self.registration.showNotification(notificationTitle, notificationOptions);
        });

        console.log('[firebase-messaging-sw.js] Firebase initialized in service worker.');
    }
});

// Handle notification click — focus or open the app window.
self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            // If a window/tab is already open, focus it.
            for (var i = 0; i < clientList.length; i++) {
                var client = clientList[i];
                if (client.url && 'focus' in client) {
                    return client.focus();
                }
            }
            // Otherwise, open a new window to the dashboard.
            if (clients.openWindow) {
                return clients.openWindow('/dashboard');
            }
        })
    );
});
