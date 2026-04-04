<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$erro = ''; $sucesso = '';

// Buscar Perfis 
$perfis = $pdo->query("SELECT * FROM tb_perfis ORDER BY id ASC")->fetchAll();

// Buscar Dicionário Dinâmico
$dic = [
    'Gestor OM' => $pdo->query("SELECT nome FROM tb_cad_om ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Gestor GU' => $pdo->query("SELECT nome FROM tb_cad_gu ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Gestor Seção' => $pdo->query("SELECT nome FROM tb_cad_classe ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Gestor Escalão' => $pdo->query("SELECT nome FROM tb_cad_gestao ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN)
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $login = trim($_POST['login']);
    $senha = $_POST['senha'];
    $id_perfil = (int)$_POST['id_perfil'];
    $vinculo = trim($_POST['vinculo'] ?? '');
    
    if ($nome && $login && $senha && $id_perfil) {
        $stmt = $pdo->prepare("SELECT id FROM tb_usuarios WHERE login = ?");
        $stmt->execute([$login]);
        if ($stmt->fetch()) {
            $erro = "Já existe uma conta com este Login (CPF/Nome).";
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO tb_usuarios (nome, login, senha, id_perfil, vinculo, status) VALUES (?, ?, ?, ?, ?, 'Pendente')");
            try {
                $stmt->execute([$nome, $login, $hash, $id_perfil, empty($vinculo) ? null : $vinculo]);
                $sucesso = "Solicitação enviada à 5ª Região Militar! Aguarde ativação pelo Administrador do SisCEO para acessar.";
            } catch(Exception $e) {
                $erro = "Erro interno: " . $e->getMessage();
            }
        }
    } else {
        $erro = "Preencha todos os campos obrigatórios.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar Acesso - SisCEO - 5ª Região Militar</title>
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
            background: rgba(10, 25, 15, 0.7);
            z-index: 1;
        }
        .container { z-index: 2; position: relative; }
        .register-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.4);
            padding: 40px;
            color: #fff;
            max-width: 500px;
            width: 100%;
            margin: auto;
        }
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff;
            border-radius: 10px;
            padding: 10px;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--eb-gold);
            color: #fff;
            box-shadow: none;
        }
        .form-label { color: rgba(255, 255, 255, 0.8); font-size: 0.8rem; font-weight: 600; }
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
        .form-select option { background: #1a1a1a; color: #fff; }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-card shadow-lg">
            <div class="text-center mb-4">
                <img src="assets/img/5ª RM.png" alt="Logo 5ª RM" style="width: 70px; margin-bottom: 10px; filter: drop-shadow(0 0 5px rgba(0,0,0,0.4));">
                <h2 class="fw-bold mb-1">SisCEO</h2>
                <p class="text-white-50 small">Solicitação de Acesso</p>
            </div>

            <?php if($erro): ?>
                <div class="alert alert-danger py-2 border-0 bg-danger text-white small" style="opacity: 0.9;"><?php echo $erro; ?></div>
            <?php endif; ?>
            <?php if($sucesso): ?>
                <div class="alert alert-success py-3 text-center border-0 bg-success text-white">
                    <i class="bi bi-check-circle-fill fs-3 d-block mb-2"></i>
                    <strong><?php echo $sucesso; ?></strong><br><br>
                    <a href="login.php" class="btn btn-sm btn-outline-light">Ir para o Login</a>
                </div>
            <?php else: ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Nome Completo</label>
                    <input type="text" name="nome" class="form-control" placeholder="Ex: Cap Fulano" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Login (CPF)</label>
                        <input type="text" name="login" class="form-control" placeholder="000.000.000-00" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Senha</label>
                        <input type="password" name="senha" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Perfil da Conta 
                        <i class="bi bi-info-circle ms-1 text-info" data-bs-toggle="tooltip" data-bs-html="true" style="cursor:help;"
                        title="<div class='text-start small'><b>Gestor OM:</b> Visão restrita à sua OM<br><b>Gestor GU:</b> Visão restrita à sua GU<br><b>Gestor Seção:</b> Visão dos dados da seção da RM<br><b>Gestor Escalão:</b> Visão macro do respectivo Escalão<br><b>Gestor RM:</b> Acesso total de visualização<br><b>Administrador:</b> Gestão de usuários</div>"></i>
                    </label>
                    <select name="id_perfil" id="selectPerfil" class="form-select" required>
                        <option value="">Selecione o perfil...</option>
                        <?php foreach($perfis as $p): ?>
                        <option value="<?php echo $p['id']; ?>" data-nome="<?php echo $p['nome']; ?>"><?php echo $p['nome']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-4" id="boxVinculo" style="display:none;">
                    <label class="form-label">Unidade/Organização Vinculada</label>
                    <select name="vinculo" id="selectVinculo" class="form-select">
                        <option value="">Selecione a unidade...</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-eb w-100 shadow-sm"><i class="bi bi-send-fill"></i> ENVIAR PEDIDO</button>

                <div class="alert alert-warning py-2 small mt-3 border-0 text-dark text-center" style="background-color: rgba(255,193,7,0.9);">
                    <i class="bi bi-exclamation-triangle-fill"></i> Contas sem acesso por mais de <b>60 dias</b> são bloqueadas.
                </div>
            </form>
            
            <div class="text-center mt-4 opacity-75 small">
                <a href="login.php" class="text-white text-decoration-none fw-bold"><i class="bi bi-arrow-left"></i> Voltar à Tela de Login</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        const dic = <?php echo json_encode($dic); ?>;
        const selP = document.getElementById('selectPerfil');
        const boxV = document.getElementById('boxVinculo');
        const selV = document.getElementById('selectVinculo');
        
        selP.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            const nomePerfil = opt.getAttribute('data-nome');
            
            selV.innerHTML = '<option value="">Selecione a unidade...</option>';
            
            if (dic[nomePerfil]) {
                dic[nomePerfil].forEach(item => {
                    let o = document.createElement('option');
                    o.value = o.text = item;
                    selV.appendChild(o);
                });
                boxV.style.display = 'block';
                selV.required = true;
            } else {
                boxV.style.display = 'none';
                selV.required = false;
            }
        });

        // Initialize tooltips
        document.addEventListener("DOMContentLoaded", function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
