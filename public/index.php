<?php
require __DIR__ . '/../includes/functions.php';

$quizzes = getAllQuizzes();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quizzeo - Catalogue</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <h1>Quizzeo</h1>
    <p><a href="create.php">Créer un quiz</a></p>

    <h2>Catalogue des quiz</h2>

    <?php foreach ($quizzes as $quiz): ?>
        <article class="quiz-card">
            <h3><?= htmlspecialchars($quiz['title']) ?></h3>
            <p><?= htmlspecialchars($quiz['description']) ?></p>
            <a href="quiz.php?id=<?= urlencode($quiz['id']) ?>">Commencer le quiz</a>
        </article>
    <?php endforeach; ?>
</body>
</html>