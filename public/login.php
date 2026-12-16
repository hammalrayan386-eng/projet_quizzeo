<?php
require __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    if (!isset($_SESSION['login_token']) || !hash_equals($_SESSION['login_token'], (string) ($_POST['token'] ?? ''))) {
        http_response_code(403);
        exit('Requête invalide.');
    }
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

if (isset($_SESSION['quizzeo_user'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';
$_SESSION['login_token'] = $_SESSION['login_token'] ?? bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $token = (string) ($_POST['token'] ?? '');

    if (!hash_equals($_SESSION['login_token'], $token)) {
        $error = 'Le formulaire a expiré. Réessayez.';
    } elseif ($username === '' || mb_strlen($username) > 80) {
        $error = 'Indiquez un pseudo de 1 à 80 caractères.';
    } elseif ($password === '') {
        session_regenerate_id(true);
        $_SESSION['quizzeo_user'] = ['username' => $username, 'role' => 'eleve'];
        header('Location: index.php');
        exit;
    } else {
        try {
            $database = quizzeoDatabase();
            $statement = $database->prepare('SELECT users.password_hash FROM users JOIN roles ON roles.id = users.role_id WHERE users.username = ? AND roles.name = ?');
            $statement->execute([$username, 'admin']);
            $authenticated = false;
            while ($hash = $statement->fetchColumn()) {
                if (password_verify($password, $hash)) {
                    $authenticated = true;
                    break;
                }
            }
            if ($authenticated) {
                session_regenerate_id(true);
                $_SESSION['quizzeo_user'] = ['username' => $username, 'role' => 'admin'];
                header('Location: index.php');
                exit;
            }
            $error = 'Pseudo ou mot de passe administrateur incorrect.';
        } catch (PDOException $exception) {
            $error = 'La connexion administrateur est momentanément indisponible.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quizzeo - Connexion</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">
    <main class="login-main">
        <p class="login-brand"><?php if (is_file(__DIR__ . '/logo-quizzeo.png')): ?><img class="brand-logo" src="logo-quizzeo.png" width="524" height="81" alt="Quizzeo"><?php else: ?>Quizzeo<span>.</span><?php endif; ?></p>
        <h1>Prêt à jouer ?</h1>
        <p class="login-intro">Entre ton pseudo pour rejoindre les quiz.</p>

        <form class="login-form" method="post">
            <?php if ($error !== ''): ?>
                <p class="login-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['login_token'], ENT_QUOTES, 'UTF-8') ?>">
            <label for="username">Pseudo</label>
            <input id="username" name="username" type="text" maxlength="80" autocomplete="username" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" required autofocus>
            <label for="password">Mot de passe <span>administrateur uniquement</span></label>
            <input id="password" name="password" type="password" autocomplete="current-password">
            <button type="submit">C'est parti ! <span aria-hidden="true">&rarr;</span></button>
        </form>
    </main>
</body>
</html>