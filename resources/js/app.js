import { createClient } from '@supabase/supabase-js';

document.querySelectorAll('[data-close-dialog]').forEach((button) => {
    button.addEventListener('click', () => {
        button.closest('dialog')?.close();
    });
});

const form = document.querySelector('#registration-form');
if (form) {
const formFields = {
    fullName: document.querySelector('#full-name'),
    email: document.querySelector('#email'),
    ticketType: document.querySelector('#ticket-type'),
    ticketCount: document.querySelector('#ticket-count'),
};
const submitButton = document.querySelector('#submit-button');
const formMessage = document.querySelector('#form-message');
const confirmation = document.querySelector('#confirmation');
const touchedFields = new Set();
const errorIds = {
    fullName: 'full-name-error',
    email: 'email-error',
    ticketType: 'ticket-type-error',
    ticketCount: 'ticket-count-error',
};

function getFieldError(fieldName) {
    const field = formFields[fieldName];
    const value = field.value.trim();

    if (fieldName === 'fullName' && value === '') {
        return 'Please enter your full name.';
    }

    if (fieldName === 'email') {
        if (value === '') {
            return 'Please enter your email address.';
        }

        if (!field.validity.valid) {
            return 'Please enter a valid email address.';
        }
    }

    if (fieldName === 'ticketType' && value === '') {
        return 'Please choose a ticket type.';
    }

    if (fieldName === 'ticketCount') {
        const count = Number(value);

        if (value === '' || !Number.isInteger(count)) {
            return 'Please enter a whole number of tickets.';
        }

        if (count < 1 || count > 6) {
            return 'Choose between 1 and 6 tickets.';
        }
    }

    return '';
}

function validateField(fieldName) {
    const field = formFields[fieldName];
    const error = getFieldError(fieldName);
    const errorElement = document.querySelector(`#${errorIds[fieldName]}`);

    field.setAttribute('aria-invalid', error ? 'true' : 'false');
    errorElement.textContent = error;

    return error === '';
}

function showFormMessage(message) {
    formMessage.textContent = message;
    formMessage.hidden = false;
}

for (const [fieldName, field] of Object.entries(formFields)) {
    field.addEventListener('blur', () => {
        touchedFields.add(fieldName);
        validateField(fieldName);
    });

    field.addEventListener('input', () => {
        if (touchedFields.has(fieldName)) {
            validateField(fieldName);
        }
    });

    field.addEventListener('change', () => {
        if (touchedFields.has(fieldName)) {
            validateField(fieldName);
        }
    });
}

document.querySelectorAll('[data-quantity-step]').forEach((button) => {
    button.addEventListener('click', () => {
        const field = formFields.ticketCount;
        const step = Number(button.dataset.quantityStep);
        const currentCount = Number.parseInt(field.value, 10);
        const baseCount = Number.isNaN(currentCount) ? 1 : currentCount;

        field.value = String(Math.max(1, Math.min(6, baseCount + step)));

        if (touchedFields.has('ticketCount')) {
            validateField('ticketCount');
        }
    });
});

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    formMessage.hidden = true;

    const isValid = Object.keys(formFields).map(validateField).every(Boolean);

    if (!isValid) {
        const firstInvalidField = Object.values(formFields).find((field) => field.getAttribute('aria-invalid') === 'true');
        firstInvalidField?.focus();
        return;
    }

    const accountAuthenticated = document.querySelector('meta[name="account-authenticated"]')?.content === 'true';
    if (! accountAuthenticated) {
        document.querySelector('#ticket-account-dialog')?.showModal();
        return;
    }

    submitButton.disabled = true;
    submitButton.querySelector('span').textContent = 'Sending your confirmation…';
    let isSuccessful = false;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({
                fullName: formFields.fullName.value.trim(),
                email: formFields.email.value.trim(),
                ticketType: formFields.ticketType.value,
                ticketCount: Number(formFields.ticketCount.value),
            }),
        });
        let result;

        try {
            result = await response.json();
        } catch {
            throw new Error('The server returned an unexpected response. Please refresh the page and try again.');
        }

        if (response.status === 422) {
            for (const [fieldName, field] of Object.entries(formFields)) {
                const error = result.errors?.[fieldName]?.[0] ?? '';

                field.setAttribute('aria-invalid', error ? 'true' : 'false');
                document.querySelector(`#${errorIds[fieldName]}`).textContent = error;
            }

            const firstInvalidField = Object.values(formFields).find((field) => field.getAttribute('aria-invalid') === 'true');
            firstInvalidField?.focus();
            return;
        }

        if (!response.ok) {
            throw new Error(result.message || 'We couldn’t complete your registration. Please try again.');
        }

        const registration = result.registration;

        document.querySelector('#confirmation-name').textContent = registration.fullName;
        document.querySelector('#confirmation-ticket').textContent = registration.ticketType;
        document.querySelector('#confirmation-count').textContent = `${registration.ticketCount} ${registration.ticketCount === 1 ? 'ticket' : 'tickets'}`;

        form.hidden = true;
        confirmation.hidden = false;
        confirmation.focus();
        isSuccessful = true;

        const realtimeClient = supabaseClient();
        if (realtimeClient) {
            const realtimeChannel = realtimeClient.channel('interest_registrations_changes');
            realtimeChannel.subscribe((status) => {
                if (status === 'SUBSCRIBED') {
                    realtimeChannel.send({
                        type: 'broadcast',
                        event: 'changed',
                        payload: {},
                    });
                }
            });
        }
    } catch (error) {
        showFormMessage(error.message || 'We couldn’t complete your registration. Please check your connection and try again.');
        console.error('Unable to submit the fan registration.', error);
    } finally {
        if (!isSuccessful) {
            submitButton.disabled = false;
            submitButton.querySelector('span').textContent = 'Count me in';
        }
    }
});
}

