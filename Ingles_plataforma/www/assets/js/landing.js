const practice = document.querySelector('#sample-practice');
const practiceFeedback = practice.querySelector('[data-practice-feedback]');

practice.addEventListener('change', () => {
    practiceFeedback.textContent = '';
});

practice.addEventListener('submit', (event) => {
    event.preventDefault();
    const answer = new FormData(practice).get('handover-answer');
    practiceFeedback.textContent = answer === 'repair'
        ? 'Correto. Still pending significa “ainda pendente”.'
        : 'Tente novamente. Procure na primeira fala o que aparece antes de is still pending.';
});

const enrollment = document.querySelector('#enrollment-form');
const feedback = enrollment.querySelector('[data-enrollment-feedback]');
const submit = enrollment.querySelector('button[type="submit"]');
const submitLabel = submit.querySelector('[data-submit-label]');

function showFeedback(success, message) {
    feedback.classList.toggle('form-message--success', success);
    feedback.classList.toggle('form-message--error', !success);
    feedback.textContent = message;
}

enrollment.addEventListener('submit', async (event) => {
    event.preventDefault();
    submit.disabled = true;
    submitLabel.textContent = 'Enviando…';
    enrollment.setAttribute('aria-busy', 'true');
    feedback.textContent = '';
    try {
        const response = await fetch(enrollment.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new FormData(enrollment),
        });
        const result = await response.json();
        const success = response.ok && result.success === true;
        showFeedback(success, result.message);
        if (success) enrollment.reset();
    } catch {
        showFeedback(false, 'Não foi possível enviar a inscrição. Tente novamente.');
    } finally {
        submit.disabled = false;
        submitLabel.textContent = 'Enviar inscrição';
        enrollment.removeAttribute('aria-busy');
    }
});
