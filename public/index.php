<?php
require __DIR__ . '/../includes/functions.php';
requireQuizzeoLogin();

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
    <header class="session-bar">
        <p><strong><?= htmlspecialchars($_SESSION['quizzeo_user']['username'], ENT_QUOTES, 'UTF-8') ?></strong> <span><?= $_SESSION['quizzeo_user']['role'] === 'admin' ? 'Administrateur' : 'Élève' ?></span></p>
        <form method="post" action="login.php">
            <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['login_token'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="logout-button">Déconnexion</button>
        </form>
    </header>
    <h1><?php if (is_file(__DIR__ . '/logo-quizzeo.png')): ?><img class="brand-logo" src="logo-quizzeo.png" width="524" height="81" alt="Quizzeo"><?php else: ?>Quizzeo<?php endif; ?></h1>
    <nav class="catalog-actions" aria-label="Navigation principale">
        <a href="leaderboard.php">Classement</a>
        <?php if ($_SESSION['quizzeo_user']['role'] === 'admin'): ?>
            <a href="manage.php?view=create">Créer un quiz</a><a href="manage.php">Gérer les quiz</a>
        <?php endif; ?>
    </nav>

    <h2>Catalogue des quiz</h2>

    <?php if (!$quizzes): ?><p>Aucun quiz disponible pour le moment.</p><?php endif; ?>
    <?php foreach ($quizzes as $quiz): ?>
        <article class="quiz-card">
            <h3><?= htmlspecialchars($quiz['title']) ?></h3>
            <p><?= htmlspecialchars($quiz['description']) ?></p>
            <a href="quiz.php?id=<?= urlencode($quiz['id']) ?>">Commencer le quiz</a>
        </article>
    <?php endforeach; ?>
</body>
</html>