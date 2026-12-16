<?php
require __DIR__ . '/../includes/functions.php';
requireQuizzeoLogin();
if ($_SESSION['quizzeo_user']['role'] !== 'admin') {
    http_response_code(403);
    exit('Accès réservé aux administrateurs.');
}

if (($_GET['view'] ?? '') === 'create') {
    $error = '';
    $title = '';
    $description = '';
    $seconds = 30;
    $questions = [['text' => '', 'choices' => ['', '', '', ''], 'answer' => '0']];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $seconds = filter_var($_POST['seconds'] ?? null, FILTER_VALIDATE_INT);
        $questions = $_POST['questions'] ?? [];
        if (!hash_equals($_SESSION['login_token'], (string) ($_POST['token'] ?? ''))) {
            $error = 'Le formulaire a expiré. Réessayez.';
        } elseif ($title === '' || mb_strlen($title) > 200 || mb_strlen($description) > 2000 || $seconds === false || $seconds < 5 || $seconds > 300 || !is_array($questions) || count($questions) < 1 || count($questions) > 30) {
            $error = 'Vérifiez le titre, la durée (5 à 300 secondes) et le nombre de questions (1 à 30).';
        } else {
            foreach ($questions as $question) {
                if (!is_array($question) || !isset($question['text'], $question['choices'], $question['answer']) || !is_string($question['text']) || trim($question['text']) === '' || mb_strlen($question['text']) > 1000 || !is_array($question['choices']) || count($question['choices']) !== 4 || !in_array((string) $question['answer'], ['0', '1', '2', '3'], true)) {
                    $error = 'Chaque question doit avoir un énoncé, quatre réponses et une bonne réponse.';
                    break;
                }
                foreach ($question['choices'] as $choice) {
                    if (!is_string($choice) || trim($choice) === '' || mb_strlen($choice) > 500) {
                        $error = 'Renseignez les quatre réponses de chaque question.';
                        break 2;
                    }
                }
            }
        }
        if ($error === '') {
            try {
                $database = quizzeoDatabase();
                $database->beginTransaction();
                $insertQuiz = $database->prepare('INSERT INTO quizzes (title, description) VALUES (?, ?)');
                $insertQuiz->execute([$title, $description]);
                $quizId = $database->lastInsertId();
                $insertQuestion = $database->prepare('INSERT INTO questions (quiz_id, question_text, position) VALUES (?, ?, ?)');
                $insertChoice = $database->prepare('INSERT INTO choices (question_id, choice_text, is_correct, position) VALUES (?, ?, ?, ?)');
                foreach (array_values($questions) as $position => $question) {
                    $insertQuestion->execute([$quizId, trim($question['text']), $position]);
                    $questionId = $database->lastInsertId();
                    foreach (array_values($question['choices']) as $choicePosition => $choice) {
                        $insertChoice->execute([$questionId, trim($choice), $choicePosition === (int) $question['answer'] ? 1 : 0, $choicePosition]);
                    }
                }
                $setting = $database->prepare('INSERT INTO quiz_settings (quiz_key, seconds_per_question) VALUES (?, ?)');
                $setting->execute(['db-' . $quizId, $seconds]);
                $database->commit();
                header('Location: index.php');
                exit;
            } catch (PDOException $exception) {
                if (isset($database) && $database->inTransaction()) {
                    $database->rollBack();
                }
                $error = 'Impossible d’enregistrer le quiz. Vérifiez la base de données.';
            }
        }
        if (!is_array($questions) || !$questions) {
            $questions = [['text' => '', 'choices' => ['', '', '', ''], 'answer' => '0']];
        }
    }

    function escapeCreate($value): string
    {
        return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Créer un quiz - Quizzeo</title><link rel="stylesheet" href="css/style.css"></head>
    <body>
        <p><a href="index.php">Retour au catalogue</a></p>
        <h1 class="page-title">Créer un quiz</h1>
        <?php if ($error !== ''): ?><p class="login-error" role="alert"><?= escapeCreate($error) ?></p><?php endif; ?>
        <form method="post" class="editor-form" id="editor-form">
            <input type="hidden" name="token" value="<?= escapeCreate($_SESSION['login_token']) ?>">
            <div class="editor-meta">
                <label for="title">Titre du quiz</label><input id="title" name="title" maxlength="200" required value="<?= escapeCreate($title) ?>">
                <label for="description">Description</label><textarea id="description" name="description" maxlength="2000" rows="2"><?= escapeCreate($description) ?></textarea>
                <label for="seconds">Temps par question (secondes)</label><input id="seconds" name="seconds" type="number" min="5" max="300" required value="<?= escapeCreate($seconds ?: 30) ?>">
            </div>
            <div id="question-editor">
                <?php foreach (array_values($questions) as $index => $question): ?>
                <fieldset class="editor-question">
                    <legend>Question <?= $index + 1 ?></legend>
                    <label for="question-<?= $index ?>">Question</label>
                    <input id="question-<?= $index ?>" name="questions[<?= $index ?>][text]" maxlength="1000" required value="<?= escapeCreate($question['text'] ?? '') ?>">
                    <?php for ($choiceIndex = 0; $choiceIndex < 4; $choiceIndex++): ?>
                        <div class="editor-choice"><input type="radio" name="questions[<?= $index ?>][answer]" value="<?= $choiceIndex ?>" aria-label="Bonne réponse <?= $choiceIndex + 1 ?>" <?= (string) ($question['answer'] ?? '0') === (string) $choiceIndex ? 'checked' : '' ?>><label for="choice-<?= $index ?>-<?= $choiceIndex ?>">Réponse <?= $choiceIndex + 1 ?></label><input id="choice-<?= $index ?>-<?= $choiceIndex ?>" name="questions[<?= $index ?>][choices][]" maxlength="500" required value="<?= escapeCreate($question['choices'][$choiceIndex] ?? '') ?>"></div>
                    <?php endfor; ?>
                    <button class="remove-question secondary-button" type="button">Supprimer la question</button>
                </fieldset>
                <?php endforeach; ?>
            </div>
            <div class="editor-actions"><button class="secondary-button" type="button" id="add-question">Ajouter une question</button><button type="submit">Enregistrer le quiz</button></div>
        </form>
        <script src="js/editor.js" defer></script>
    </body>
    </html>
    <?php
    exit;
}

