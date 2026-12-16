const editor = document.querySelector('#question-editor');
const addQuestion = document.querySelector('#add-question');

function renumberQuestions() {
    editor.querySelectorAll('.editor-question').forEach((question, index) => {
        question.querySelector('legend').textContent = `Question ${index + 1}`;
        question.querySelectorAll('[name]').forEach((input) => {
            input.name = input.name.replace(/questions\[\d+\]/, `questions[${index}]`);
        });
        question.querySelectorAll('[id]').forEach((input) => {
            input.id = input.id.replace(/^(question|choice)-\d+/, `$1-${index}`);
        });
        question.querySelectorAll('label[for]').forEach((label) => {
            label.htmlFor = label.htmlFor.replace(/^(question|choice)-\d+/, `$1-${index}`);
        });
    });
}

function appendQuestion() {
    if (editor.children.length >= 30) return;
    const question = editor.querySelector('.editor-question').cloneNode(true);
    question.querySelectorAll('input:not([type="radio"])').forEach((input) => { input.value = ''; });
    const radios = question.querySelectorAll('input[type="radio"]');
    radios.forEach((radio) => { radio.checked = false; });
    editor.appendChild(question);
    renumberQuestions();
    radios[0].checked = true;
}

addQuestion.addEventListener('click', () => appendQuestion());
editor.addEventListener('click', (event) => {
    if (event.target.matches('.remove-question') && editor.children.length > 1) {
        event.target.closest('.editor-question').remove();
        renumberQuestions();
    }
});