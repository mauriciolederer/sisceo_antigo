<?php
session_start();
require_once 'config/database.php';

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$perfis_data = $_SESSION['perfis_data'] ?? [];

// Se só tem 1 perfil, seleciona automaticamente
if (count($perfis_data) === 1) {
    require_once 'auth.php';
    Auth::setActiveContext($pdo, $_SESSION['usuario_id'], $perfis_data[0]['id']);
    header("Location: index.php");
    exit;
}

// Se já tem contexto ativo e não está trocando, vai para index
$switching = isset($_GET['switch']);
if (!$switching && isset($_SESSION['perfil_ativo_id'])) {
    header("Location: index.php");
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_perfil = (int)($_POST['id_perfil'] ?? 0);

    // Valida que o perfil pertence ao usuário
    $ids_validos = array_column($perfis_data, 'id');
    if ($id_perfil && in_array($id_perfil, $ids_validos)) {
        require_once 'auth.php';
        Auth::setActiveContext($pdo, $_SESSION['usuario_id'], $id_perfil);
        $redirect = $_POST['redirect'] ?? 'index.php';
        // Sanitize redirect (only allow local pages)
        $redirect = basename($redirect) ?: 'index.php';
        header("Location: " . $redirect);
        exit;
    }
    $erro = "Perfil inválido.";
}

// Mapeamento perfil → ícone Bootstrap
$perfil_icons = [
    'Administrador'  => 'bi-shield-lock-fill',
    'Gestor RM'      => 'bi-globe2',
    'Gestor Escalão' => 'bi-diagram-3-fill',
    'Gestor GU'      => 'bi-buildings-fill',
    'Gestor Seção'   => 'bi-people-fill',
    'Gestor OM'      => 'bi-building-fill',
];

$redirect_after = $_GET['redirect'] ?? 'index.php';
$redirect_after = basename($redirect_after) ?: 'index.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selecionar Perfil - SisCEO - 5ª Região Militar</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/plugins/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --eb-green: #2b5c3e;
            --eb-gold: #d4af37;
        }
        body {
            font-family: 'Outfit', sans-serif;
            background: url('assets/img/login_bg6.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 0;
        }
        body::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(10, 25, 15, 0.72);
            z-index: 1;
        }
        .container { z-index: 2; position: relative; }
        .sel-card {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,0.18);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.45);
            padding: 40px;
            color: #fff;
            max-width: 560px;
            width: 100%;
            margin: auto;
        }
        .perfil-btn {
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 14px;
            color: #fff;
            cursor: pointer;
            padding: 18px 20px;
            transition: all 0.22s;
            text-align: left;
            width: 100%;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .perfil-btn:hover, .perfil-btn:focus {
            background: rgba(212,175,55,0.2);
            border-color: var(--eb-gold);
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.25);
        }
        .perfil-btn.active-perfil {
            border-color: var(--eb-gold);
            background: rgba(212,175,55,0.15);
        }
        .perfil-icon {
            font-size: 2rem;
            color: var(--eb-gold);
            flex-shrink: 0;
        }
        .perfil-name { font-weight: 700; font-size: 1rem; }
        .perfil-vinculos { font-size: 0.78rem; color: rgba(255,255,255,0.6); margin-top: 2px; }
        .badge-ativo {
            font-size: 0.65rem;
            background: var(--eb-gold);
            color: #1a2a1a;
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 700;
            margin-left: 8px;
            vertical-align: middle;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="sel-card">
        <div class="text-center mb-4">
            <img src="assets/img/5ª RM.png" alt="Logo 5ª RM" style="width: 60px; margin-bottom: 10px; filter: drop-shadow(0 0 5px rgba(0,0,0,0.4));">
            <h2 class="fw-bold mb-1">SisCEO</h2>
            <p class="text-white-50 small mb-0">
                <?php echo $switching ? 'Trocar Perfil' : 'Selecione o Perfil de Acesso'; ?>
            </p>
            <p class="text-white-50 small">Bem-vindo, <strong class="text-white"><?php echo e($_SESSION['nome'] ?? ''); ?></strong></p>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-danger py-2 small border-0 bg-danger text-white"><?php echo e($erro); ?></div>
        <?php endif; ?>

        <div class="d-flex flex-column gap-3">
            <?php foreach ($perfis_data as $p):
                $icon = $perfil_icons[$p['nome']] ?? 'bi-person-badge-fill';
                $is_active = isset($_SESSION['perfil_ativo_id']) && $_SESSION['perfil_ativo_id'] == $p['id'];

                // Buscar vínculos deste perfil para exibição
                $stmt_v = $pdo->prepare("SELECT vinculo FROM tb_usuario_vinculos WHERE id_usuario = ? AND (id_perfil = ? OR id_perfil IS NULL) ORDER BY vinculo ASC LIMIT 3");
                $stmt_v->execute([$_SESSION['usuario_id'], $p['id']]);
                $pvinculos = $stmt_v->fetchAll(PDO::FETCH_COLUMN);
                $vinculo_text = !empty($pvinculos) ? implode(', ', $pvinculos) . (count($pvinculos) === 3 ? '...' : '') : 'Acesso total';
            ?>
            <form method="POST" action="">
                <input type="hidden" name="id_perfil" value="<?php echo (int)$p['id']; ?>">
                <input type="hidden" name="redirect" value="<?php echo e($redirect_after); ?>">
                <button type="submit" class="perfil-btn <?php echo $is_active ? 'active-perfil' : ''; ?>">
                    <i class="bi <?php echo e($icon); ?> perfil-icon"></i>
                    <div>
                        <div class="perfil-name">
                            <?php echo e($p['nome']); ?>
                            <?php if ($is_active): ?>
                                <span class="badge-ativo">ATIVO</span>
                            <?php endif; ?>
                        </div>
                        <div class="perfil-vinculos"><?php echo e($vinculo_text); ?></div>
                    </div>
                    <i class="bi bi-arrow-right-circle ms-auto fs-5 opacity-50"></i>
                </button>
            </form>
            <?php endforeach; ?>
        </div>

        <?php if ($switching): ?>
        <div class="text-center mt-4 opacity-75 small">
            <a href="index.php" class="text-white text-decoration-none"><i class="bi bi-arrow-left"></i> Voltar sem trocar</a>
        </div>
        <?php endif; ?>
    </div>
    <div class="mt-4 text-center text-white-50 small z-2 position-relative">
        &copy; <?php echo date('Y'); ?> • 5ª Região Militar
    </div>
</div>
<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
