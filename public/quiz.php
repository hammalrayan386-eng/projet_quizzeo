<?php
require __DIR__ . '/../includes/functions.php';

// 1. Récupérer le quiz demandé dans l'URL
$id = $_GET['id'] ?? null;
$quiz = getQuiz($id);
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

    <form method="post" action="quiz.php?id=<?= urlencode($quiz['id']) ?>">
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

        <button type="submit">Envoyer mes réponses</button>
    </form>

<?php endif; ?>
</body>
</html>