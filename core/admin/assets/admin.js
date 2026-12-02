// Tropical core admin — the only script the admin needs.
// Forms with data-confirm="Question?" ask before submitting.
document.addEventListener('submit', function (event) {
    var form = event.target;
    var question = form.getAttribute('data-confirm');
    if (question && !window.confirm(question)) {
        event.preventDefault();
    }
});
