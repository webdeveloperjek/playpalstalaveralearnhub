'use strict';

const menu = document.querySelector('.menu');
const header = document.querySelector('.header-inner');
const navigation = document.querySelector('#navigation');
const mobile = window.matchMedia('(max-width: 700px)');

function updateMenu(open = false) {
    menu.hidden = !mobile.matches;
    navigation.hidden = mobile.matches && !open;
    menu.setAttribute('aria-expanded', String(mobile.matches && open));
}

header.classList.add('is-enhanced');
updateMenu();
mobile.addEventListener('change', () => updateMenu());
menu.addEventListener('click', () => updateMenu(navigation.hidden));
navigation.addEventListener('click', (event) => {
    if (event.target.closest('a') && mobile.matches) updateMenu();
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

const reservation = document.querySelector('#reserve');
if (reservation) {
    reservation.addEventListener('submit', (event) => {
        event.preventDefault();
        const details = new FormData(reservation);
        const lines = ['Hello Playpals, I’d like to request a class slot.', ''];
        for (const [field, value] of details) {
            if (value.trim()) lines.push(field + ': ' + value.trim());
        }
        const subject = encodeURIComponent('Playpals reservation request');
        const body = encodeURIComponent(lines.join('\r\n'));
        const status = document.querySelector('#reservation-status');
        status.textContent = 'Send the draft from your email app to finish. If it doesn’t open, use the hub’s Facebook or phone links.';
        status.hidden = false;
        window.location.href = reservation.action + '?subject=' + subject + '&body=' + body;
    });
}

const lightbox = document.querySelector('.lightbox');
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
