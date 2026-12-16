const quizForm = document.querySelector('#quiz-form');
const questions = Array.from(quizForm.querySelectorAll('fieldset'));
const progress = document.querySelector('.quiz-progress');
const progressText = document.querySelector('#question-progress');
const timer = document.querySelector('#timer');
const nextButton = document.querySelector('#quiz-next');
const secondsPerQuestion = Number(quizForm.dataset.seconds) || 30;
let questionIndex = 0;
let deadline;
let interval;

function showQuestion() {
    questions.forEach((question, index) => {
        question.hidden = index !== questionIndex;
    });
    progressText.textContent = `Question ${questionIndex + 1} / ${questions.length}`;
    nextButton.textContent = questionIndex === questions.length - 1 ? 'Terminer le quiz' : 'Question suivante';
    deadline = Date.now() + secondsPerQuestion * 1000;
    timer.textContent = String(secondsPerQuestion);
}

function advanceQuestion() {
    if (questionIndex === questions.length - 1) {
        clearInterval(interval);
        quizForm.submit();
        return;
    }
    questionIndex += 1;
    showQuestion();
}

if (questions.length > 0) {
    progress.hidden = false;
    showQuestion();
    quizForm.addEventListener('submit', (event) => {
        event.preventDefault();
        advanceQuestion();
    });
    interval = setInterval(() => {
        const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        timer.textContent = remaining;
        if (remaining === 0) {
            advanceQuestion();
        }
    }, 200);
}