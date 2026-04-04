<?php
require_once 'auth.php';
Auth::requireAdmin();
header('Content-Type: application/json; charset=utf-8');

$type = $_REQUEST['type'] ?? '';
$action = $_REQUEST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Token de segurança (CSRF) inválido. Recarregue a página.']);
        exit;
    }
}

$id = (int)($_REQUEST['id'] ?? 0);
$table = preg_replace('/[^a-z]/', '', $_REQUEST['table'] ?? '');
$nome = trim($_POST['nome'] ?? '');

$allowedTables = ['gestao', 'escalao', 'om', 'gu', 'classe', 'grupo'];

try {
    // AÇÕES DE USUÁRIO
    if ($type === 'user') {
        if ($action === 'aprovar') {
            $stmt = $pdo->prepare("UPDATE tb_usuarios SET status = 'Aprovado' WHERE id = ?");
            $stmt->execute([$id]);
        } elseif ($action === 'editar') {
            $id_perfil = (int)($_POST['id_perfil'] ?? 0);
            $vinculo = trim($_POST['vinculo'] ?? '');
            if ($id_perfil) {
                $stmt = $pdo->prepare("UPDATE tb_usuarios SET id_perfil = ?, vinculo = ?, status = 'Aprovado' WHERE id = ?");
                $stmt->execute([$id_perfil, empty($vinculo) ? null : $vinculo, $id]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Perfil inválido.']);
                exit;
            }
        } elseif ($action === 'bloquear') {
            $stmt = $pdo->prepare("UPDATE tb_usuarios SET status = 'Bloqueado' WHERE id = ?");
            $stmt->execute([$id]);
        } elseif ($action === 'excluir') {
            $stmt = $pdo->prepare("DELETE FROM tb_usuarios WHERE id = ? AND login != 'admin'");
            $stmt->execute([$id]);
        } elseif ($action === 'reset') {
            $hash = password_hash('Exército@123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE tb_usuarios SET senha = ? WHERE id = ?");
            $stmt->execute([$hash, $id]);
        }
        echo json_encode(['success' => true]);
    }

    // LISTAR CATÁLOGO
    elseif ($type === 'catalog_list' && in_array($table, $allowedTables)) {
        $realTable = "tb_cad_" . $table;
        $data = $pdo->query("SELECT id, nome FROM `$realTable` ORDER BY nome ASC")->fetchAll();
        echo json_encode(['data' => $data]);
    }

    // ADICIONAR ITEM AO CATÁLOGO
    elseif ($type === 'catalog_add' && in_array($table, $allowedTables) && $nome) {
        $realTable = "tb_cad_" . $table;
        $stmt = $pdo->prepare("INSERT IGNORE INTO `$realTable` (nome) VALUES (?)");
        $stmt->execute([$nome]);
        echo json_encode(['success' => true]);
    }

    // EXCLUIR ITEM DO CATÁLOGO
    elseif ($type === 'catalog_del' && in_array($table, $allowedTables) && $id) {
        $realTable = "tb_cad_" . $table;
        $stmt = $pdo->prepare("DELETE FROM `$realTable` WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    }

    // LISTAR METAS CONFIG
    elseif ($type === 'meta_list') {
        $data = $pdo->query("SELECT * FROM tb_metas_config ORDER BY meta_grupo ASC, data_limite ASC")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $data]);
    }

    // SALVAR LINHA DE META (UPDATE)
    elseif ($type === 'meta_save') {
        $meta_id   = (int)($_POST['id'] ?? 0);
        $data_lim  = preg_replace('/[^0-9\-]/', '', $_POST['data_limite'] ?? '');
        $emp_cred  = (float)($_POST['emp_cred'] ?? 0);
        $liq_cred  = (float)($_POST['liq_cred'] ?? 0);
        $liq_rpnp  = (float)($_POST['liq_rpnp'] ?? 0);
        if ($meta_id && $data_lim) {
            $stmt = $pdo->prepare("UPDATE tb_metas_config SET data_limite=?, emp_cred=?, liq_cred=?, liq_rpnp=? WHERE id=?");
            $stmt->execute([$data_lim, $emp_cred, $liq_cred, $liq_rpnp, $meta_id]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Dados inválidos.']);
        }
    }

    // ADICIONAR NOVO MARCO DE META
    elseif ($type === 'meta_add') {
        $grupo     = trim($_POST['meta_grupo'] ?? '');
        $data_lim  = preg_replace('/[^0-9\-]/', '', $_POST['data_limite'] ?? '');
        $emp_cred  = (float)($_POST['emp_cred'] ?? 0);
        $liq_cred  = (float)($_POST['liq_cred'] ?? 0);
        $liq_rpnp  = (float)($_POST['liq_rpnp'] ?? 0);
        if ($grupo && $data_lim) {
            $stmt = $pdo->prepare("INSERT INTO tb_metas_config (meta_grupo, data_limite, emp_cred, liq_cred, liq_rpnp) VALUES (?,?,?,?,?)");
            $stmt->execute([$grupo, $data_lim, $emp_cred, $liq_cred, $liq_rpnp]);
            echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Preencha grupo e data.']);
        }
    }

    // EXCLUIR MARCO DE META
    elseif ($type === 'meta_del') {
        $meta_id = (int)($_POST['id'] ?? 0);
        if ($meta_id) {
            $stmt = $pdo->prepare("DELETE FROM tb_metas_config WHERE id = ?");
            $stmt->execute([$meta_id]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'ID inválido.']);
        }
    }

    else {
        echo json_encode(['success' => false, 'error' => 'Ação não permitida ou parâmetros incompletos.']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
