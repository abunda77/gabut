// Mobile PWA — progressive enhancement: service worker, install, form aids.

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
    });
}

let installPrompt = null;
const installButton = document.querySelector('[data-install-app]');

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;

    if (installButton) {
        installButton.hidden = false;
    }
});

if (installButton) {
    installButton.addEventListener('click', async () => {
        if (!installPrompt) {
            return;
        }

        installPrompt.prompt();
        await installPrompt.userChoice;
        installPrompt = null;
        installButton.hidden = true;
    });
}

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);

        if (!input) {
            return;
        }

        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        button.textContent = reveal ? 'sembunyikan' : 'lihat';
    });
});

document.querySelectorAll('[data-image-preview]').forEach((input) => {
    const target = document.getElementById(input.dataset.imagePreview);

    if (!target) {
        return;
    }

    input.addEventListener('change', () => {
        target.innerHTML = '';

        [...input.files].forEach((file) => {
            const image = document.createElement('img');
            image.className = 'm-thumb';
            image.alt = file.name;
            image.src = URL.createObjectURL(file);
            target.append(image);
        });

        target.hidden = input.files.length === 0;
    });
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});
