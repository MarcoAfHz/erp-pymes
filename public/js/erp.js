// Comportamiento del ERP. JavaScript normal y sin dependencias: todo funciona sin él,
// esto solo añade el cambio de tema y la confirmación antes de borrar.

// Tema claro / oscuro. Se guarda en localStorage; el <head> lo aplica antes de pintar.
document.querySelector('[data-cambiar-tema]')?.addEventListener('click', () => {
    const raiz = document.documentElement;
    const tema = raiz.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    raiz.setAttribute('data-bs-theme', tema);
    localStorage.setItem('tema', tema);
});

// Pide confirmación en los formularios marcados con data-confirmar (por ejemplo, borrar un cliente).
document.querySelectorAll('form[data-confirmar]').forEach((formulario) => {
    formulario.addEventListener('submit', (evento) => {
        if (!window.confirm(formulario.dataset.confirmar)) {
            evento.preventDefault();
        }
    });
});
