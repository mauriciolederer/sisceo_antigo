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
     * Retorna a string SQL de compartimentação
     */
    public static function getSecurityFilter($pdo, $table_name = null) {
        if (!isset($_SESSION['perfil'])) return " AND 1=0 "; // Segurança máxima se sessão sumir
        
        $perfil = $_SESSION['perfil'];
        $vinculo = $_SESSION['vinculo'];

        if ($perfil === 'Administrador' || $perfil === 'Gestor RM') {
            return ""; // Acesso irrestrito
        }

        if (empty($vinculo)) {
            return " AND 1=0 "; // Se tem perfil restrito mas não tem vínculo, bloqueia
        }

        $vinculo_safe = $pdo->quote($vinculo);

        switch ($perfil) {
            case 'Gestor Escalão':
                return " AND `gestao` = " . $vinculo_safe;
            case 'Gestor Seção':
                if ($table_name === 'tb_ne_itens') {
                    // tb_ne_itens possui classe_secao, então ok
                    return " AND `classe_secao` = " . $vinculo_safe;
                }
                return " AND `classe_secao` = " . $vinculo_safe;
            case 'Gestor GU':
                if ($table_name === 'tb_ne_itens') {
                    return " AND `gu` = " . $vinculo_safe;
                }
                return " AND `gu` = " . $vinculo_safe;
            case 'Gestor OM':
                if ($table_name === 'tb_ne_itens') {
                    // tb_ne_itens não possui a coluna om corretamente formatada. Usar codug mapeado da tb_creditos_ano
                    return " AND `codug` IN (SELECT DISTINCT `ug` FROM `tb_creditos_ano` WHERE `om` = " . $vinculo_safe . ")";
                } elseif ($table_name === 'tb_saldos_liquidar') {
                    // tb_saldos_liquidar usa nomenclatura por extenso na om. Usamos codug como ponte segura.
                    return " AND `codug` IN (SELECT DISTINCT `ug` FROM `tb_creditos_ano` WHERE `om` = " . $vinculo_safe . ")";
                }
                return " AND `om` = " . $vinculo_safe;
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
