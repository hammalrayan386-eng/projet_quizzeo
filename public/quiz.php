<?php
require __DIR__ . '/../includes/functions.php';
requireQuizzeoLogin();

// 1. Récupérer le quiz demandé dans l'URL
$id = $_GET['id'] ?? null;
$quiz = getQuiz($id);
$score = null;
$resultError = '';
if ($quiz !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $attemptToken = $_POST['attempt_token'] ?? '';
    if (!is_string($attemptToken) || !isset($_SESSION['quiz_attempts'][$attemptToken]) || $_SESSION['quiz_attempts'][$attemptToken] !== $id) {
        http_response_code(400);
        exit('Cette tentative a expiré ou a déjà été envoyée.');
    }
    $score = 0;
    foreach ($quiz['questions'] as $index => $question) {
        $answer = $_POST['q' . $index] ?? null;
        if (is_string($answer) && ctype_digit($answer) && (int) $answer === $question['answer']) {
            $score++;
        }
    }
    if ($_SESSION['quizzeo_user']['role'] === 'eleve') {
        try {
            $statement = quizzeoDatabase()->prepare('INSERT INTO student_results (attempt_token, quiz_key, student_name, correct_answers, total_questions) VALUES (?, ?, ?, ?, ?)');
            $statement->execute([$attemptToken, $id, $_SESSION['quizzeo_user']['username'], $score, count($quiz['questions'])]);
        } catch (PDOException $exception) {
            $resultError = 'Le score n’a pas pu être enregistré dans le classement.';
        }
    }
    unset($_SESSION['quiz_attempts'][$attemptToken]);
} elseif ($quiz !== null) {
    $attemptToken = bin2hex(random_bytes(32));
    $_SESSION['quiz_attempts'] = array_slice($_SESSION['quiz_attempts'] ?? [], -19, null, true);
    $_SESSION['quiz_attempts'][$attemptToken] = $id;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quizzeo - Quiz</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <p><a href="index.php">Retour au catalogue</a></p>

<?php if ($quiz === null): ?>

    <h1>Quiz introuvable</h1>
    <p>Ce quiz n'existe pas ou le lien est incorrect.</p>
    <p><a href="index.php">Retourner au catalogue</a></p>

<?php else: ?>

    <h1><?= htmlspecialchars($quiz['title']) ?></h1>
    <p><?= htmlspecialchars($quiz['description']) ?></p>

    <?php if ($score !== null): ?>
        <section class="quiz-result" aria-live="polite">
            <p>Quiz terminé</p>
            <h2>Ton score</h2>
            <p class="result-score"><?= $score ?> <span>/ <?= count($quiz['questions']) ?></span></p>
            <?php if ($resultError !== ''): ?><p class="login-error" role="alert"><?= htmlspecialchars($resultError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <a href="quiz.php?id=<?= urlencode($quiz['id']) ?>">Rejouer</a>
            <a href="leaderboard.php?quiz=<?= urlencode($quiz['id']) ?>">Voir le classement</a>
        </section>
    <?php else: ?>
    <div class="quiz-progress" hidden>
        <p id="question-progress" aria-live="polite"></p>
        <p class="quiz-timer"><span id="timer" aria-live="off"><?= $quiz['seconds'] ?></span> <span>secondes</span></p>
    </div>
    <form method="post" action="quiz.php?id=<?= urlencode($quiz['id']) ?>" id="quiz-form" data-seconds="<?= $quiz['seconds'] ?>">
        <input type="hidden" name="attempt_token" value="<?= htmlspecialchars($attemptToken, ENT_QUOTES, 'UTF-8') ?>">
        <?php foreach ($quiz['questions'] as $i => $question): ?>
            <fieldset>
                <legend>Question <?= $i + 1 ?> : <?= htmlspecialchars($question['text']) ?></legend>

                <?php foreach ($question['choices'] as $j => $choice): ?>
                    <label>
                        <input type="radio" name="q<?= $i ?>" value="<?= $j ?>">
                        <?= htmlspecialchars($choice) ?>
                    </label><br>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>

        <button type="submit" id="quiz-next">Envoyer mes réponses</button>
    </form>
    <script src="js/quiz.js" defer></script>
    <?php endif; ?>

<?php endif; ?>
</body>
</html>