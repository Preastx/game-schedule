// Prośba o potwierdzenie przed nieodwracalnymi akcjami (usuwanie, odrzucanie).
// Formularz z atrybutem data-confirm="Treść pytania" wymaga potwierdzenia.
document.addEventListener('submit', function (event) {
    const form = event.target;
    const message = form.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

// Formularz rejestracji: pokazuje pola zależnie od wybranej opcji.
document.addEventListener('DOMContentLoaded', function () {
    const radios = document.querySelectorAll('input[name="mode"]');
    if (!radios.length) {
        return;
    }
    const joinBox = document.getElementById('join-fields');
    const createBox = document.getElementById('create-fields');

    function update() {
        const mode = document.querySelector('input[name="mode"]:checked')?.value;
        joinBox.hidden = mode !== 'join';
        createBox.hidden = mode !== 'create';
    }

    radios.forEach(r => r.addEventListener('change', update));
    update();
});
