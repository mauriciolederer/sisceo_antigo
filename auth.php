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
     * Carrega os perfis do usuário na sessão (chamado após login)
     */
    public static function loadPerfis($pdo, $id_usuario) {
        $stmt = $pdo->prepare("SELECT p.nome FROM tb_usuario_perfis up JOIN tb_perfis p ON up.id_perfil = p.id WHERE up.id_usuario = ? ORDER BY p.nome ASC");
        $stmt->execute([$id_usuario]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Retorna a string SQL de compartimentação (suporta múltiplos vínculos mistos)
     */
    public static function getSecurityFilter($pdo, $table_name = null) {
        $perfis = $_SESSION['perfis'] ?? [];
        $vinculos = $_SESSION['vinculos'] ?? [];

        // Compatibilidade retroativa
        if (empty($perfis) && !empty($_SESSION['perfil'])) {
            $perfis = [$_SESSION['perfil']];
        }
        if (empty($vinculos) && !empty($_SESSION['vinculo'])) {
            $vinculos = [$_SESSION['vinculo']];
        }

        if (in_array('Administrador', $perfis) || in_array('Cmt RM', $perfis)) {
            return ""; // Acesso irrestrito
        }

        if (empty($vinculos)) {
            return " AND 1=0 "; // Sem vínculos: bloqueia
        }

        // Construir lista segura de valores para IN (...)
        $in_list = implode(',', array_map([$pdo, 'quote'], $vinculos));

        // Permitir acesso se qualquer vínculo corresponder
        $filter = " AND (`om` IN (" . $in_list . ") OR `gu` IN (" . $in_list . ") OR `classe_secao` IN (" . $in_list . ") OR `gestao` IN (" . $in_list . "))";

        // Caso especial para tb_ne_itens - usa campos existentes na tabela
        if ($table_name === 'tb_ne_itens') {
            // tb_ne_itens tem: codug, classe_secao, gestao
            $filter = " AND (`classe_secao` IN (" . $in_list . ") OR `gestao` IN (" . $in_list . "))";
        } elseif ($table_name === 'tb_saldos_liquidar') {
            $filter .= " OR `codug` IN (SELECT DISTINCT `ug` FROM `tb_creditos_ano` WHERE `om` IN (" . $in_list . ") OR `gu` IN (" . $in_list . ") OR `classe_secao` IN (" . $in_list . ") OR `gestao` IN (" . $in_list . "))";
        }

        return $filter;
    }

    public static function requireAdmin() {
        if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] !== 'Administrador') {
            header("Location: index.php");
            exit;
        }
    }
}
?>
