<?php
// Configurações de Segurança de Sessão (Antes do session_start)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax');
    // ini_set('session.cookie_secure', 1); // Descomentar se usar HTTPS
    session_start();
}

// Cabeçalhos de Segurança HTTP
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("X-XSS-Protection: 1; mode=block");

/**
 * Função Global para Escape de HTML (Prevenção de XSS)
 */
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Funções de Proteção CSRF
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify($token) {
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

require_once __DIR__ . '/config/database.php';

// Rotas públicas
$public_routes = ['login.php', 'register.php'];
$current_page = basename($_SERVER['PHP_SELF']);

if (!isset($_SESSION['usuario_id']) && !in_array($current_page, $public_routes)) {
    header("Location: login.php");
    exit;
}

class Auth {
    /**
     * Carrega os vínculos do usuário na sessão (chamado após login)
     */
    public static function loadVinculos($pdo, $id_usuario) {
        $stmt = $pdo->prepare("SELECT vinculo FROM tb_usuario_vinculos WHERE id_usuario = ? ORDER BY vinculo ASC");
        $stmt->execute([$id_usuario]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Retorna a string SQL de compartimentação (suporta múltiplos vínculos)
     */
    public static function getSecurityFilter($pdo, $table_name = null) {
        if (!isset($_SESSION['perfil'])) return " AND 1=0 "; // Segurança máxima se sessão sumir
        
        $perfil  = $_SESSION['perfil'];
        $vinculos = $_SESSION['vinculos'] ?? [];

        // Compatibilidade retroativa: se 'vinculos' não existir, usar 'vinculo' antigo
        if (empty($vinculos) && !empty($_SESSION['vinculo'])) {
            $vinculos = [$_SESSION['vinculo']];
        }

        if ($perfil === 'Administrador' || $perfil === 'Gestor RM') {
            return ""; // Acesso irrestrito
        }

        if (empty($vinculos)) {
            return " AND 1=0 "; // Perfil restrito sem vínculo: bloqueia
        }

        // Construir lista segura de valores para IN (...)
        $in_list = implode(',', array_map([$pdo, 'quote'], $vinculos));

        switch ($perfil) {
            case 'Gestor Escalão':
                return " AND `gestao` IN (" . $in_list . ")";
            case 'Gestor Seção':
                return " AND `classe_secao` IN (" . $in_list . ")";
            case 'Gestor GU':
                return " AND `gu` IN (" . $in_list . ")";
            case 'Gestor OM':
                if ($table_name === 'tb_ne_itens' || $table_name === 'tb_saldos_liquidar') {
                    return " AND `codug` IN (SELECT DISTINCT `ug` FROM `tb_creditos_ano` WHERE `om` IN (" . $in_list . "))";
                }
                return " AND `om` IN (" . $in_list . ")";
            default:
                return " AND 1=0 ";
        }
    }

    public static function requireAdmin() {
        if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] !== 'Administrador') {
            header("Location: index.php");
            exit;
        }
    }
}
?>
