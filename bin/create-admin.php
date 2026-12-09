<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/app.php';
require dirname(__DIR__) . '/config/database.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This command must be run from the command line.\n");
    exit(1);
}
$email = trim((string) ($argv[1] ?? readline('Admin email: ')));
$name = trim((string) ($argv[2] ?? readline('Admin name: ')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
    fwrite(STDERR, "A valid email and non-empty name are required.\n");
    exit(1);
}
$password = readline('Admin password (10+ characters): ');
if (strlen($password) < 10) {
    fwrite(STDERR, "Password must contain at least 10 characters.\n");
    exit(1);
}
$pdo = db();
$stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role,status,language) VALUES (?,?,?,'admin','active','vi')");
try {
    $stmt->execute([$name,mb_strtolower($email),password_hash($password,PASSWORD_DEFAULT)]);
    fwrite(STDOUT, "Administrator account created.\n");
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        fwrite(STDERR, "That email address already exists.\n");
        exit(1);
    }
    throw $exception;
}
