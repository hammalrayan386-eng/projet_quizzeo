<?php
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function requireQuizzeoLogin(): void
{
    if (!isset($_SESSION['quizzeo_user'])) {
        header('Location: login.php');
        exit;
    }
}

function quizzeoDatabase(): PDO
{
    return new PDO(
        'mysql:host=' . (getenv('QUIZZEO_DB_HOST') ?: '127.0.0.1') . ';dbname=' . (getenv('QUIZZEO_DB_NAME') ?: 'quizzeo') . ';charset=utf8mb4',
        getenv('QUIZZEO_DB_USER') ?: 'root',
        getenv('QUIZZEO_DB_PASSWORD') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
}

function getStartQuizzes(): array
{
    return [
        'php' => [
            'id' => 'php',
            'title' => 'Les bases du PHP',
            'description' => 'Variables, superglobales et JSON : testez vos bases en PHP.',
            'questions' => [
                [
                    'text' => 'Quel symbole commence le nom d\'une variable en PHP ?',
                    'choices' => ['#', '$', '@'],
                    'answer' => 1,
                ],
                [
                    'text' => 'Quelle instruction affiche du texte ?',
                    'choices' => ['echo', 'display', 'show'],
                    'answer' => 0,
                ],
                [
                    'text' => 'Quelle superglobale contient les données passées dans l\'URL ?',
                    'choices' => ['$_POST', '$_SESSION', '$_GET'],
                    'answer' => 2,
                ],
                [
                    'text' => 'Quelle fonction transforme un tableau PHP en JSON ?',
                    'choices' => ['json_encode()', 'json_parse()', 'array_to_json()'],
                    'answer' => 0,
                ],
                [
                    'text' => 'Quelle extension ont les fichiers PHP ?',
                    'choices' => ['.html', '.php', '.js'],
                    'answer' => 1,
                ],
            ],
        ],
        'html' => [
            'id' => 'html',
            'title' => 'HTML et CSS',
            'description' => 'Balises, formulaires et mise en forme : les bases du web.',
            'questions' => [
                [
                    'text' => 'Quelle balise crée un lien ?',
                    'choices' => ['<a>', '<link>', '<href>'],
                    'answer' => 0,
                ],
                [
                    'text' => 'Quelle balise définit le titre principal d\'une page ?',
                    'choices' => ['<head>', '<title>', '<h1>'],
                    'answer' => 2,
                ],
                [
                    'text' => 'Quelle valeur de l\'attribut type donne un bouton radio ?',
                    'choices' => ['radio', 'round', 'option'],
                    'answer' => 0,
                ],
                [
                    'text' => 'Quelle balise crée une liste à puces ?',
                    'choices' => ['<ol>', '<ul>', '<li>'],
                    'answer' => 1,
                ],
                [
                    'text' => 'Quel langage sert à gérer les couleurs et la mise en page ?',
                    'choices' => ['PHP', 'SQL', 'CSS'],
                    'answer' => 2,
                ],
            ],
        ],
    ];
}


const QUIZ_FILE = __DIR__ . '/../data/quizzes.json';


function getCreatedQuizzes(): array
{
    if (!file_exists(QUIZ_FILE)) {
        return [];
    }

    $data = json_decode(file_get_contents(QUIZ_FILE), true);

   
    return is_array($data) ? $data : [];
}


function getAllQuizzes(): array
{
    $quizzes = array_merge(getStartQuizzes(), getCreatedQuizzes());
    $database = quizzeoDatabase();
    $hidden = $database->query('SELECT quiz_key FROM deleted_quizzes')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($hidden as $quizKey) {
        unset($quizzes[$quizKey]);
    }
    $rows = $database->query('SELECT id, title, description FROM quizzes ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    $questionQuery = $database->prepare('SELECT id, question_text FROM questions WHERE quiz_id = ? ORDER BY position');
    $choiceQuery = $database->prepare('SELECT choice_text, is_correct FROM choices WHERE question_id = ? ORDER BY position');
    foreach ($rows as $row) {
        $id = 'db-' . $row['id'];
        $quiz = ['id' => $id, 'title' => $row['title'], 'description' => $row['description'], 'questions' => []];
        $questionQuery->execute([$row['id']]);
        foreach ($questionQuery->fetchAll(PDO::FETCH_ASSOC) as $questionRow) {
            $choiceQuery->execute([$questionRow['id']]);
            $question = ['text' => $questionRow['question_text'], 'choices' => [], 'answer' => 0];
            foreach ($choiceQuery->fetchAll(PDO::FETCH_ASSOC) as $choice) {
                if ($choice['is_correct']) {
                    $question['answer'] = count($question['choices']);
                }
                $question['choices'][] = $choice['choice_text'];
            }
            $quiz['questions'][] = $question;
        }
        $quizzes[$id] = $quiz;
    }
    $settings = $database->query('SELECT quiz_key, seconds_per_question FROM quiz_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach ($quizzes as $id => &$quiz) {
        $quiz['seconds'] = (int) ($settings[$id] ?? 30);
    }
    unset($quiz);
    return $quizzes;
}


function getQuiz(?string $id): ?array
{
    if ($id === null || $id === '') {
        return null;
    }

    return getAllQuizzes()[$id] ?? null;
}