function supabaseClient() {
    const url = document.querySelector('meta[name="supabase-url"]')?.content;
    const anonKey = document.querySelector('meta[name="supabase-anon-key"]')?.content;

    if (! url || ! anonKey) {
        return null;
    }

    return createClient(url, anonKey, {
        auth: {
            persistSession: true,
            autoRefreshToken: true,
            detectSessionInUrl: true,
            flowType: 'pkce',
        },
    });
}

document.querySelectorAll('[data-google-auth]').forEach((button) => {
    button.addEventListener('click', async () => {
        const client = supabaseClient();
        if (! client) {
            return;
        }

        button.disabled = true;
        await client.auth.signInWithOAuth({
            provider: 'google',
            options: {
                redirectTo: document.querySelector('meta[name="google-callback-url"]')?.content
                    || `${window.location.origin}/auth/google/callback`,
            },
        });
    });
});

const googleCallbackForm = document.querySelector('#google-session-form');
if (googleCallbackForm) {
    const client = supabaseClient();
    const message = document.querySelector('#google-auth-message');

    if (! client) {
        message.textContent = 'Google authentication is not configured.';
    } else {
        const callbackUrl = new URL(window.location.href);
        const authCode = callbackUrl.searchParams.get('code');

        const exchangeSession = (code) => client.auth.exchangeCodeForSession(code)
            .then(({ data, error }) => {
                if (error || ! data.session) {
                    throw error || new Error('Google authentication did not return a session.');
                }

                document.querySelector('#google-access-token').value = data.session.access_token;
                googleCallbackForm.submit();
            });

        if (authCode) {
            exchangeSession(authCode).catch((error) => {
                message.textContent = error.message || 'Unable to complete Google sign-in.';
            });
        } else {
            client.auth.getSession()
                .then(({ data, error }) => {
                    if (error) {
                        throw error;
                    }

                    if (! data.session) {
                        throw new Error('Google sign-in did not create a session. Please try again.');
                    }

                    document.querySelector('#google-access-token').value = data.session.access_token;
                    googleCallbackForm.submit();
                })
                .catch((error) => {
                    message.textContent = error.message || 'Unable to complete Google sign-in.';
                });
        }
    }
}

if (document.querySelector('#admin-registration-table')) {
    const client = supabaseClient();

    if (client) {
        client.channel('interest_registrations_changes')
            .on('broadcast', { event: 'changed' }, () => {
                window.location.reload();
            })
            .subscribe();
    }
}
