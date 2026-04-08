<?php
require_once 'auth.php';
Auth::requireAdmin();
header('Content-Type: application/json; charset=utf-8');

$type   = $_REQUEST['type'] ?? '';
$action = $_REQUEST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Token de segurança (CSRF) inválido. Recarregue a página.']);
        exit;
    }
}

$id    = (int)($_REQUEST['id'] ?? 0);
$table = preg_replace('/[^a-z]/', '', $_REQUEST['table'] ?? '');
$nome  = trim($_POST['nome'] ?? '');

$allowedTables = ['gestao', 'escalao', 'om', 'gu', 'classe', 'grupo'];

try {
    // AÇÕES DE USUÁRIO
    if ($type === 'user') {
        if ($action === 'aprovar') {
            $stmt = $pdo->prepare("UPDATE tb_usuarios SET status = 'Aprovado' WHERE id = ?");
            $stmt->execute([$id]);

        } elseif ($action === 'editar') {
            $id_perfis_raw = $_POST['id_perfis'] ?? [];
            if (!is_array($id_perfis_raw)) {
                $id_perfis_raw = !empty($id_perfis_raw) ? [$id_perfis_raw] : [];
            }
            $id_perfis = array_filter(array_map('intval', $id_perfis_raw));

            // Suporte a múltiplos vínculos
            $vinculos_raw = $_POST['vinculos'] ?? [];
            if (!is_array($vinculos_raw)) {
                $vinculos_raw = !empty($vinculos_raw) ? [$vinculos_raw] : [];
            }
            $vinculos = array_filter(array_map('trim', $vinculos_raw));

            if (!empty($id_perfis)) {
                // Escolher o primeiro perfil como principal para compatibilidade
                $id_perfil_principal = reset($id_perfis);
                // Atualizar perfil principal e status
                $stmt = $pdo->prepare("UPDATE tb_usuarios SET id_perfil = ?, status = 'Aprovado' WHERE id = ?");
                $stmt->execute([$id_perfil_principal, $id]);

                // Substituir perfis na tabela many-to-many
                $pdo->prepare("DELETE FROM tb_usuario_perfis WHERE id_usuario = ?")->execute([$id]);
                $stmt_p = $pdo->prepare("INSERT INTO tb_usuario_perfis (id_usuario, id_perfil) VALUES (?, ?)");
                foreach ($id_perfis as $id_p) {
                    $stmt_p->execute([$id, $id_p]);
                }

                // Substituir vínculos na tabela many-to-many
                $pdo->prepare("DELETE FROM tb_usuario_vinculos WHERE id_usuario = ?")->execute([$id]);
                if (!empty($vinculos)) {
                    $stmt_v = $pdo->prepare("INSERT INTO tb_usuario_vinculos (id_usuario, vinculo) VALUES (?, ?)");
                    foreach ($vinculos as $v) {
                        $stmt_v->execute([$id, $v]);
                    }
                    // Atualizar coluna legada com o primeiro vínculo
                    $stmt_leg = $pdo->prepare("UPDATE tb_usuarios SET vinculo = ? WHERE id = ?");
                    $stmt_leg->execute([reset($vinculos), $id]);
                } else {
                    $pdo->prepare("UPDATE tb_usuarios SET vinculo = NULL WHERE id = ?")->execute([$id]);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Selecione pelo menos um perfil.']);
                exit;
            }

        } elseif ($action === 'add') {
            $nome = trim($_POST['nome'] ?? '');
            $login = trim($_POST['login'] ?? '');
            $senha = $_POST['senha'] ?? '';
            $id_perfis_raw = $_POST['id_perfis'] ?? [];
            if (!is_array($id_perfis_raw)) {
                $id_perfis_raw = !empty($id_perfis_raw) ? [$id_perfis_raw] : [];
            }
            $id_perfis = array_filter(array_map('intval', $id_perfis_raw));

            if ($nome && $login && $senha && !empty($id_perfis)) {
                // Verificar se login já existe
                $stmt_check = $pdo->prepare("SELECT id FROM tb_usuarios WHERE login = ?");
                $stmt_check->execute([$login]);
                if ($stmt_check->fetch()) {
                    echo json_encode(['success' => false, 'error' => 'Login já existe.']);
                    exit;
                }

                $hash = password_hash($senha, PASSWORD_DEFAULT);
                // Escolher o primeiro perfil como principal
                $id_perfil_principal = reset($id_perfis);
                $stmt = $pdo->prepare("INSERT INTO tb_usuarios (nome, login, senha, id_perfil, status, created_at) VALUES (?, ?, ?, ?, 'Aprovado', NOW())");
                $stmt->execute([$nome, $login, $hash, $id_perfil_principal]);

                $new_id = $pdo->lastInsertId();

                // Inserir perfis múltiplos
                $stmt_p = $pdo->prepare("INSERT INTO tb_usuario_perfis (id_usuario, id_perfil) VALUES (?, ?)");
                foreach ($id_perfis as $id_p) {
                    $stmt_p->execute([$new_id, $id_p]);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Preencha todos os campos obrigatórios.']);
                exit;
            }

        } elseif ($action === 'editar') {
            $id_perfis_raw = $_POST['id_perfis'] ?? [];
            if (!is_array($id_perfis_raw)) {
                $id_perfis_raw = !empty($id_perfis_raw) ? [$id_perfis_raw] : [];
            }
            $id_perfis = array_filter(array_map('intval', $id_perfis_raw));

            if (!empty($id_perfis)) {
                // Escolher o primeiro perfil como principal para compatibilidade
                $id_perfil_principal = reset($id_perfis);
                // Atualizar perfil principal e status
                $stmt = $pdo->prepare("UPDATE tb_usuarios SET id_perfil = ?, status = 'Aprovado' WHERE id = ?");
                $stmt->execute([$id_perfil_principal, $id]);

                // Substituir perfis na tabela many-to-many
                $pdo->prepare("DELETE FROM tb_usuario_perfis WHERE id_usuario = ?")->execute([$id]);
                $stmt_p = $pdo->prepare("INSERT INTO tb_usuario_perfis (id_usuario, id_perfil) VALUES (?, ?)");
                foreach ($id_perfis as $id_p) {
                    $stmt_p->execute([$id, $id_p]);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Selecione pelo menos um perfil.']);
                exit;
            }
            $id_perfis = array_filter(array_map('intval', $id_perfis_raw));

            // Suporte a múltiplos vínculos
            $vinculos_raw = $_POST['vinculos'] ?? [];
            if (!is_array($vinculos_raw)) {
                $vinculos_raw = !empty($vinculos_raw) ? [$vinculos_raw] : [];
            }
            $vinculos = array_filter(array_map('trim', $vinculos_raw));

            if ($nome && $login && $senha && !empty($id_perfis)) {
                // Verificar se login já existe
                $stmt_check = $pdo->prepare("SELECT id FROM tb_usuarios WHERE login = ?");
                $stmt_check->execute([$login]);
                if ($stmt_check->fetch()) {
                    echo json_encode(['success' => false, 'error' => 'Login já existe.']);
                    exit;
                }

                $hash = password_hash($senha, PASSWORD_DEFAULT);
                // Escolher o primeiro perfil como principal
                $id_perfil_principal = reset($id_perfis);
                $stmt = $pdo->prepare("INSERT INTO tb_usuarios (nome, login, senha, id_perfil, vinculo, status, created_at) VALUES (?, ?, ?, ?, ?, 'Aprovado', NOW())");
                $stmt->execute([$nome, $login, $hash, $id_perfil_principal, !empty($vinculos) ? reset($vinculos) : null]);

                $new_id = $pdo->lastInsertId();

                // Inserir perfis múltiplos
                $stmt_p = $pdo->prepare("INSERT INTO tb_usuario_perfis (id_usuario, id_perfil) VALUES (?, ?)");
                foreach ($id_perfis as $id_p) {
                    $stmt_p->execute([$new_id, $id_p]);
                }

                // Inserir vínculos múltiplos
                if (!empty($vinculos)) {
                    $stmt_v = $pdo->prepare("INSERT INTO tb_usuario_vinculos (id_usuario, vinculo) VALUES (?, ?)");
                    foreach ($vinculos as $v) {
                        $stmt_v->execute([$new_id, $v]);
                    }
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Preencha todos os campos obrigatórios.']);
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
        $meta_id  = (int)($_POST['id'] ?? 0);
        $data_lim = preg_replace('/[^0-9\-]/', '', $_POST['data_limite'] ?? '');
        $emp_cred = (float)($_POST['emp_cred'] ?? 0);
        $liq_cred = (float)($_POST['liq_cred'] ?? 0);
        $liq_rpnp = (float)($_POST['liq_rpnp'] ?? 0);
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
        $grupo    = trim($_POST['meta_grupo'] ?? '');
        $data_lim = preg_replace('/[^0-9\-]/', '', $_POST['data_limite'] ?? '');
        $emp_cred = (float)($_POST['emp_cred'] ?? 0);
        $liq_cred = (float)($_POST['liq_cred'] ?? 0);
        $liq_rpnp = (float)($_POST['liq_rpnp'] ?? 0);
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

    // LISTAR LOGS DE ACESSO
    elseif ($type === 'log_list') {
        $limite = min((int)($_GET['limite'] ?? 50), 500);
        $filtro = trim($_GET['filtro'] ?? '');
        
        $where  = '';
        $params = [];
        if ($filtro) {
            $where  = " WHERE nome LIKE ? OR login LIKE ? OR perfil LIKE ?";
            $params = ["%$filtro%", "%$filtro%", "%$filtro%"];
        }
        
        $sql  = "SELECT id, id_usuario, nome, login, perfil, ip, user_agent,
                        DATE_FORMAT(acessado_em, '%d/%m/%Y %H:%i') AS acessado_em_fmt
                 FROM tb_logs_acesso
                 $where
                 ORDER BY acessado_em DESC
                 LIMIT $limite";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $data]);
    }

    // LIMPAR LOGS DE ACESSO
    elseif ($type === 'log_clear') {
        $pdo->exec("TRUNCATE TABLE tb_logs_acesso");
        echo json_encode(['success' => true]);
    }

    else {
        echo json_encode(['success' => false, 'error' => 'Ação não permitida ou parâmetros incompletos.']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
