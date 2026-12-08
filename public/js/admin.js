document.addEventListener('submit', (event) => {
    if (event.target.matches('[data-confirm-delete]') && !window.confirm('Удалить запись?')) {
        event.preventDefault();
    }
});

function hideFailedPoster(image) {
    if (image.matches('.film-poster img')) {
        image.hidden = true;
    }
}

document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement) {
        hideFailedPoster(event.target);
    }
}, true);

document.querySelectorAll('.film-poster img').forEach((image) => {
    if (image.complete && image.naturalWidth === 0) {
        hideFailedPoster(image);
    }
});
