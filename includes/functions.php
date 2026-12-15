<?php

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
    return array_merge(getStartQuizzes(), getCreatedQuizzes());
}


function getQuiz(?string $id): ?array
{
    if ($id === null || $id === '') {
        return null;
    }

    return getAllQuizzes()[$id] ?? null;
}