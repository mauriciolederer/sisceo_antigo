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
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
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

// Rotas públicas (sem login)
$public_routes = ['login.php', 'register.php'];
// Rotas acessíveis com login mas sem perfil ativo selecionado
$perfil_selection_routes = ['selecionar_perfil.php', 'trocar_perfil.php', 'logout.php'];
$current_page = basename($_SERVER['PHP_SELF']);

if (!in_array($current_page, $public_routes)) {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: login.php");
        exit;
    }
    if (!isset($_SESSION['perfil_ativo_id']) && !in_array($current_page, $perfil_selection_routes)) {
        header("Location: selecionar_perfil.php");
        exit;
    }
}

class Auth {
    /**
     * Carrega os vínculos do usuário (todos, para compatibilidade).
     */
    public static function loadVinculos($pdo, $id_usuario) {
        $stmt = $pdo->prepare("SELECT vinculo FROM tb_usuario_vinculos WHERE id_usuario = ? ORDER BY vinculo ASC");
        $stmt->execute([$id_usuario]);
        $vinculos = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($vinculos)) {
            $stmt = $pdo->prepare("SELECT vinculo FROM tb_usuarios WHERE id = ?");
            $stmt->execute([$id_usuario]);
            $v = $stmt->fetchColumn();
            if ($v) $vinculos = [$v];
        }

        return $vinculos;
    }

    /**
     * Carrega perfis do usuário. Retorna array de ['id' => int, 'nome' => string].
     */
    public static function loadPerfis($pdo, $id_usuario) {
        $stmt = $pdo->prepare("SELECT p.id, p.nome FROM tb_usuario_perfis up JOIN tb_perfis p ON up.id_perfil = p.id WHERE up.id_usuario = ? ORDER BY p.nome ASC");
        $stmt->execute([$id_usuario]);
        $perfis = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($perfis)) {
            $stmt = $pdo->prepare("SELECT p.id, p.nome FROM tb_usuarios u JOIN tb_perfis p ON u.id_perfil = p.id WHERE u.id = ?");
            $stmt->execute([$id_usuario]);
            $perfis = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $perfis;
    }

    /**
     * Define o contexto ativo do usuário na sessão (perfil + vínculos filtrados).
     * Deve ser chamado após login (perfil único) ou após seleção de perfil.
     */
    public static function setActiveContext($pdo, $id_usuario, $id_perfil) {
        $stmt = $pdo->prepare("SELECT nome FROM tb_perfis WHERE id = ?");
        $stmt->execute([$id_perfil]);
        $perfil_nome = $stmt->fetchColumn();

        if (!$perfil_nome) return false;

        // Vínculos do perfil ativo (id_perfil específico ou NULL = global)
        $stmt = $pdo->prepare("SELECT vinculo FROM tb_usuario_vinculos WHERE id_usuario = ? AND (id_perfil = ? OR id_perfil IS NULL) ORDER BY vinculo ASC");
        $stmt->execute([$id_usuario, $id_perfil]);
        $vinculos_ativos = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $_SESSION['perfil_ativo_id'] = (int)$id_perfil;
        $_SESSION['perfil_ativo']    = $perfil_nome;
        $_SESSION['perfil']          = $perfil_nome; // retrocompat
        $_SESSION['vinculos_ativos'] = $vinculos_ativos;
        $_SESSION['vinculo']         = $vinculos_ativos[0] ?? ''; // retrocompat

        return true;
    }

    /**
     * Retorna a string SQL de compartimentação usando o contexto ativo.
     */
    public static function getSecurityFilter($pdo, $table_name = null) {
        $perfil_ativo = $_SESSION['perfil_ativo'] ?? $_SESSION['perfil'] ?? '';
        $vinculos     = $_SESSION['vinculos_ativos'] ?? $_SESSION['vinculos'] ?? [];

        // Compatibilidade retroativa
        if (empty($perfil_ativo) && !empty($_SESSION['perfis'])) {
            $perfil_ativo = $_SESSION['perfis'][0] ?? '';
        }
        if (empty($vinculos) && !empty($_SESSION['vinculo'])) {
            $vinculos = [$_SESSION['vinculo']];
        }

        if ($perfil_ativo === 'Administrador' || $perfil_ativo === 'Gestor RM') {
            return ""; // Acesso irrestrito
        }

        if (empty($vinculos)) {
            return " AND 1=0 "; // Sem vínculos: bloqueia
        }

        $in_list = implode(',', array_map([$pdo, 'quote'], $vinculos));

        $filter = " AND (`om` IN (" . $in_list . ") OR `gu` IN (" . $in_list . ") OR `classe_secao` IN (" . $in_list . ") OR `gestao` IN (" . $in_list . "))";

        if ($table_name === 'tb_ne_itens') {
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
