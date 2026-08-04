{{--
    FCM Token Initialization Partial
    Included in layouts/app.blade.php for authenticated users only.
    Handles: permission request, Firebase init, getToken, POST to /fcm/token.
    Does NOT handle notification sending or business-event triggers.
    Publishes shared browser readiness state for existing UI controls.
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
        const browserName = detectBrowserName();
        const readiness = {
            browser: browserName,
            supported: 'Notification' in window && 'serviceWorker' in navigator && 'PushManager' in window,
            permission: 'Notification' in window ? Notification.permission : 'unsupported',
            serviceWorker: 'pending',
            deviceRegistration: 'pending',
            message: 'Checking notification readiness...'
        };

        function detectBrowserName() {
            const userAgent = navigator.userAgent || '';

            if (/Edg\//.test(userAgent)) return 'Edge';
            if (/Firefox\//.test(userAgent)) return 'Firefox';
            if (/Brave/i.test(navigator.brave ? 'Brave' : '')) return 'Brave';
            if (/Chrome\//.test(userAgent)) return 'Chrome';
            if (/Safari\//.test(userAgent) && !/Chrome\//.test(userAgent)) return 'Safari';

            return 'Browser';
        }

        function publishReadiness(changes = {}) {
            Object.assign(readiness, changes);
            readiness.permission = 'Notification' in window ? Notification.permission : 'unsupported';
            window.appNotificationReadiness = { ...readiness };
            window.dispatchEvent(new CustomEvent('app-notification-readiness-changed', {
                detail: window.appNotificationReadiness
            }));
        }

        function debugLog(...args) {
            if (appDebug) {
                console.log(...args);
            }
        }

        // 1. Register the service worker
        if (!('serviceWorker' in navigator)) {
            console.warn('[FCM] Service workers not supported in this browser.');
            publishReadiness({
                supported: false,
                serviceWorker: 'unsupported',
                deviceRegistration: 'unsupported',
                message: 'This browser does not support service-worker notifications. Use the Notification Inbox.'
            });
            return;
        }

        if (!readiness.supported) {
            publishReadiness({
                deviceRegistration: 'unsupported',
                message: 'Push notifications are not supported by this browser. Use the Notification Inbox.'
            });
            return;
        }

        publishReadiness();

        navigator.serviceWorker.register('/firebase-messaging-sw.js')
            .then(function (registration) {
                debugLog('[FCM] Service worker registered:', registration.scope);
                publishReadiness({
                    serviceWorker: 'ready',
                    message: 'Service worker ready. Checking this device registration...'
                });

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
                        publishReadiness({
                            deviceRegistration: 'blocked',
                            message: 'Notifications are blocked in this browser site settings.'
                        });
                        return Promise.resolve('denied');
                    }

                    if (Notification.permission === 'granted') {
                        return retrieveAndSendToken(messaging, registration, vapidKey)
                            .then(function () { return 'granted'; });
                    }

                    return Notification.requestPermission().then(function (permission) {
                        if (permission === 'granted') {
                            debugLog('[FCM] Notification permission granted.');
                            publishReadiness({
                                deviceRegistration: 'pending',
                                message: 'Permission allowed. Registering this browser...'
                            });
                            return retrieveAndSendToken(messaging, registration, vapidKey)
                                .then(function () { return permission; });
                        } else {
                            console.warn('[FCM] Notification permission not granted:', permission);
                            publishReadiness({
                                deviceRegistration: permission === 'denied' ? 'blocked' : 'pending',
                                message: permission === 'denied'
                                    ? 'Notifications are blocked in this browser site settings.'
                                    : 'Notification permission has not been granted yet.'
                            });
                        }

                        return permission;
                    });
                }

                window.requestAppNotificationPermission = requestAndRegisterNotificationPermission;
                window.retryAppNotificationRegistration = requestAndRegisterNotificationPermission;
                window.dispatchEvent(new CustomEvent('app-notification-permission-ready', {
                    detail: {
                        permission: 'Notification' in window ? Notification.permission : 'unsupported'
                    }
                }));

                // 3. Request notification permission
                if (Notification.permission === 'denied') {
                    console.warn('[FCM] Notification permission was denied by user.');
                    publishReadiness({
                        deviceRegistration: 'blocked',
                        message: 'Notifications are blocked in this browser site settings.'
                    });
                    return;
                }

                if (Notification.permission === 'default') {
                    requestAndRegisterNotificationPermission().catch(function () {});
                } else if (Notification.permission === 'granted') {
                    retrieveAndSendToken(messaging, registration, vapidKey).catch(function () {});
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
                publishReadiness({
                    serviceWorker: 'error',
                    deviceRegistration: 'error',
                    message: 'Notification service worker failed. Check browser privacy settings, then retry.'
                });
            });

        /**
         * Get the FCM token and send it to Laravel backend.
         */
        function retrieveAndSendToken(messaging, registration, vapidKey) {
            publishReadiness({
                deviceRegistration: 'pending',
                message: 'Registering this browser for notifications...'
            });

            return getToken(messaging, {
                vapidKey: vapidKey,
                serviceWorkerRegistration: registration
            })
            .then(function (currentToken) {
                if (currentToken) {
                    debugLog('[FCM] Token retrieved:', currentToken);
                    return sendTokenToServer(currentToken);
                } else {
                    console.warn('[FCM] No registration token available.');
                    publishReadiness({
                        deviceRegistration: 'unavailable',
                        message: 'Permission is allowed, but this browser did not provide a notification token.'
                    });
                    throw new Error('No registration token available.');
                }
            })
            .catch(function (error) {
                console.error('[FCM] Error retrieving token:', error);
                publishReadiness({
                    deviceRegistration: 'error',
                    message: 'This browser could not register. Check Shields, privacy settings, or network access, then retry.'
                });
                throw error;
            });
        }

        /**
         * POST the FCM token to Laravel /fcm/token route.
         */
        function sendTokenToServer(token) {
            return fetch('/fcm/token', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    token: token,
                    device_type: `web:${browserName.toLowerCase()}`
                })
            })
            .then(function (response) {
                if (response.ok) {
                    debugLog('[FCM] Token saved to server successfully.');
                    publishReadiness({
                        deviceRegistration: 'registered',
                        message: `${browserName} is registered for notifications on this device.`
                    });
                } else {
                    console.error('[FCM] Failed to save token. Status:', response.status);
                    publishReadiness({
                        deviceRegistration: 'error',
                        message: 'A notification token was created but could not be saved to your account.'
                    });
                    throw new Error(`FCM token save failed with status ${response.status}.`);
                }
            })
            .catch(function (error) {
                console.error('[FCM] Error sending token to server:', error);
                publishReadiness({
                    deviceRegistration: 'error',
                    message: 'Unable to save this browser notification registration. Check the connection, then retry.'
                });
                throw error;
            });
        }
    })();
</script>
@endauth
