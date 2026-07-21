// firebase-messaging-sw.js
// Handles background push notifications and notification clicks.

importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js');
importScripts('/firebase-messaging-sw-config.js');

let messaging = null;
let backgroundHandlerRegistered = false;
const serviceWorkerDebug = ['localhost', '127.0.0.1', '[::1]'].includes(self.location.hostname);

function debugLog(...args) {
    if (serviceWorkerDebug) {
        console.log(...args);
    }
}

function initializeFirebaseMessaging(firebaseConfig) {
    if (!firebaseConfig || !firebaseConfig.apiKey || !firebaseConfig.projectId || !firebaseConfig.messagingSenderId || !firebaseConfig.appId) {
        console.warn('[firebase-messaging-sw.js] Firebase config is incomplete.');
        return;
    }

    if (!firebase.apps.length) {
        firebase.initializeApp(firebaseConfig);
    }

    messaging = firebase.messaging();

    if (!backgroundHandlerRegistered) {
        messaging.onBackgroundMessage(function (payload) {
            debugLog('[firebase-messaging-sw.js] Background message received:', payload);

            const notificationTitle = payload.data?.notification_title
                || payload.notification?.title
                || 'School Service Monitoring';
            const notificationOptions = {
                body: payload.data?.notification_body
                    || payload.notification?.body
                    || 'You have a new notification.',
                icon: '/favicon.png',
                badge: '/favicon.png',
                vibrate: [200, 100, 200],
                data: payload.data || {}
            };

            self.registration.showNotification(notificationTitle, notificationOptions);
        });

        backgroundHandlerRegistered = true;
    }

    debugLog('[firebase-messaging-sw.js] Firebase initialized in service worker.');
}

// Initialize immediately so background pushes still work after the service worker restarts.
initializeFirebaseMessaging(self.firebaseMessagingConfig);

// Keep the existing page-to-worker config path as a fallback for already-open pages.
self.addEventListener('message', function (event) {
    if (event.data && event.data.type === 'FIREBASE_CONFIG') {
        initializeFirebaseMessaging(event.data.config);
    }
});

// Handle notification click: focus or open the app window.
self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const targetUrl = event.notification.data?.click_action || '/dashboard';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            for (var i = 0; i < clientList.length; i++) {
                var client = clientList[i];
                if (client.url && client.url.includes(targetUrl) && 'focus' in client) {
                    return client.focus();
                }
            }

            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
