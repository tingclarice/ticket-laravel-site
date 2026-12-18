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

        broadcastChannelChange(supabaseClient(), 'interest_registrations_changes');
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

function supabaseClient({ detectSessionInUrl = false } = {}) {
    const url = document.querySelector('meta[name="supabase-url"]')?.content;
    const anonKey = document.querySelector('meta[name="supabase-anon-key"]')?.content;

    if (! url || ! anonKey) {
        return null;
    }

    return createClient(url, anonKey, {
        auth: {
            persistSession: true,
            autoRefreshToken: true,
            detectSessionInUrl,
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

        const accountMessage = document.querySelector('#account-message');
        if (accountMessage) {
            accountMessage.hidden = true;
            accountMessage.textContent = '';
        }

        button.disabled = true;

        try {
            const configuredCallback = document.querySelector('meta[name="google-callback-url"]')?.content;
            const callbackPath = configuredCallback
                ? new URL(configuredCallback, window.location.origin).pathname
                : '/auth/google/callback';

            const { error } = await client.auth.signInWithOAuth({
                provider: 'google',
                options: {
                    redirectTo: `${window.location.origin}${callbackPath}`,
                },
            });

            if (error) {
                throw error;
            }
        } catch (error) {
            button.disabled = false;
            if (accountMessage) {
                accountMessage.textContent = error.message || 'Unable to start Google sign-in.';
                accountMessage.hidden = false;
            }
        }
    });
});

