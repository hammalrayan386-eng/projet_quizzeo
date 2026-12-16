<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../includes/functions.php';

if (($argv[1] ?? '') === '--local') {
    try {
        $database = quizzeoDatabase();
        $find = $database->prepare('SELECT users.id FROM users JOIN roles ON roles.id = users.role_id WHERE users.username = ? AND roles.name = ?');
        $find->execute(['admin', 'admin']);
        $ids = $find->fetchAll(PDO::FETCH_COLUMN);
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        if ($ids) {
            $update = $database->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            foreach ($ids as $id) {
                $update->execute([$hash, $id]);
            }
        } else {
            $insert = $database->prepare('INSERT INTO users (role_id, username, email, password_hash) SELECT id, ?, ?, ? FROM roles WHERE name = ?');
            $insert->execute(['admin', 'admin@quizzeo.local', $hash, 'admin']);
            if ($insert->rowCount() !== 1) {
                throw new RuntimeException('Role administrateur introuvable.');
            }
        }
        echo "Compte administrateur local configure.\n";
    } catch (PDOException | RuntimeException $exception) {
        fwrite(STDERR, "Configuration impossible : verifiez MySQL, le schema et les comptes existants.\n");
        exit(1);
    }
    exit;
}

if (!stream_isatty(STDIN)) {
    exit("Lancez ce script dans un terminal interactif.\n");
}

$username = trim(readline('Pseudo administrateur : '));
$email = trim(readline('Adresse e-mail : '));
echo 'Mot de passe (8 caracteres minimum) : ';
system('stty -echo');
try {
    $password = rtrim(fgets(STDIN), "\r\n");
} finally {
    system('stty echo');
    echo PHP_EOL;
}

if ($username === '' || mb_strlen($username) > 80 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || strlen($password) < 8) {
    exit("Pseudo, adresse e-mail ou mot de passe invalide.\n");
}

try {
    $database = quizzeoDatabase();
    $statement = $database->prepare('INSERT INTO users (role_id, username, email, password_hash) SELECT id, ?, ?, ? FROM roles WHERE name = ?');
    $statement->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);
    if ($statement->rowCount() !== 1) {
        exit("Role administrateur introuvable. Importez d'abord le schema SQL.\n");
    }
    echo "Compte administrateur cree.\n";
} catch (PDOException $exception) {
    exit("Creation impossible. Verifiez la base de donnees et l'unicite de l'adresse e-mail.\n");
}