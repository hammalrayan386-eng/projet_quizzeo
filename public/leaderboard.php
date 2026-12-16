<?php
require __DIR__ . '/../includes/functions.php';
requireQuizzeoLogin();

$quizzes = getAllQuizzes();
$quizId = $_GET['quiz'] ?? array_key_first($quizzes);
if ($quizId !== null && (!is_string($quizId) || !isset($quizzes[$quizId]))) {
    http_response_code(404);
    exit('Quiz introuvable.');
}
$database = quizzeoDatabase();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student = $_POST['student'] ?? null;
    if ($quizId === null || $_SESSION['quizzeo_user']['role'] !== 'admin' || !hash_equals($_SESSION['login_token'], (string) ($_POST['token'] ?? '')) || !is_string($student) || $student === '' || mb_strlen($student) > 80) {
        http_response_code(403);
        exit('Requête invalide.');
    }
    $delete = $database->prepare('DELETE FROM student_results WHERE quiz_key = ? AND student_name = ?');
    $delete->execute([$quizId, $student]);
    header('Location: leaderboard.php?quiz=' . urlencode($quizId));
    exit;
}
$ranking = [];
if ($quizId !== null) {
    $statement = $database->prepare('SELECT student_name, COUNT(*) AS attempts, ROUND(AVG(correct_answers / NULLIF(total_questions, 0)) * 100, 1) AS accuracy, ROUND(AVG(correct_answers = total_questions) * 100, 1) AS winrate FROM student_results WHERE quiz_key = ? GROUP BY student_name ORDER BY accuracy DESC, winrate DESC, attempts DESC, student_name ASC');
    $statement->execute([$quizId]);
    $ranking = $statement->fetchAll(PDO::FETCH_ASSOC);
}
$isAdmin = $_SESSION['quizzeo_user']['role'] === 'admin';
function escapeRanking($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Classement - Quizzeo</title><link rel="stylesheet" href="css/style.css"></head>
<body>
    <p><a href="index.php">Retour au catalogue</a></p>
    <header class="ranking-header"><div><p class="eyebrow">TABLEAU DES SCORES</p><h1 class="page-title">Classement</h1></div>
        <?php if ($quizzes): ?><form method="get" class="quiz-filter"><label for="quiz-filter">Quiz</label><select id="quiz-filter" name="quiz" onchange="this.form.submit()">
            <?php foreach ($quizzes as $quiz): ?><option value="<?= escapeRanking($quiz['id']) ?>" <?= $quiz['id'] === $quizId ? 'selected' : '' ?>><?= escapeRanking($quiz['title']) ?></option><?php endforeach; ?>
        </select><noscript><button type="submit">Afficher</button></noscript></form><?php endif; ?>
    </header>
    <?php if (!$ranking): ?>
        <p class="empty-state"><?= $quizzes ? 'Aucun résultat pour ce quiz pour le moment.' : 'Aucun quiz disponible pour le moment.' ?></p>
    <?php else: ?>
        <div class="podium">
            <?php foreach (array_slice($ranking, 0, 3) as $index => $student): ?>
            <article class="podium-place place-<?= $index + 1 ?>">
                <span class="podium-rank"><?= $index + 1 ?></span>
                <h2><?= escapeRanking($student['student_name']) ?></h2>
                <strong><?= escapeRanking($student['accuracy']) ?> %</strong><span>de bonnes réponses</span>
                <p><?= escapeRanking($student['attempts']) ?> essai(s) · <?= escapeRanking($student['winrate']) ?> % de réussite</p>
            </article>
            <?php endforeach; ?>
        </div>
        <div class="table-wrap"><table class="ranking-table">
            <thead><tr><th>Place</th><th>Élève</th><th>Essais</th><th>Moyenne</th><th>Réussite</th><?php if ($isAdmin): ?><th>Gestion</th><?php endif; ?></tr></thead>
            <tbody><?php foreach ($ranking as $index => $student): ?>
                <tr><td><?= $index + 1 ?></td><td><strong><?= escapeRanking($student['student_name']) ?></strong></td><td><?= escapeRanking($student['attempts']) ?></td><td><?= escapeRanking($student['accuracy']) ?> %</td><td><?= escapeRanking($student['winrate']) ?> %</td>
                <?php if ($isAdmin): ?><td><form method="post" onsubmit="return confirm('Effacer tous les résultats de cet élève pour ce quiz ?')"><input type="hidden" name="token" value="<?= escapeRanking($_SESSION['login_token']) ?>"><input type="hidden" name="student" value="<?= escapeRanking($student['student_name']) ?>"><button class="delete-button" type="submit">Effacer</button></form></td><?php endif; ?></tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <p class="ranking-note">Moyenne : bonnes réponses sur l’ensemble des essais. Réussite : essais avec toutes les réponses correctes.</p>
    <?php endif; ?>
</body>
</html>