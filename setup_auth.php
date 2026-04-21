<?php
require_once __DIR__ . '/config/database.php';

$queries = [
    "CREATE TABLE IF NOT EXISTS `tb_perfis` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nome` VARCHAR(100) NOT NULL UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `tb_usuarios` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nome` VARCHAR(255) NOT NULL,
        `login` VARCHAR(100) NOT NULL UNIQUE,
        `senha` VARCHAR(255) NOT NULL,
        `id_perfil` INT NOT NULL,
        `vinculo` VARCHAR(255) DEFAULT NULL,
        `om` VARCHAR(255) DEFAULT NULL,
        `status` ENUM('Pendente', 'Aprovado', 'Bloqueado') DEFAULT 'Pendente',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `ultimo_login` TIMESTAMP NULL,
        FOREIGN KEY (`id_perfil`) REFERENCES `tb_perfis`(`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `tb_usuario_vinculos` (
        `id_usuario` INT NOT NULL,
        `vinculo` VARCHAR(255) NOT NULL,
        PRIMARY KEY (`id_usuario`, `vinculo`),
        FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuarios`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `tb_usuario_perfis` (
        `id_usuario` INT NOT NULL,
        `id_perfil` INT NOT NULL,
        PRIMARY KEY (`id_usuario`, `id_perfil`),
        FOREIGN KEY (`id_usuario`) REFERENCES `tb_usuarios`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`id_perfil`) REFERENCES `tb_perfis`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `tb_logs_acesso` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `id_usuario` INT,
        `nome` VARCHAR(255),
        `login` VARCHAR(100),
        `perfil` VARCHAR(100),
        `ip` VARCHAR(45),
        `user_agent` TEXT,
        `acessado_em` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`id_usuario`),
        INDEX (`acessado_em`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `tb_cad_gestao` (
        `id` INT AUTO_INCREMENT PRIMARY KEY, `nome` VARCHAR(255) UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `tb_cad_escalao` (
        `id` INT AUTO_INCREMENT PRIMARY KEY, `nome` VARCHAR(255) UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `tb_cad_om` (
        `id` INT AUTO_INCREMENT PRIMARY KEY, `nome` VARCHAR(255) UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `tb_cad_gu` (
        `id` INT AUTO_INCREMENT PRIMARY KEY, `nome` VARCHAR(255) UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `tb_cad_classe` (
        `id` INT AUTO_INCREMENT PRIMARY KEY, `nome` VARCHAR(255) UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `tb_cad_grupo` (
        `id` INT AUTO_INCREMENT PRIMARY KEY, `nome` VARCHAR(255) UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
];

foreach ($queries as $q) {
    try {
        $pdo->exec($q);
        echo "Tabela verificada/criada com sucesso.\n";
    } catch(PDOException $e) {
        echo "Erro ao criar tabela: " . $e->getMessage() . "\n";
    }
}

// Add OM column if it doesn't exist
try {
    $result = $pdo->query("SHOW COLUMNS FROM `tb_usuarios` LIKE 'om'");
    if ($result->rowCount() == 0) {
        $pdo->exec("ALTER TABLE `tb_usuarios` ADD `om` VARCHAR(255) DEFAULT NULL");
        echo "Coluna OM adicionada com sucesso.\n";
    } else {
        echo "Coluna OM já existe.\n";
    }
} catch(PDOException $e) {
    echo "Erro ao verificar/adicionar coluna OM: " . $e->getMessage() . "\n";
}

// Inserir Perfis
$perfis = ['Administrador', 'Gestor RM', 'Gestor Escalão', 'Gestor Seção', 'Gestor GU', 'Gestor OM'];
foreach ($perfis as $p) {
    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO `tb_perfis` (`nome`) VALUES (?)");
        $stmt->execute([$p]);
    } catch(Exception $e){}
}

// Criar Usuário Admin Padrão
try {
    $stmt = $pdo->query("SELECT id FROM tb_perfis WHERE nome = 'Administrador'");
    $idAdmin = $stmt->fetchColumn();
    
    if ($idAdmin) {
        $check = $pdo->query("SELECT id FROM tb_usuarios WHERE login = 'admin'")->fetchColumn();
        if (!$check) {
            $senha = password_hash('logistica@123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO tb_usuarios (nome, login, senha, id_perfil, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute(['Administrador Geral', 'admin', $senha, $idAdmin, 'Aprovado']);
            echo "Admin criado (admin / logistica@123).\n";
        }
    }
} catch(Exception $e){}

echo "Autenticação Finalizada.\n";
?>
