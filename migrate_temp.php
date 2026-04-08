<?php
// Script de migração - acesso via HTTP apenas
$host = '127.0.0.1';
$db   = 'sisceo_um';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset('utf8mb4');

if ($conn->connect_error) {
    die("Erro de conexão: " . $conn->connect_error);
}

$sqls = [
    "CREATE TABLE IF NOT EXISTS tb_usuario_vinculos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_usuario INT NOT NULL,
        vinculo VARCHAR(255) NOT NULL,
        UNIQUE KEY uq_uv (id_usuario, vinculo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "INSERT IGNORE INTO tb_usuario_vinculos (id_usuario, vinculo)
     SELECT id, vinculo FROM tb_usuarios WHERE vinculo IS NOT NULL AND vinculo != ''",

    "CREATE TABLE IF NOT EXISTS tb_configuracoes (
        chave VARCHAR(60) PRIMARY KEY,
        valor TEXT,
        atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "INSERT IGNORE INTO tb_configuracoes (chave, valor) VALUES ('ultimo_upload', NULL)",

    "CREATE TABLE IF NOT EXISTS tb_logs_acesso (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_usuario INT,
        nome VARCHAR(255),
        login VARCHAR(100),
        perfil VARCHAR(100),
        ip VARCHAR(60),
        user_agent TEXT,
        acessado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_usuario (id_usuario),
        INDEX idx_data (acessado_em)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

echo "<pre>";
$ok = true;
foreach ($sqls as $i => $sql) {
    if ($conn->query($sql)) {
        echo "OK " . ($i+1) . ": affected=" . $conn->affected_rows . "\n";
    } else {
        echo "ERRO " . ($i+1) . ": " . $conn->error . "\n";
        $ok = false;
    }
}

if ($ok) {
    echo "\n✅ Todas as migrações executadas com sucesso!\n";
} else {
    echo "\n❌ Algumas migrações falharam.\n";
}
echo "</pre>";
$conn->close();
?>
