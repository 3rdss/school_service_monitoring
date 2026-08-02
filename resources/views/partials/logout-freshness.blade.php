@auth
<script type="module">
    import { initializeApp, getApp, getApps } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js';
    import { getAuth, signOut } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js';

    (function () {
        'use strict';

        const logoutPath = new URL(@json(route('logout')), window.location.origin).pathname;
        const firebaseConfig = {
            apiKey: @json(config('firebase.web.api_key')),
            authDomain: @json(config('firebase.web.auth_domain')),
            projectId: @json(config('firebase.project_id')),
            messagingSenderId: @json(config('firebase.web.messaging_sender_id')),
            appId: @json(config('firebase.web.app_id'))
        };

        function hasFirebaseConfig() {
            return Boolean(
                firebaseConfig.apiKey &&
                firebaseConfig.authDomain &&
                firebaseConfig.projectId &&
                firebaseConfig.messagingSenderId &&
                firebaseConfig.appId
            );
        }

        function submitLaravelLogout(form) {
            HTMLFormElement.prototype.submit.call(form);
        }

        async function signOutFirebaseIfAvailable() {
            if (!hasFirebaseConfig()) {
                return;
            }

            const app = getApps().length ? getApp() : initializeApp(firebaseConfig);
            const auth = getAuth(app);

            await Promise.race([
                signOut(auth),
                new Promise(function (resolve) {
                    setTimeout(resolve, 1200);
                })
            ]);
        }

        document.querySelectorAll('form[method="POST"]').forEach(function (form) {
            let actionPath = '';

            try {
                actionPath = new URL(form.action, window.location.origin).pathname;
            } catch (error) {
                return;
            }

            if (actionPath !== logoutPath) {
                return;
            }

            form.addEventListener('submit', function (event) {
                if (form.dataset.logoutSubmitting === 'true') {
                    return;
                }

                event.preventDefault();
                form.dataset.logoutSubmitting = 'true';
                form.dispatchEvent(new CustomEvent('submit-guard:activate', {
                    detail: {
                        submitter: event.submitter
                    }
                }));

                signOutFirebaseIfAvailable()
                    .catch(function () {
                        // Laravel logout is the source of truth and must continue.
                    })
                    .finally(function () {
                        submitLaravelLogout(form);
                    });
            });
        });
    })();
</script>
@endauth