$quizzes = getAllQuizzes();
$error = '';
$saved = isset($_GET['saved']);
$deleted = isset($_GET['deleted']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quizId = $_POST['quiz'] ?? '';
    $action = $_POST['action'] ?? '';
    if (!hash_equals($_SESSION['login_token'], (string) ($_POST['token'] ?? '')) || !is_string($quizId) || !isset($quizzes[$quizId])) {
        http_response_code(403);
        exit('Requête invalide.');
    }
    if ($action === 'delete') {
        $database = quizzeoDatabase();
        try {
            $database->beginTransaction();
            $database->prepare('INSERT IGNORE INTO deleted_quizzes (quiz_key) VALUES (?)')->execute([$quizId]);
            $database->prepare('DELETE FROM student_results WHERE quiz_key = ?')->execute([$quizId]);
            $database->prepare('DELETE FROM quiz_settings WHERE quiz_key = ?')->execute([$quizId]);
            if (preg_match('/^db-([1-9][0-9]*)$/', $quizId, $matches)) {
                $database->prepare('DELETE FROM quizzes WHERE id = ?')->execute([$matches[1]]);
            }
            $database->commit();
            header('Location: manage.php?deleted=1');
            exit;
        } catch (PDOException $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            $error = 'Impossible de supprimer le quiz. Réessayez.';
        }
    } elseif ($action === 'duration') {
        $seconds = filter_var($_POST['seconds'] ?? null, FILTER_VALIDATE_INT);
        if ($seconds === false || $seconds < 5 || $seconds > 300) {
            $error = 'Vérifiez la durée : elle doit être comprise entre 5 et 300 secondes.';
        } else {
            $statement = quizzeoDatabase()->prepare('INSERT INTO quiz_settings (quiz_key, seconds_per_question) VALUES (?, ?) ON DUPLICATE KEY UPDATE seconds_per_question = VALUES(seconds_per_question)');
            $statement->execute([$quizId, $seconds]);
            header('Location: manage.php?saved=1');
            exit;
        }
    } else {
        http_response_code(400);
        exit('Action invalide.');
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gérer les quiz - Quizzeo</title><link rel="stylesheet" href="css/style.css"></head>
<body>
    <p><a href="index.php">Retour au catalogue</a></p>
    <h1 class="page-title">Gérer les quiz</h1>
    <?php if ($error !== ''): ?><p class="login-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if ($saved): ?><p class="success-message" role="status">Durée enregistrée.</p><?php endif; ?>
    <?php if ($deleted): ?><p class="success-message" role="status">Quiz supprimé.</p><?php endif; ?>
    <div class="manage-list">
        <?php if (!$quizzes): ?><p class="empty-state">Aucun quiz disponible.</p><?php endif; ?>
        <?php foreach ($quizzes as $quiz): ?>
        <article class="manage-row">
            <div><h2><?= htmlspecialchars($quiz['title'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= count($quiz['questions']) ?> questions</p></div>
            <div class="manage-controls"><form method="post" class="duration-form">
                <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['login_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="quiz" value="<?= htmlspecialchars($quiz['id'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="duration">
                <label for="time-<?= htmlspecialchars($quiz['id'], ENT_QUOTES, 'UTF-8') ?>">Secondes / question</label>
                <input id="time-<?= htmlspecialchars($quiz['id'], ENT_QUOTES, 'UTF-8') ?>" name="seconds" type="number" min="5" max="300" value="<?= $quiz['seconds'] ?>" required>
                <button type="submit">Enregistrer</button>
            </form>
            <form method="post" class="delete-quiz-form" onsubmit="return confirm('Supprimer ce quiz et tous ses résultats ? Cette action est irréversible.')">
                <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['login_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="quiz" value="<?= htmlspecialchars($quiz['id'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="delete">
                <button class="delete-button" type="submit" aria-label="Supprimer <?= htmlspecialchars($quiz['title'], ENT_QUOTES, 'UTF-8') ?>">Supprimer</button>
            </form></div>
        </article>
        <?php endforeach; ?>
    </div>
</body>
</html>