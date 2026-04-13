<?php
require_once 'auth.php';
Auth::requireAdmin();

// Aumentar limites para processos pesados
ini_set('memory_limit', '512M');
set_time_limit(900);

require_once 'classes/BackupManager.php';

$action = $_GET['action'] ?? '';
$token  = $_GET['csrf_token'] ?? '';

if (!csrf_verify($token)) {
    die("Erro: Token CSRF inválido.");
}

$backupManager = new BackupManager($pdo);

try {
    if ($action === 'db') {
        $zipFile = $backupManager->generateDatabaseBackup();
        $filename = 'backup_banco_' . date('Ymd_His') . '.zip';
        
        serveFile($zipFile, $filename);

    } elseif ($action === 'files') {
        $rootPath = realpath(__DIR__);
        $zipFile = $backupManager->generateSystemBackup($rootPath);
        $filename = 'backup_sistema_' . date('Ymd_His') . '.zip';
        
        serveFile($zipFile, $filename);

    } else {
        echo "Ação inválida.";
    }
} catch (Exception $e) {
    echo "Erro ao gerar backup: " . $e->getMessage();
}

/**
 * Envia o arquivo para o navegador e o exclui do servidor após o envio.
 */
function serveFile($filePath, $downloadName) {
    if (file_exists($filePath)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filePath));
        
        // Limpar buffers para evitar problemas de memória
        if (ob_get_level()) ob_end_clean();
        
        readfile($filePath);
        
        // Excluir o arquivo temporário imediatamente
        @unlink($filePath);
        exit;
    } else {
        echo "Erro: Arquivo não encontrado.";
    }
}
