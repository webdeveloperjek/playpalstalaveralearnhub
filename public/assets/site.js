'use strict';

const menu = document.querySelector('.menu');
const header = document.querySelector('.header-inner');
const navigation = document.querySelector('#navigation');
const mobile = window.matchMedia('(max-width: 760px)');

function updateMenu(open = false) {
    menu.hidden = !mobile.matches;
    navigation.hidden = mobile.matches && !open;
    menu.setAttribute('aria-expanded', String(mobile.matches && open));
}

const videoLink = document.querySelector('[data-video]');
const playerDialog = document.querySelector('#play-preview');
if (videoLink && playerDialog && typeof playerDialog.showModal === 'function') {
    const player = playerDialog.querySelector('video');
    videoLink.setAttribute('aria-haspopup', 'dialog');
    videoLink.addEventListener('click', (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        playerDialog.showModal();
        if (!player.hasAttribute('src')) player.src = videoLink.href;
        player.play().catch(() => {
            // Native controls remain available if the browser blocks playback.
        });
    });
    playerDialog.addEventListener('close', () => {
        player.pause();
        if (player.readyState) player.currentTime = 0;
        videoLink.focus();
    });
}

header.classList.add('is-enhanced');
updateMenu();
mobile.addEventListener('change', () => updateMenu());
menu.addEventListener('click', () => updateMenu(navigation.hidden));
navigation.addEventListener('click', (event) => {
    if (event.target.closest('a') && mobile.matches) updateMenu();
});
header.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && mobile.matches && !navigation.hidden) {
        updateMenu();
        menu.focus();
    }
});

const kind = document.querySelector('#request-kind');
const program = document.querySelector('#request-program');
function updateProgram() {
    program.required = kind.value === 'reservation';
    program.options[0].textContent = program.required ? 'Choose a program' : 'Help me choose';
}
if (kind && program) {
    kind.addEventListener('change', updateProgram);
    updateProgram();

    document.querySelectorAll('[data-kind]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            kind.value = link.dataset.kind;
            if (link.dataset.program) program.value = link.dataset.program;
            updateProgram();
            window.location.hash = 'enquire';
            kind.focus({ preventScroll: true });
        });
    });
}

const lightbox = document.querySelector('#gallery .lightbox');
if (typeof lightbox.showModal === 'function') {
    const photo = lightbox.querySelector('img');
    const caption = lightbox.querySelector('p');
    document.querySelectorAll('[data-photo]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            photo.src = link.href;
            photo.alt = link.querySelector('img').alt;
            caption.textContent = link.dataset.photo;
            lightbox.showModal();
        });
    });
}
