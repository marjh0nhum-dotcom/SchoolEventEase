<?php
require_once __DIR__ . '/config/app.php';

$name = 'System Administrator';
$email = 'admin@school.edu';
$password = 'SchoolAdmin123!';

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    "INSERT INTO users (name,email,password,role)
     VALUES (?,?,?,'admin')"
);

$stmt->execute([$name, $email, $hash]);

echo "Admin account created successfully!";