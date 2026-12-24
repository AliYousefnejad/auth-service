import { Passkeys } from '@laravel/passkeys';

const PASSWORD_CONFIRMATION_REQUIRED = 423;

const runWithButton = async (container, action) => {
    const button = container.querySelector('button');
    const errorMessage = container.querySelector('[data-passkey-error]');

    button.disabled = true;
    errorMessage.textContent = '';

    try {
        await action();
    } catch (error) {
        if (error.status === PASSWORD_CONFIRMATION_REQUIRED) {
            window.location.reload();

            return;
        }

        errorMessage.textContent = error.message;
    } finally {
        button.disabled = false;
    }
};

const loginContainer = document.querySelector('[data-passkey-login]');

if (loginContainer && Passkeys.isSupported()) {
    loginContainer.hidden = false;

    loginContainer.querySelector('button').addEventListener('click', () =>
        runWithButton(loginContainer, async () => {
            const remember = document.querySelector('input[name="remember"]').checked;
            const { redirect } = await Passkeys.verify({ remember });

            window.location.assign(redirect);
        }),
    );
}

const registerForm = document.querySelector('[data-passkey-register]');

if (registerForm) {
    registerForm.addEventListener('submit', (event) => {
        event.preventDefault();

        runWithButton(registerForm, async () => {
            await Passkeys.register({ name: registerForm.elements.namedItem('name').value });

            window.location.reload();
        });
    });
}
