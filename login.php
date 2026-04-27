<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $senha = $_POST['senha'] ?? '';
    
    if ($login && $senha) {
        $stmt = $pdo->prepare("SELECT u.*, p.nome as perfil_nome FROM tb_usuarios u JOIN tb_perfis p ON u.id_perfil = p.id WHERE u.login = ? LIMIT 1");
        $stmt->execute([$login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($senha, $user['senha'])) {
            
            $diff_days = 0;
            if (!empty($user['ultimo_login'])) {
                $diff_days = floor((time() - strtotime($user['ultimo_login'])) / 86400);
            }

            if ($user['perfil_nome'] !== 'Administrador' && !empty($user['ultimo_login']) && $diff_days > 60) {
                // Bloqueia no sistema automaticamente mudando o status opcionalmente, 
                // mas apenas negar login já é suficiente:
                $erro = "Seu acesso está bloqueado por inatividade (> 60 dias).";
            } elseif ($user['status'] === 'Pendente') {
                $erro = "Seu cadastro ainda está pendente de aprovação pelo Administrador.";
            } elseif ($user['status'] === 'Bloqueado') {
                $erro = "Seu acesso está bloqueado.";
            } else {
                // Atualiza último login
                $stmt_up = $pdo->prepare("UPDATE tb_usuarios SET ultimo_login = NOW() WHERE id = ?");
                $stmt_up->execute([$user['id']]);

                // Registrar log de acesso
                try {
                    $stmt_log = $pdo->prepare("INSERT INTO tb_logs_acesso (id_usuario, nome, login, perfil, ip, user_agent) VALUES (?,?,?,?,?,?)");
                    $stmt_log->execute([
                        $user['id'],
                        $user['nome'],
                        $user['login'],
                        $user['perfil_nome'],
                        $_SERVER['REMOTE_ADDR'] ?? 'desconhecido',
                        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500)
                    ]);
                } catch(Exception $e) { /* Não impede o login */ }

                // Carregar vínculos e perfis (suporte múltiplos)
                require_once __DIR__ . '/auth.php';
                $vinculos     = Auth::loadVinculos($pdo, $user['id']);
                $perfis_data  = Auth::loadPerfis($pdo, $user['id']); // [{id, nome}]
                $perfis_names = array_column($perfis_data, 'nome');

                session_regenerate_id(true);
                $_SESSION['usuario_id']  = $user['id'];
                $_SESSION['nome']        = $user['nome'];
                $_SESSION['perfis']      = $perfis_names; // retrocompat: nomes
                $_SESSION['perfis_data'] = $perfis_data;  // completo: [{id,nome}]
                $_SESSION['vinculos']    = $vinculos;      // todos os vínculos

                if (count($perfis_data) === 1) {
                    Auth::setActiveContext($pdo, $user['id'], $perfis_data[0]['id']);
                    header("Location: index.php");
                } else {
                    header("Location: selecionar_perfil.php");
                }
                exit;
            }
        } else {
            $erro = "Credenciais inválidas.";
        }
    } else {
        $erro = "Preencha todos os campos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso Restrito - SisCEO - 5ª Região Militar</title>
    <!-- Corrected Bootstrap Path -->
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/plugins/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --eb-green: #2b5c3e;
            --eb-gold: #d4af37;
        }
        <?php
        $bg_images = [
            'assets/img/login_bg.png', 
            'assets/img/login_bg2.png', 
            'await assets/img/login_bg3.png', 
            'assets/img/login_bg4.png', 
            'assets/img/login_bg_v4.png',
            'assets/img/login_bg_original.png',
            'assets/img/login_bg6.png'
        ];
        // Now default to #7 (login_bg6.png) which has the custom background
        $selected_bg = $bg_images[6];
        
        if (isset($_GET['bg']) && is_numeric($_GET['bg'])) {
            $index = (int)$_GET['bg'] - 1;
            if (isset($bg_images[$index])) {
                $selected_bg = $bg_images[$index];
            }
        }
        ?>
        body { 
            font-family: 'Outfit', sans-serif;
            background: url('<?php echo $selected_bg; ?>') no-repeat center center fixed; 
            background-size: cover;
            filter: <?php echo ($selected_bg == 'assets/img/login_bg_v4.png') ? 'brightness(1.05) contrast(1.15)' : 'none'; ?>;
            height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        body::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(10, 25, 15, <?php echo ($selected_bg == 'assets/img/login_bg_v4.png') ? '0.3' : '0.6'; ?>);
            z-index: 1;
        }
        .container { z-index: 2; position: relative; }
        .login-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.4);
            padding: 40px;
            color: #fff;
            max-width: 400px;
            width: 100%;
            margin: auto;
        }
        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff;
            border-radius: 10px;
            padding: 12px;
        }
        .form-control:focus {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--eb-gold);
            color: #fff;
            box-shadow: none;
        }
        .btn-eb {
            background: var(--eb-green);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            letter-spacing: 1px;
            transition: all 0.3s;
        }
        .btn-eb:hover {
            background: var(--eb-gold);
            color: #2e4a2c;
            transform: translateY(-2px);
        }
        .brand-icon {
            font-size: 3rem;
            color: var(--eb-gold);
            margin-bottom: 15px;
        }
        .register-link {
            color: var(--eb-gold);
            text-decoration: none;
            font-weight: 600;
        }
        .register-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container text-center">
        <div class="login-card">
            <div class="brand-icon mb-2">
                <img src="assets/img/5ª RM.png" alt="Logo 5ª RM" style="width: 80px; filter: drop-shadow(0 0 8px rgba(0,0,0,0.4));">
            </div>
            <h2 class="fw-bold mb-1">SisCEO</h2>
            <p class="text-white-50 small mb-4">Sistema de Controle da Execução Orçamentária</p>            
            <?php if($erro): ?>
                <div class="alert alert-danger py-2 border-0 bg-danger text-white small" style="opacity: 0.9;"><?php echo $erro; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3 text-start">
                    <label class="form-label small fw-bold opacity-75">Login</label>
                    <input type="text" name="login" class="form-control" placeholder="Digite o usuário da sua escolha" required autofocus>
                </div>
                <div class="mb-4 text-start">
                    <label class="form-label small fw-bold opacity-75">Senha</label>
                    <input type="password" name="senha" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-eb w-100 shadow-sm"><i class="bi bi-box-arrow-in-right"></i> ENTRAR</button>
            </form>
            
            <div class="mt-4 small opacity-75">
                Não tem acesso? <a href="register.php" class="register-link">Solicite agora</a>
            </div>
        </div>
        <div class="mt-4 text-white-50 small">
            &copy; <?php echo date('Y'); ?> • 5ª Região Militar
        </div>
    </div>
</body>
</html>
