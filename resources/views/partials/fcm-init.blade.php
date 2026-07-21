{{--
    FCM Token Initialization Partial
    Included in layouts/app.blade.php for authenticated users only.
    Handles: permission request, Firebase init, getToken, POST to /fcm/token.
    Does NOT handle: notification sending, triggers, or UI changes.
--}}

@auth
<script type="module">
    import { initializeApp } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js';
    import { getMessaging, getToken, onMessage } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging.js';

    (function () {
        'use strict';

        // Firebase Web config from Laravel config/firebase.php
        const firebaseConfig = {
            apiKey: @json(config('firebase.web.api_key')),
            authDomain: @json(config('firebase.web.auth_domain')),
            projectId: @json(config('firebase.project_id')),
            messagingSenderId: @json(config('firebase.web.messaging_sender_id')),
            appId: @json(config('firebase.web.app_id'))
        };

        const vapidKey = @json(config('firebase.web.vapid_key'));
        const appDebug = @json(config('app.debug'));

        function debugLog(...args) {
            if (appDebug) {
                console.log(...args);
            }
        }

        // 1. Register the service worker
        if (!('serviceWorker' in navigator)) {
            console.warn('[FCM] Service workers not supported in this browser.');
            return;
        }

        navigator.serviceWorker.register('/firebase-messaging-sw.js')
            .then(function (registration) {
                debugLog('[FCM] Service worker registered:', registration.scope);

                // Send Firebase config to the service worker so it can initialize
                registration.active?.postMessage({
                    type: 'FIREBASE_CONFIG',
                    config: firebaseConfig
                });

                // Also send config when SW activates (first install)
                navigator.serviceWorker.ready.then(function (readyRegistration) {
                    readyRegistration.active.postMessage({
                        type: 'FIREBASE_CONFIG',
                        config: firebaseConfig
                    });
                });

                // 2. Initialize Firebase in the main page
                const app = initializeApp(firebaseConfig);
                const messaging = getMessaging(app);

                function requestAndRegisterNotificationPermission() {
                    if (!('Notification' in window)) {
                        console.warn('[FCM] Notifications not supported in this browser.');
                        return Promise.resolve('unsupported');
                    }

                    if (Notification.permission === 'denied') {
                        console.warn('[FCM] Notification permission was denied by user.');
                        return Promise.resolve('denied');
                    }

                    if (Notification.permission === 'granted') {
                        retrieveAndSendToken(messaging, registration, vapidKey);
                        return Promise.resolve('granted');
                    }

                    return Notification.requestPermission().then(function (permission) {
                        if (permission === 'granted') {
                            debugLog('[FCM] Notification permission granted.');
                            retrieveAndSendToken(messaging, registration, vapidKey);
                        } else {
                            console.warn('[FCM] Notification permission not granted:', permission);
                        }

                        return permission;
                    });
                }

                window.requestAppNotificationPermission = requestAndRegisterNotificationPermission;
                window.dispatchEvent(new CustomEvent('app-notification-permission-ready', {
                    detail: {
                        permission: 'Notification' in window ? Notification.permission : 'unsupported'
                    }
                }));

                // 3. Request notification permission
                if (Notification.permission === 'denied') {
                    console.warn('[FCM] Notification permission was denied by user.');
                    return;
                }

                if (Notification.permission === 'default') {
                    requestAndRegisterNotificationPermission();
                } else if (Notification.permission === 'granted') {
                    retrieveAndSendToken(messaging, registration, vapidKey);
                }

                // 4. Handle FOREGROUND messages (app is open)
                function resolveNotificationText(payload, dataKeys, notificationKey, fallbackText) {
                    for (const dataKey of dataKeys) {
                        if (payload.data?.[dataKey]) {
                            return payload.data[dataKey];
                        }
                    }

                    return payload.notification?.[notificationKey] || fallbackText;
                }

                onMessage(messaging, function (payload) {
                    debugLog('[FCM] Foreground message received:', payload);
                    
                    const title = resolveNotificationText(
                        payload,
                        ['notification_title', 'title'],
                        'title',
                        'System Notification'
                    );
                    const body = resolveNotificationText(
                        payload,
                        ['notification_body', 'body'],
                        'body',
                        'You have a new update.'
                    );
                    const toastType = payload.data?.type === 'contact_request_alert' && @json(auth()->user()?->role) === 'super_admin'
                        ? 'superadmin-contact-request'
                        : 'info';
                    
                    if (window.showAppNotification) {
                        window.showAppNotification(title, body, toastType);
                    } else {
                        document.addEventListener('DOMContentLoaded', function () {
                            if (window.showAppNotification) {
                                window.showAppNotification(title, body, toastType);
                            }
                        }, { once: true });
                    }
                });
            })
            .catch(function (error) {
                console.error('[FCM] Service worker registration failed:', error);
            });

        /**
         * Get the FCM token and send it to Laravel backend.
         */
        function retrieveAndSendToken(messaging, registration, vapidKey) {
            getToken(messaging, {
                vapidKey: vapidKey,
                serviceWorkerRegistration: registration
            })
            .then(function (currentToken) {
                if (currentToken) {
                    debugLog('[FCM] Token retrieved:', currentToken);
                    sendTokenToServer(currentToken);
                } else {
                    console.warn('[FCM] No registration token available.');
                }
            })
            .catch(function (error) {
                console.error('[FCM] Error retrieving token:', error);
            });
        }

        /**
         * POST the FCM token to Laravel /fcm/token route.
         */
        function sendTokenToServer(token) {
            fetch('/fcm/token', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    token: token,
                    device_type: 'web'
                })
            })
            .then(function (response) {
                if (response.ok) {
                    debugLog('[FCM] Token saved to server successfully.');
                } else {
                    console.error('[FCM] Failed to save token. Status:', response.status);
                }
            })
            .catch(function (error) {
                console.error('[FCM] Error sending token to server:', error);
            });
        }
    })();
</script>
@endauth
