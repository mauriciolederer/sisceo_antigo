<?php
// Configurações de Conexão PDO - MySQL Laragon (Off-line)
$host = '127.0.0.1';
$db   = 'sisceo_um';
$user = 'root';
$pass = ''; // Senha padrão vazia
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Erro Crítico de Conexão com o Banco de Dados (SisCEO): " . $e->getMessage());
}
?>