const googleCallbackForm = document.querySelector('#google-session-form');
if (googleCallbackForm) {
    const client = supabaseClient({ detectSessionInUrl: false });
    const message = document.querySelector('#google-auth-message');

    const submitAccessToken = (accessToken) => {
        document.querySelector('#google-access-token').value = accessToken;
        googleCallbackForm.submit();
    };

    const completeGoogleCallback = async () => {
        if (! client) {
            throw new Error('Google authentication is not configured.');
        }

        const callbackUrl = new URL(window.location.href);
        const hashParams = new URLSearchParams(callbackUrl.hash.replace(/^#/, ''));
        const oauthError = callbackUrl.searchParams.get('error_description')
            || callbackUrl.searchParams.get('error')
            || hashParams.get('error_description')
            || hashParams.get('error');

        if (oauthError) {
            throw new Error(oauthError);
        }

        const authCode = callbackUrl.searchParams.get('code');

        if (authCode) {
            const { data, error } = await client.auth.exchangeCodeForSession(authCode);

            if (error || ! data.session) {
                throw error || new Error('Google authentication did not return a session.');
            }

            callbackUrl.searchParams.delete('code');
            callbackUrl.searchParams.delete('sb_flow_id');
            window.history.replaceState(window.history.state, '', callbackUrl.toString());

            submitAccessToken(data.session.access_token);
            return;
        }

        const hashAccessToken = hashParams.get('access_token');
        if (hashAccessToken) {
            submitAccessToken(hashAccessToken);
            return;
        }

        const { data, error } = await client.auth.getSession();

        if (error) {
            throw error;
        }

        if (! data.session) {
            throw new Error('Google sign-in did not create a session. Please try again.');
        }

        submitAccessToken(data.session.access_token);
    };

    completeGoogleCallback().catch((error) => {
        message.textContent = error.message || 'Unable to complete Google sign-in.';
    });
}

function broadcastChannelChange(client, channelName) {
    if (! client || ! channelName) {
        return;
    }

    const realtimeChannel = client.channel(channelName);
    realtimeChannel.subscribe(async (status) => {
        if (status === 'SUBSCRIBED') {
            try {
                await realtimeChannel.send({
                    type: 'broadcast',
                    event: 'changed',
                    payload: {},
                });
            } finally {
                await client.removeChannel(realtimeChannel);
            }
        }
    });
}

function subscribeLiveFragment({ channelName, triggerElement, fragmentSelector, extraBroadcastChannels = [] }) {
    if (! triggerElement) {
        return;
    }

    const client = supabaseClient();
    if (! client) {
        return;
    }

    let isRefreshing = false;
    let refreshQueued = false;

    const refreshFragment = async () => {
        if (isRefreshing) {
            refreshQueued = true;
            return;
        }

        isRefreshing = true;

        try {
            const response = await fetch(window.location.href, {
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (! response.ok || response.redirected) {
                window.location.reload();
                return;
            }

            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextFragment = doc.querySelector(fragmentSelector);
            const currentFragment = document.querySelector(fragmentSelector);

            if (! nextFragment || ! currentFragment) {
                window.location.reload();
                return;
            }

            currentFragment.replaceWith(nextFragment);
        } catch {
            window.location.reload();
        } finally {
            isRefreshing = false;
            if (refreshQueued) {
                refreshQueued = false;
                refreshFragment();
            }
        }
    };

    let shouldBroadcastChange = triggerElement.dataset.broadcastChange === 'true';
    const channel = client.channel(channelName)
        .on('broadcast', { event: 'changed' }, () => {
            refreshFragment();
        })
        .subscribe((status) => {
            if (status === 'SUBSCRIBED' && shouldBroadcastChange) {
                shouldBroadcastChange = false;
                channel.send({
                    type: 'broadcast',
                    event: 'changed',
                    payload: {},
                });

                extraBroadcastChannels.forEach((extraChannel) => {
                    broadcastChannelChange(supabaseClient(), extraChannel);
                });
            }
        });
}

const adminTable = document.querySelector('#admin-registration-table');
if (adminTable) {
    subscribeLiveFragment({
        channelName: 'interest_registrations_changes',
        triggerElement: adminTable,
        fragmentSelector: '#admin-registration-table tbody',
    });
}

const adminReservationTable = document.querySelector('#admin-reservation-table');
if (adminReservationTable) {
    const broadcastUserId = adminReservationTable.dataset.broadcastUserId;
    subscribeLiveFragment({
        channelName: 'admin_ticket_orders_changes',
        triggerElement: adminReservationTable,
        fragmentSelector: '#admin-reservation-table tbody',
        extraBroadcastChannels: broadcastUserId ? [`ticket_orders_changes_${broadcastUserId}`] : [],
    });
}

const ticketReservations = document.querySelector('#ticket-reservations');
if (ticketReservations?.dataset.userId) {
    subscribeLiveFragment({
        channelName: `ticket_orders_changes_${ticketReservations.dataset.userId}`,
        triggerElement: ticketReservations,
        fragmentSelector: '#ticket-reservations-list',
        extraBroadcastChannels: ['admin_ticket_orders_changes'],
    });

    const editDialog = document.querySelector('#edit-reservation-dialog');
    const editForm = document.querySelector('#edit-reservation-form');
    const editType = document.querySelector('#edit-ticket-type');
    const editCount = document.querySelector('#edit-ticket-count');

    const cancelDialog = document.querySelector('#cancel-reservation-dialog');
    const cancelForm = document.querySelector('#cancel-reservation-form');
    const cancelSummary = document.querySelector('#cancel-reservation-summary');

    [editDialog, cancelDialog].forEach((dialog) => {
        dialog?.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    ticketReservations.addEventListener('click', (event) => {
        const editButton = event.target.closest('[data-edit-reservation]');
        if (editButton && editDialog && editForm && editType && editCount) {
            editForm.action = editButton.dataset.updateUrl || '';
            editType.value = editButton.dataset.ticketType || 'Regular';
            editCount.value = editButton.dataset.ticketCount || '1';
            editDialog.showModal();
            return;
        }

        const cancelButton = event.target.closest('[data-cancel-reservation]');
        if (cancelButton && cancelDialog && cancelForm && cancelSummary) {
            cancelForm.action = cancelButton.dataset.deleteUrl || '';
            const label = cancelButton.dataset.reservationLabel;
            cancelSummary.textContent = label
                ? `Are you sure you want to cancel your reservation (${label})?`
                : 'Are you sure you want to cancel this reservation?';
            cancelDialog.showModal();
        }
    });
}
