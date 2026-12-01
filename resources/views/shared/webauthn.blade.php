{{--
    The browser half of a passkey: ask the dashboard for the options of a
    ceremony, let the browser and the authenticator do it, post back what
    they signed. The binary fields travel as base64url, both ways.
--}}
<script>
    window.LarapilotPasskeys = (function () {
        function toBytes(value) {
            var base64 = value.replace(/-/g, '+').replace(/_/g, '/');
            var padded = base64 + '==='.slice((base64.length + 3) % 4);
            var binary = atob(padded);
            var bytes = new Uint8Array(binary.length);

            for (var i = 0; i < binary.length; i++) {
                bytes[i] = binary.charCodeAt(i);
            }

            return bytes.buffer;
        }

        function toText(buffer) {
            if (!buffer) {
                return null;
            }

            var bytes = new Uint8Array(buffer);
            var binary = '';

            for (var i = 0; i < bytes.length; i++) {
                binary += String.fromCharCode(bytes[i]);
            }

            return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        }

        function token() {
            var meta = document.querySelector('meta[name="csrf-token"]');

            return meta ? meta.getAttribute('content') : '';
        }

        function post(url, body) {
            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(body || {})
            }).then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (json) {
                    if (!response.ok) {
                        var error = new Error(json.message || 'The dashboard answered ' + response.status + '.');
                        error.status = response.status;
                        throw error;
                    }

                    return json;
                });
            });
        }

        function explain(error) {
            if (error && error.name === 'NotAllowedError') {
                return 'The passkey prompt was closed, or it timed out.';
            }

            if (error && error.name === 'InvalidStateError') {
                return 'This device already holds a passkey for your account here.';
            }

            if (error && error.name === 'SecurityError') {
                return 'This browser refuses passkeys on this address: they need HTTPS (or localhost), and a relying party id that matches the host.';
            }

            return (error && error.message) || 'The passkey did not work.';
        }

        function supported() {
            return !!(window.PublicKeyCredential && navigator.credentials && window.isSecureContext);
        }

        function signIn(optionsUrl, loginUrl) {
            return post(optionsUrl).then(function (options) {
                return navigator.credentials.get({
                    publicKey: {
                        challenge: toBytes(options.challenge),
                        rpId: options.rpId,
                        timeout: options.timeout,
                        userVerification: options.userVerification,
                        allowCredentials: []
                    }
                });
            }).then(function (credential) {
                return post(loginUrl, {
                    credential: {
                        id: credential.id,
                        rawId: toText(credential.rawId),
                        type: credential.type,
                        response: {
                            clientDataJSON: toText(credential.response.clientDataJSON),
                            authenticatorData: toText(credential.response.authenticatorData),
                            signature: toText(credential.response.signature),
                            userHandle: toText(credential.response.userHandle)
                        }
                    }
                });
            });
        }

        function register(optionsUrl, registerUrl, name) {
            return post(optionsUrl).then(function (options) {
                return navigator.credentials.create({
                    publicKey: {
                        challenge: toBytes(options.challenge),
                        rp: options.rp,
                        user: {
                            id: toBytes(options.user.id),
                            name: options.user.name,
                            displayName: options.user.displayName
                        },
                        pubKeyCredParams: options.pubKeyCredParams,
                        timeout: options.timeout,
                        attestation: options.attestation,
                        authenticatorSelection: options.authenticatorSelection,
                        excludeCredentials: (options.excludeCredentials || []).map(function (item) {
                            return { type: item.type, id: toBytes(item.id), transports: item.transports };
                        })
                    }
                });
            }).then(function (credential) {
                var transports = typeof credential.response.getTransports === 'function' ? credential.response.getTransports() : [];

                return post(registerUrl, {
                    name: name || '',
                    credential: {
                        id: credential.id,
                        rawId: toText(credential.rawId),
                        type: credential.type,
                        response: {
                            clientDataJSON: toText(credential.response.clientDataJSON),
                            attestationObject: toText(credential.response.attestationObject),
                            transports: transports
                        }
                    }
                });
            });
        }

        // A sensible default name for a new passkey: the platform it was made on.
        function deviceName() {
            var ua = navigator.userAgent || '';
            var platform = /iPhone/.test(ua) ? 'iPhone' : /iPad/.test(ua) ? 'iPad' : /Android/.test(ua) ? 'Android'
                : /Mac/.test(ua) ? 'Mac' : /Windows/.test(ua) ? 'Windows' : /Linux/.test(ua) ? 'Linux' : 'This device';
            var browser = /Edg\//.test(ua) ? 'Edge' : /Firefox\//.test(ua) ? 'Firefox' : /Chrome\//.test(ua) ? 'Chrome' : /Safari\//.test(ua) ? 'Safari' : '';

            return browser ? platform + ' · ' + browser : platform;
        }

        return { supported: supported, signIn: signIn, register: register, explain: explain, deviceName: deviceName };
    })();
</script>
