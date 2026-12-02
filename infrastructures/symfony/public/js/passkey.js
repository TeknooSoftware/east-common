/*
 * East Common.
 *
 * LICENSE
 *
 * This source file is subject to the 3-Clause BSD license
 * it is available in LICENSE file at the root of this package
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to richard@teknoo.software so we can send you a copy immediately.
 *
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 *
 * @link        https://teknoo.software/east-collection/common Project website
 *
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */

/*
 * Passkeys in the browser, without dependency and without build. The application writes the HTML with these
 * attributes:
 *
 * - Sign in: a button `data-teknoo-passkey-sign-in`, with `data-options-url` (the route
 *   `_teknoo_common_passkeys_login_options`) and `data-form` (the selector of the form posted to the check path of
 *   the firewall). This form has a hidden field `data-teknoo-passkey-credential`.
 * - Registration: the hidden field of the answer, in the form, with `data-teknoo-passkey-register`,
 *   `data-teknoo-passkey-credential` and `data-options` (the JSON `passkeyCreationOptions` of the view). A submit
 *   button with its own `formaction` (for example to remove a passkey) posts the form without a ceremony.
 * - Errors (optional, on the button or on the field): `data-error-target`, the selector of an element that shows the
 *   text of `data-error-message` when the browser refuses, when the user cancels, or without WebAuthn.
 *
 * Without WebAuthn in the browser, the sign in buttons are hidden.
 */
(function () {
    'use strict';

    const toBuffer = function (value) {
        const base64 = value.replace(/-/g, '+').replace(/_/g, '/');
        const padded = base64 + '='.repeat((4 - (base64.length % 4)) % 4);

        return Uint8Array.from(atob(padded), function (char) {
            return char.charCodeAt(0);
        }).buffer;
    };

    const toBase64url = function (buffer) {
        let binary = '';
        new Uint8Array(buffer).forEach(function (byte) {
            binary += String.fromCharCode(byte);
        });

        return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    };

    const decodeDescriptors = function (descriptors) {
        return (descriptors ?? []).map(function (descriptor) {
            return Object.assign({}, descriptor, {id: toBuffer(descriptor.id)});
        });
    };

    const encodeCredential = function (credential) {
        const response = credential.response;
        const encoded = {
            id: credential.id,
            rawId: toBase64url(credential.rawId),
            type: credential.type,
            response: {
                clientDataJSON: toBase64url(response.clientDataJSON),
            },
            clientExtensionResults: credential.getClientExtensionResults(),
        };

        if (response.attestationObject) {
            encoded.response.attestationObject = toBase64url(response.attestationObject);
            encoded.response.transports = response.getTransports?.() ?? [];
        }

        if (response.authenticatorData) {
            encoded.response.authenticatorData = toBase64url(response.authenticatorData);
            encoded.response.signature = toBase64url(response.signature);

            if (response.userHandle) {
                encoded.response.userHandle = toBase64url(response.userHandle);
            }
        }

        return JSON.stringify(encoded);
    };

    const showError = function (element, error) {
        if (!element.dataset.errorTarget) {
            return;
        }

        const target = document.querySelector(element.dataset.errorTarget);
        if (target) {
            target.textContent = element.dataset.errorMessage ?? error.message;
            target.hidden = false;
        }
    };

    const submitWithCredential = function (form, credential) {
        form.querySelector('[data-teknoo-passkey-credential]').value = encodeCredential(credential);
        HTMLFormElement.prototype.submit.call(form);
    };

    const signIn = function (button) {
        const form = document.querySelector(button.dataset.form);

        fetch(button.dataset.optionsUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Accept': 'application/json'},
        }).then(function (response) {
            if (!response.ok) {
                throw new Error(response.statusText);
            }

            return response.json();
        }).then(function (options) {
            options.challenge = toBuffer(options.challenge);
            options.allowCredentials = decodeDescriptors(options.allowCredentials);

            return navigator.credentials.get({publicKey: options});
        }).then(function (credential) {
            submitWithCredential(form, credential);
        }).catch(function (error) {
            showError(button, error);
        });
    };

    const register = function (field) {
        const options = JSON.parse(field.dataset.options);
        options.challenge = toBuffer(options.challenge);
        options.user.id = toBuffer(options.user.id);
        options.excludeCredentials = decodeDescriptors(options.excludeCredentials);

        navigator.credentials.create({publicKey: options}).then(function (credential) {
            submitWithCredential(field.form, credential);
        }).catch(function (error) {
            showError(field, error);
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        const supported = typeof window.PublicKeyCredential === 'function';

        document.querySelectorAll('[data-teknoo-passkey-sign-in]').forEach(function (button) {
            if (!supported) {
                button.hidden = true;

                return;
            }

            button.addEventListener('click', function (event) {
                event.preventDefault();
                signIn(button);
            });
        });

        document.querySelectorAll('[data-teknoo-passkey-register]').forEach(function (field) {
            field.form.addEventListener('submit', function (event) {
                if (event.submitter?.hasAttribute('formaction')) {
                    return;
                }

                event.preventDefault();

                if (!supported) {
                    showError(field, new Error('WebAuthn is not available'));

                    return;
                }

                register(field);
            });
        });
    });
})();
