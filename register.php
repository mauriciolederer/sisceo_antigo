<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$erro = ''; $sucesso = '';

// Helper de escape XSS (definida em auth.php, mas register.php não carrega auth.php)
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Buscar Perfis 
$perfis = $pdo->query("SELECT * FROM tb_perfis ORDER BY id ASC")->fetchAll();

// Buscar Dicionário Dinâmico de Acessos
$lista_oms = $pdo->query("SELECT nome FROM tb_cad_om ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN);

$dic_acessos = [
    'OM'      => $pdo->query("SELECT nome FROM tb_cad_om ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'GU'      => $pdo->query("SELECT nome FROM tb_cad_gu ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Classe/Seção'   => $pdo->query("SELECT nome FROM tb_cad_classe ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Escalão' => $pdo->query("SELECT nome FROM tb_cad_gestao ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN)
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $login = trim($_POST['login']);
    $senha = $_POST['senha'];
    $om    = trim($_POST['om'] ?? '');
    $id_perfis_raw = $_POST['id_perfis'] ?? [];
    if (!is_array($id_perfis_raw)) {
        $id_perfis_raw = !empty($id_perfis_raw) ? [$id_perfis_raw] : [];
    }
    $id_perfis = array_filter(array_map('intval', $id_perfis_raw));
    $vinculos_por_perfil_raw = $_POST['acessos'] ?? [];
    if (!is_array($vinculos_por_perfil_raw)) $vinculos_por_perfil_raw = [];
    // acessos[id_perfil][] = vinculo
    $vinculos_por_perfil = [];
    foreach ($vinculos_por_perfil_raw as $id_p => $vs) {
        $id_p = intval($id_p);
        if ($id_p && is_array($vs)) {
            $vinculos_por_perfil[$id_p] = array_filter(array_map('trim', $vs));
        }
    }
    // Flatten para compatibilidade legada
    $vinculos = array_merge(...array_values($vinculos_por_perfil) ?: [[]]);

    // Se nenhum perfil selecionado, definir padrão
    if (empty($id_perfis)) {
        $stmt_default = $pdo->prepare("SELECT id FROM tb_perfis WHERE nome = 'Gestor OM' LIMIT 1");
        $stmt_default->execute();
        $default_id = $stmt_default->fetchColumn();
        if ($default_id) {
            $id_perfis = [$default_id];
        }
    }

    if ($nome && $login && $senha && $om) {
        $stmt = $pdo->prepare("SELECT id FROM tb_usuarios WHERE login = ?");
        $stmt->execute([$login]);
        if ($stmt->fetch()) {
            $erro = "Já existe uma conta com este Login.";
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
                // Escolher o primeiro perfil como principal para compatibilidade
                $id_perfil_principal = reset($id_perfis);
                $stmt = $pdo->prepare("INSERT INTO tb_usuarios (nome, login, senha, id_perfil, om, vinculo, status) VALUES (?, ?, ?, ?, ?, ?, 'Pendente')");
            try {
                $stmt->execute([$nome, $login, $hash, $id_perfil_principal, $om ?: null, !empty($vinculos) ? reset($vinculos) : null]);
                $new_id = $pdo->lastInsertId();
                // Inserir perfis múltiplos
                $stmt_p = $pdo->prepare("INSERT INTO tb_usuario_perfis (id_usuario, id_perfil) VALUES (?, ?)");
                foreach ($id_perfis as $id_p) {
                    $stmt_p->execute([$new_id, $id_p]);
                }
                // Inserir vínculos por perfil
                if (!empty($vinculos_por_perfil)) {
                    $stmt_v = $pdo->prepare("INSERT INTO tb_usuario_vinculos (id_usuario, id_perfil, vinculo) VALUES (?, ?, ?)");
                    foreach ($vinculos_por_perfil as $id_p => $pvinculos) {
                        foreach ($pvinculos as $v) {
                            if ($v) $stmt_v->execute([$new_id, $id_p, $v]);
                        }
                    }
                }
                $sucesso = "Solicitação enviada à 5ª Região Militar! Aguarde ativação pelo Administrador do SisCEO para acessar.";
            } catch(Exception $e) {
                $erro = "Erro interno: " . $e->getMessage();
            }
        }
    } else {
        $erro = "Preencha todos os campos obrigatórios, incluindo a OM.";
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
        .form-select option { background-color: #1a2a1a; color: #fff; }
        /* Select com fundo sólido para dropdown nativo ficar legível */
        select.form-select {
            background-color: rgba(20, 40, 25, 0.95) !important;
            color: #fff !important;
        }
        select.form-select option {
            background-color: #1a2a1a !important;
            color: #fff !important;
        }
        /* Seta do select em branco */
        select.form-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23ffffff' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right .75rem center;
            background-size: 16px 12px;
        }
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
                    <strong><?php echo $sucesso; ?></strong><br>
                    <small class="text-light">Não esqueça de enviar um DIEx conforme o modelo.
                    <a href="assets/pdf/modelo_solicitacao.pdf" target="_blank" class="text-warning fw-bold">Clique aqui</a>.</small><br><br>
                    <a href="login.php" class="btn btn-sm btn-outline-light">Ir para o Login</a>
                </div>
            <?php else: ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Posto/Grad e Nome de Guerra</label>
                    <input type="text" name="nome" class="form-control" placeholder="Ex: Cap Fulano" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Organização Militar (campo obrigatório) <span class="text-warning fw-bold">*</span></label>
                    <select name="om" class="form-select" required>
                        <option value="">Selecione sua OM...</option>
                        <?php foreach($lista_oms as $om_item): ?>
                        <option value="<?php echo e($om_item); ?>"><?php echo e($om_item); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <!-- <div class="form-text" style="color: rgba(255,255,255,0.5); font-size:0.75rem;">
                        <i class="bi bi-building"></i> Organização Militar onde está lotado.
                    </div> -->
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Login</label>
                        <input type="text" name="login" class="form-control" placeholder="Digite o usuário da sua escolha" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Senha</label>
                        <input type="password" name="senha" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Perfis e Acessos
                        <i class="bi bi-info-circle ms-1 text-info" data-bs-toggle="tooltip" data-bs-html="true" style="cursor:help;"
                        title="<div class='text-start small'><b>Gestor OM:</b> Visão restrita à sua OM<br><b>Gestor GU:</b> Visão restrita à sua GU<br><b>Gestor Seção:</b> Visão dos dados da seção da RM<br><b>Gestor Escalão:</b> Visão macro do respectivo Escalão<br><b>Gestor RM:</b> Acesso total de visualização<br><b>Administrador:</b> Gestão de usuários</div>"></i>
                    </label>
                    <div id="perfisContainer">
                        <!-- Grupos de perfil serão adicionados aqui -->
                    </div>
                    <button type="button" id="addPerfilBtn" class="btn btn-outline-primary btn-sm mt-2" style="background-color: rgba(255,255,255,0.9); color: #000;"><i class="bi bi-plus"></i> Adicionar Perfil</button>
                    <div class="form-text mt-2 text-white-50 small"><i class="bi bi-info-circle"></i> Selecione perfis e seus acessos permitidos.</div>
                </div>

                <button type="submit" class="btn btn-eb w-100 shadow-sm mt-3"><i class="bi bi-send-fill"></i> ENVIAR PEDIDO</button>

                <div class="alert alert-warning py-2 small mt-3 border-0 text-dark text-center" style="background-color: rgba(255,193,7,0.9);">
                    <i class="bi bi-exclamation-triangle-fill"></i> Contas sem acesso por mais de <b>60 dias</b> são bloqueadas.
                </div>

                <div class="alert alert-info py-2 small mt-2 border-0 text-center" style="background-color: rgba(13,110,253,0.8); border: 1px solid rgba(13,110,253,1); color: #fff;">
                    <i class="bi bi-info-circle-fill"></i> Além do cadastro pelo sistema, será necessário enviar um DIEx conforme o modelo.
                    <a href="assets/pdf/modelo_solicitacao.pdf" target="_blank" class="text-warning fw-bold">Clique aqui</a>.
                </div>
            </form>

            <div class="text-center mt-4 opacity-75 small">
                <a href="login.php" class="text-white text-decoration-none fw-bold"><i class="bi bi-arrow-left"></i> Voltar à Tela de Login</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="assets/js/jquery-3.6.0.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Inicializar tooltips do Bootstrap
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el) {
                new bootstrap.Tooltip(el);
            });

            const dicAcessos = <?php echo json_encode($dic_acessos); ?>;
            const profileToKey = {
                'Gestor OM': 'OM',
                'Gestor GU': 'GU',
                'Gestor Seção': 'Classe/Seção',
                'Gestor Escalão': 'Escalão'
            };

            function createPerfilGroup(containerId, perfilId = '', selectedAccesses = []) {
                const group = $('<div class="perfil-group border rounded p-3 mb-3" style="background-color: rgba(255,255,255,0.05);"></div>');
                const index = $('#' + containerId + ' .perfil-group').length + 1;
                const groupUid = Math.random().toString(36).substr(2, 9);
                
                group.html(`
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="text-white">Perfil ${index}</strong>
                        <button type="button" class="btn btn-outline-danger btn-sm remove-perfil" ${index === 1 ? 'style="display:none;"' : ''}><i class="bi bi-trash"></i></button>
                    </div>
                    <div class="mb-2">
                        <select class="form-select form-select-sm perfil-select" name="id_perfis[]" required>
                            <option value="">Selecione o perfil...</option>
                            <?php foreach($perfis as $p): ?>
                            <option value="<?php echo $p['id']; ?>" data-nome="<?php echo $p['nome']; ?>"><?php echo $p['nome']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="acessos-box" style="display:none;">
                        <label class="form-label small fw-bold mt-2 mb-1 text-white-50">Acessos Permitidos</label>
                        <div class="acessos-list border rounded p-2 bg-white text-dark" style="max-height:160px; overflow-y:auto;">
                            <!-- Preenchido dinamicamente -->
                        </div>
                    </div>
                    <div class="acesso-total-msg text-warning small mt-2" style="display:none;">
                        <i class="bi bi-check-all"></i> Este perfil possui acesso total ao sistema.
                    </div>
                `);
                
                $('#' + containerId).append(group);
                const select = group.find('.perfil-select');
                const box    = group.find('.acessos-box');
                const list   = group.find('.acessos-list');
                const msg    = group.find('.acesso-total-msg');

                select.on('change', function() {
                    const perfilId = this.value;
                    const opt = this.options[this.selectedIndex];
                    const nome = $(opt).data('nome') || '';
                    const key = profileToKey[nome];
                    list.empty();
                    box.hide();
                    msg.hide();

                    if (key && dicAcessos[key]) {
                        const items = dicAcessos[key];
                        if (items.length > 0) {
                            items.forEach((item, i) => {
                                list.append(`
                                    <div class="form-check mb-1">
                                        <input class="form-check-input group-vinc-cbx" type="checkbox" name="acessos[${perfilId}][]" value="${item}" id="cbx_${groupUid}_${i}">
                                        <label class="form-check-label small" for="cbx_${groupUid}_${i}">${item}</label>
                                    </div>
                                `);
                            });
                            box.show();
                        }
                    } else if (nome === 'Administrador' || nome === 'Gestor RM') {
                        msg.show();
                    }
                });

                if (perfilId) {
                    select.val(perfilId).trigger('change');
                }
                
                group.find('.remove-perfil').on('click', function() {
                    group.remove();
                    updateGroupNumbers(containerId);
                });
            }

            function updateGroupNumbers(containerId) {
                $('#' + containerId + ' .perfil-group').each(function(idx) {
                    $(this).find('strong').text(`Perfil ${idx + 1}`);
                    $(this).find('.remove-perfil').toggle(idx !== 0);
                });
            }

            $('#addPerfilBtn').on('click', function() {
                createPerfilGroup('perfisContainer');
            });

            // Inicializar com um grupo
            createPerfilGroup('perfisContainer');
        });
    </script>
</body>
</html>
