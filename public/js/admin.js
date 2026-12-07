document.addEventListener('submit', (event) => {
    if (event.target.matches('[data-confirm-delete]') && !window.confirm('Удалить запись?')) {
        event.preventDefault();
    }
});
