<?php
require_once 'auth.php';
Auth::requireAdmin();
include 'includes/header.php';
include 'includes/sidebar.php';

// Carregar Dados Iniciais
$usuarios = $pdo->query("SELECT u.*, p.nome as perfil_nome FROM tb_usuarios u JOIN tb_perfis p ON u.id_perfil = p.id ORDER BY u.status DESC, u.nome ASC")->fetchAll();
$perfis = $pdo->query("SELECT * FROM tb_perfis ORDER BY id ASC")->fetchAll();

$tabelasCad = [
    'gestao' => 'Gestão',
    'om'     => 'OM',
    'gu'     => 'GU',
    'classe' => 'Classe/Seção',
    'grupo'  => 'Grupo'
];

$dic = [
    'Gestor OM'      => $pdo->query("SELECT nome FROM tb_cad_om ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Gestor GU'      => $pdo->query("SELECT nome FROM tb_cad_gu ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Gestor Seção'   => $pdo->query("SELECT nome FROM tb_cad_classe ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Gestor Escalão' => $pdo->query("SELECT nome FROM tb_cad_gestao ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN)
];

// Info do Servidor
$php_version      = phpversion();
$target_exts = ['pdo_mysql','mysqli','curl','mbstring','gd','openssl','xml','zip','intl','json'];
$php_extensions   = implode(', ', array_filter(get_loaded_extensions(), function($e) use ($target_exts) {
    return in_array($e, $target_exts);
}));
$server_software  = $_SERVER['SERVER_SOFTWARE'] ?? 'Não disponível';
$apache_version   = function_exists('apache_get_version') ? apache_get_version() : $server_software;
try {
    $mysql_version = $pdo->query("SELECT VERSION()")->fetchColumn();
} catch(Exception $e) {
    $mysql_version = 'Não disponível';
}
$upload_max       = ini_get('upload_max_filesize');
$post_max         = ini_get('post_max_size');
$memory_limit     = ini_get('memory_limit');
$max_exec_time    = ini_get('max_execution_time') . 's';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-gear-fill me-2"></i> Administração
    </h4>
</div>

<ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active" id="users-tab" data-bs-toggle="tab" data-bs-target="#users-pane" type="button" role="tab"><i class="bi bi-people-fill me-1"></i>Gerenciar Usuários</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="catalog-tab" data-bs-toggle="tab" data-bs-target="#catalog-pane" type="button" role="tab"><i class="bi bi-database-add me-1"></i>Cadastros Base</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="metas-tab" data-bs-toggle="tab" data-bs-target="#metas-pane" type="button" role="tab"><i class="bi bi-bullseye me-1"></i>Gestão de Metas</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="logs-tab" data-bs-toggle="tab" data-bs-target="#logs-pane" type="button" role="tab"><i class="bi bi-clock-history me-1"></i>Logs de Acesso</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="servidor-tab" data-bs-toggle="tab" data-bs-target="#servidor-pane" type="button" role="tab"><i class="bi bi-server me-1"></i>Servidor</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="backup-tab" data-bs-toggle="tab" data-bs-target="#backup-pane" type="button" role="tab"><i class="bi bi-cloud-download-fill me-1"></i>Backup</button>
  </li>
</ul>

<div class="tab-content" id="adminTabsContent">

  <!-- ABA USUÁRIOS -->
  <div class="tab-pane fade show active" id="users-pane" role="tabpanel">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="m-0">Usuários Cadastrados</h5>
            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddUser"><i class="bi bi-plus-lg me-1"></i>Adicionar Usuário</button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Militares</th>
                            <th>Login</th>
                            <th>Perfil / Vínculos</th>
                            <th>OM</th>
                            <th>Situação</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                         <?php foreach($usuarios as $u):
                             // Buscar vínculos e perfis do usuário
                             $stmt_v = $pdo->prepare("SELECT vinculo FROM tb_usuario_vinculos WHERE id_usuario = ? ORDER BY vinculo ASC");
                             $stmt_v->execute([$u['id']]);
                             $user_vinculos = $stmt_v->fetchAll(PDO::FETCH_COLUMN);
                             $stmt_p = $pdo->prepare("SELECT up.id_perfil, p.nome FROM tb_usuario_perfis up JOIN tb_perfis p ON p.id = up.id_perfil WHERE up.id_usuario = ? ORDER BY up.id_perfil ASC");
                             $stmt_p->execute([$u['id']]);
                             $user_perfis_rows = $stmt_p->fetchAll();
                             $user_perfis = array_column($user_perfis_rows, 'id_perfil');
                         ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?php echo e($u['nome']); ?></div>
                                <small class="text-muted">Cadastrado em: <?php echo date('d/m/Y', strtotime($u['created_at'])); ?></small>
                            </td>
                            <td><?php echo e($u['login']); ?></td>
                            <td style="max-width:260px;">
                                <?php if(empty($user_perfis_rows)): ?>
                                    <span class="text-muted small">-</span>
                                <?php else: ?>
                                    <?php foreach($user_perfis_rows as $pr):
                                        $pv = array_values(array_intersect($user_vinculos, $dic[$pr['nome']] ?? []));
                                    ?>
                                    <div class="mb-1">
                                        <span class="badge bg-secondary"><?php echo e($pr['nome']); ?></span>
                                        <?php if(!empty($pv)): ?>
                                            <span class="text-muted small d-block ms-1" style="font-size:0.75rem;"><?php echo e(implode(', ', $pv)); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                             <td><?php echo e($u['om'] ?: '-'); ?></td>
                             <td>
                                <?php 
                                    $c = 'secondary';
                                    if($u['status'] === 'Aprovado') $c = 'success';
                                    if($u['status'] === 'Bloqueado') $c = 'danger';
                                    if($u['status'] === 'Pendente') $c = 'warning';
                                ?>
                                <span class="badge bg-<?php echo $c; ?>"><?php echo $u['status']; ?></span>
                            </td>
                            <td class="text-end">
                                <?php if($u['status'] === 'Pendente'): ?>
                                    <button class="btn btn-sm btn-success btn-user-action" data-id="<?php echo $u['id']; ?>" data-action="aprovar" title="Aprovar"><i class="bi bi-check-lg"></i></button>
                                <?php endif; ?>
                                
                                 <button class="btn btn-sm btn-info text-white btn-edit-user"
                                     data-id="<?php echo $u['id']; ?>"
                                     data-perfil="<?php echo $u['id_perfil'] ?? ''; ?>"
                                     data-nomeperfil="<?php echo e($u['perfil_nome'] ?? ''); ?>"
                                     data-perfis="<?php echo e(json_encode($user_perfis)); ?>"
                                     data-vinculos="<?php echo e(json_encode($user_vinculos)); ?>"
                                     data-om="<?php echo e($u['om'] ?? ''); ?>"
                                     title="Editar Perfil"><i class="bi bi-pencil-square"></i></button>
                                
                                <?php if($u['status'] === 'Aprovado' && $u['login'] !== 'admin'): ?>
                                    <button class="btn btn-sm btn-outline-danger btn-user-action" data-id="<?php echo $u['id']; ?>" data-action="bloquear" title="Bloquear"><i class="bi bi-slash-circle"></i></button>
                                <?php endif; ?>

                                <?php if($u['status'] === 'Bloqueado'): ?>
                                    <button class="btn btn-sm btn-outline-success btn-user-action" data-id="<?php echo $u['id']; ?>" data-action="aprovar" title="Desbloquear"><i class="bi bi-unlock"></i></button>
                                <?php endif; ?>

                                <button class="btn btn-sm btn-warning btn-user-action" data-id="<?php echo $u['id']; ?>" data-action="reset" title="Resetar Senha"><i class="bi bi-key"></i></button>
                                
                                <?php if($u['login'] !== 'admin'): ?>
                                    <button class="btn btn-sm btn-danger btn-user-action" data-id="<?php echo $u['id']; ?>" data-action="excluir" title="Excluir Permanentemente"><i class="bi bi-trash"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
  </div>

  <!-- ABA CADASTROS -->
  <div class="tab-pane fade" id="catalog-pane" role="tabpanel">
    <div class="row g-4">
        <?php foreach($tabelasCad as $slug => $label): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-database-add me-2 text-success"></i> <?php echo $label; ?>
                </div>
                <div class="card-body">
                    <div class="input-group mb-3">
                        <input type="text" id="add_<?php echo $slug; ?>" class="form-control form-control-sm" placeholder="Novo cadastro...">
                        <button class="btn btn-sm btn-success btn-add-catalog" data-table="<?php echo $slug; ?>"><i class="bi bi-plus-lg"></i></button>
                    </div>
                    
                    <div style="max-height: 250px; overflow-y: auto;">
                        <ul class="list-group list-group-flush small" id="list_<?php echo $slug; ?>">
                            <!-- Preenchido via AJAX -->
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
  </div>

  <!-- ABA GESTÃO DE METAS -->
  <div class="tab-pane fade" id="metas-pane" role="tabpanel">

    <!-- Controles de Adição -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-bold py-3">
        <i class="bi bi-plus-circle me-2 text-success"></i> Adicionar Novo Marco
      </div>
      <div class="card-body">
        <div class="row g-2 align-items-end">
          <div class="col-md-3">
            <label class="form-label small fw-bold">Grupo / Meta</label>
            <select id="add_meta_grupo" class="form-select form-select-sm">
              <option value="">Selecione ou use campo abaixo...</option>
              <option>Discricionária</option>
              <option>Alimentação</option>
              <option>Suprimento de Fardamento</option>
              <option>Fiscalização de Produtos Controlados</option>
              <option>Movimentação</option>
              <option>Saúde</option>
              <option>Engenharia</option>
              <option>PEE</option>
            </select>
            <input type="text" id="add_meta_grupo_custom" class="form-control form-control-sm mt-1" placeholder="Ou digite novo grupo...">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold">Data Limite <span class="text-muted">(DD-MM)</span></label>
            <input type="text" id="add_meta_data" class="form-control form-control-sm" placeholder="ex: 30-04">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold">% Emp.</label>
            <input type="number" id="add_meta_emp" class="form-control form-control-sm" min="0" max="100" step="1" placeholder="0-100">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold">% Liq. Cred</label>
            <input type="number" id="add_meta_liq_cred" class="form-control form-control-sm" min="0" max="100" step="1" placeholder="0-100">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold">% Liq. RPNP</label>
            <input type="number" id="add_meta_liq_rpnp" class="form-control form-control-sm" min="0" max="100" step="1" placeholder="0-100">
          </div>
          <div class="col-md-1">
            <button class="btn btn-success btn-sm w-100" id="btn_add_meta"><i class="bi bi-plus-lg"></i> Salvar</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabela de metas por grupo -->
    <div id="metas_container">
      <div class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm"></div> Carregando metas...</div>
    </div>

  </div>

  <!-- ABA LOGS DE ACESSO -->
  <div class="tab-pane fade" id="logs-pane" role="tabpanel">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold"><i class="bi bi-clock-history me-2 text-success"></i> Histórico de Acessos</span>
        <button class="btn btn-sm btn-outline-danger" id="btn_limpar_logs" title="Limpar todos os logs"><i class="bi bi-trash me-1"></i> Limpar Logs</button>
      </div>
      <div class="card-body p-0">
        <div class="p-3">
          <div class="row g-2 align-items-end mb-3">
            <div class="col-md-3">
              <label class="form-label small fw-bold">Filtrar por usuário</label>
              <input type="text" id="log_filtro_usuario" class="form-control form-control-sm" placeholder="Nome ou login...">
            </div>
            <div class="col-md-2">
              <label class="form-label small fw-bold">Registros</label>
              <select id="log_limite" class="form-select form-select-sm">
                <option value="50">Últimos 50</option>
                <option value="100">Últimos 100</option>
                <option value="200">Últimos 200</option>
                <option value="500">Últimos 500</option>
              </select>
            </div>
            <div class="col-md-2">
              <button class="btn btn-sm btn-success w-100" id="btn_load_logs"><i class="bi bi-search me-1"></i> Buscar</button>
            </div>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0" style="font-size:0.85rem;">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Nome</th>
                <th>Login</th>
                <th>Perfil</th>
                <th>IP</th>
                <th>Data / Hora</th>
              </tr>
            </thead>
            <tbody id="logs_tbody">
              <tr><td colspan="6" class="text-center text-muted py-4"><i class="bi bi-arrow-up-circle me-2"></i>Clique em "Buscar" para carregar os logs.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- ABA SERVIDOR -->
  <div class="tab-pane fade" id="servidor-pane" role="tabpanel">
    <div class="row g-4">

      <!-- PHP -->
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-filetype-php me-2 text-primary"></i> PHP
          </div>
          <div class="card-body">
            <table class="table table-sm table-borderless mb-0" style="font-size:0.88rem;">
              <tr><td class="fw-bold text-muted" style="width:180px;">Versão</td><td><span class="badge bg-primary fs-6"><?php echo $php_version; ?></span></td></tr>
              <tr><td class="fw-bold text-muted">Upload máx.</td><td><?php echo $upload_max; ?></td></tr>
              <tr><td class="fw-bold text-muted">POST máx.</td><td><?php echo $post_max; ?></td></tr>
              <tr><td class="fw-bold text-muted">Memória limite</td><td><?php echo $memory_limit; ?></td></tr>
              <tr><td class="fw-bold text-muted">Tempo máx. exec.</td><td><?php echo $max_exec_time; ?></td></tr>
              <tr><td class="fw-bold text-muted">Extensões-chave</td><td><small><?php echo $php_extensions ?: 'N/D'; ?></small></td></tr>
            </table>
            <div class="mt-3">
              <a href="phpinfo_admin.php" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-info-circle me-1"></i> Ver phpinfo() completo</a>
            </div>
          </div>
        </div>
      </div>

      <!-- MySQL -->
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-database me-2 text-warning"></i> MySQL / MariaDB
          </div>
          <div class="card-body">
            <table class="table table-sm table-borderless mb-0" style="font-size:0.88rem;">
              <tr><td class="fw-bold text-muted" style="width:180px;">Versão</td><td><span class="badge bg-warning text-dark fs-6"><?php echo htmlspecialchars($mysql_version); ?></span></td></tr>
              <tr><td class="fw-bold text-muted">Banco ativo</td><td><?php echo htmlspecialchars($pdo->query("SELECT DATABASE()")->fetchColumn()); ?></td></tr>
              <?php
                $tbls = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()")->fetchColumn();
              ?>
              <tr><td class="fw-bold text-muted">Tabelas</td><td><?php echo $tbls; ?></td></tr>
              <?php
                try {
                    $db_size = $pdo->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = DATABASE()")->fetchColumn();
                } catch(Exception $e) { $db_size = 'N/D'; }
              ?>
              <tr><td class="fw-bold text-muted">Tamanho aprox.</td><td><?php echo $db_size; ?> MB</td></tr>
            </table>
          </div>
        </div>
      </div>

      <!-- Apache / Servidor Web -->
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-hdd-network me-2 text-danger"></i> Servidor Web (Apache)
          </div>
          <div class="card-body">
            <table class="table table-sm table-borderless mb-0" style="font-size:0.88rem;">
              <tr><td class="fw-bold text-muted" style="width:180px;">Software</td><td><?php echo htmlspecialchars($apache_version); ?></td></tr>
              <tr><td class="fw-bold text-muted">Protocolo</td><td><?php echo $_SERVER['SERVER_PROTOCOL'] ?? 'N/D'; ?></td></tr>
              <tr><td class="fw-bold text-muted">Host</td><td><?php echo htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'N/D'); ?></td></tr>
              <tr><td class="fw-bold text-muted">Porta</td><td><?php echo $_SERVER['SERVER_PORT'] ?? 'N/D'; ?></td></tr>
              <tr><td class="fw-bold text-muted">HTTPS</td><td><?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? '<span class="badge bg-success">Ativo</span>' : '<span class="badge bg-secondary">Inativo</span>'; ?></td></tr>
              <tr><td class="fw-bold text-muted">IP do Servidor</td><td><?php echo htmlspecialchars($_SERVER['SERVER_ADDR'] ?? 'N/D'); ?></td></tr>
            </table>
          </div>
        </div>
      </div>

      <!-- Sistema Operacional -->
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-cpu me-2 text-success"></i> Sistema Operacional
          </div>
          <div class="card-body">
            <table class="table table-sm table-borderless mb-0" style="font-size:0.88rem;">
              <tr><td class="fw-bold text-muted" style="width:180px;">OS</td><td><?php echo PHP_OS_FAMILY; ?></td></tr>
              <tr><td class="fw-bold text-muted">OS detalhado</td><td><small><?php echo PHP_OS; ?></small></td></tr>
              <tr><td class="fw-bold text-muted">Arquitetura</td><td><?php echo PHP_INT_SIZE === 8 ? '64-bit' : '32-bit'; ?></td></tr>
              <tr><td class="fw-bold text-muted">Data/Hora servidor</td><td><?php echo date('d/m/Y H:i:s'); ?></td></tr>
              <tr><td class="fw-bold text-muted">Timezone</td><td><?php echo date_default_timezone_get(); ?></td></tr>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- ABA BACKUP -->
  <div class="tab-pane fade" id="backup-pane" role="tabpanel">
    <div class="row g-4">
      <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-database-down me-2 text-success"></i> Backup do Banco de Dados
          </div>
          <div class="card-body">
            <p class="text-muted small">Gera um arquivo SQL contendo todas as tabelas e dados do sistema, compactado em um ZIP.</p>
            <div class="alert alert-warning py-2 small border-0">
              <i class="bi bi-exclamation-triangle me-1"></i> Dependendo do volume de dados, este processo pode levar alguns segundos.
            </div>
            <button class="btn btn-success w-100 btn-generate-backup" data-action="db">
              <i class="bi bi-download me-1"></i> Baixar Backup SQL (.zip)
            </button>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-file-earmark-zip me-2 text-primary"></i> Backup do Sistema (Arquivos)
          </div>
          <div class="card-body">
            <p class="text-muted small">Gera um arquivo ZIP contendo todos os arquivos do código-fonte e documentos do sistema.</p>
            <div class="alert alert-info py-2 small border-0">
              <i class="bi bi-info-circle me-1"></i> Pastas como .git e arquivos temporários serão excluídos automaticamente.
            </div>
            <button class="btn btn-primary w-100 btn-generate-backup" data-action="files">
              <i class="bi bi-download me-1"></i> Baixar Backup do Sistema (.zip)
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- Modal de Edição de Perfil (Multi-Vínculo) -->
<div class="modal fade" id="modalEditUser" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content border-0 shadow">
      <form id="formEditUser">
          <div class="modal-header text-white" style="background-color: var(--eb-green);">
            <h5 class="modal-title"><i class="bi bi-person-lines-fill"></i> Editar Perfil do Usuário</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-4">
              <input type="hidden" id="editUserId">
              <div class="alert alert-info py-2 small border-0"><i class="bi bi-info-circle"></i> Salvar as edições em um perfil <b>Pendente</b> também fará sua Aprovação sumária.</div>
              <div class="mb-3">
                  <label class="form-label fw-bold opacity-75">OM (campo obrigatório)</label>
                  <select id="editOm" class="form-select">
                      <option value="">Selecione a OM...</option>
                      <?php foreach($pdo->query("SELECT nome FROM tb_cad_om ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN) as $om_item): ?>
                      <option value="<?php echo e($om_item); ?>"><?php echo e($om_item); ?></option>
                      <?php endforeach; ?>
                  </select>
                  <!-- <div class="form-text text-muted small"><i class="bi bi-building"></i> Organização Militar de lotação do militar.</div> -->
              </div>
              <div class="mb-3">
                  <label class="form-label font-weight-bold opacity-75">Perfis e Acessos</label>
                  <div id="editPerfisContainer">
                      <!-- Grupos de perfil serão adicionados aqui -->
                  </div>
                  <button type="button" id="editAddPerfilGroupBtn" class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-plus"></i> Adicionar Perfil</button>
                  <div class="form-text text-muted small mt-1"><i class="bi bi-info-circle"></i> Selecione perfis e seus acessos permitidos.</div>
              </div>
          </div>
          <div class="modal-footer bg-light p-3">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-success"><i class="bi bi-floppy"></i> Salvar Alterações</button>
          </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal de Adição de Usuário -->
<div class="modal fade" id="modalAddUser" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content border-0 shadow">
      <form id="formAddUser">
          <div class="modal-header text-white" style="background-color: var(--eb-green);">
            <h5 class="modal-title"><i class="bi bi-person-plus-fill"></i> Adicionar Novo Usuário</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-4">
              <div class="alert alert-info py-2 small border-0"><i class="bi bi-info-circle"></i> Usuários adicionados diretamente pelo administrador são aprovados automaticamente.</div>
              <div class="mb-3">
                  <label class="form-label font-weight-bold opacity-75">Nome Completo</label>
                  <input type="text" id="addNome" class="form-control" placeholder="Ex: Cap Silva" required>
              </div>
              <div class="row">
                  <div class="col-md-6 mb-3">
                      <label class="form-label font-weight-bold opacity-75">Login</label>
                      <input type="text" id="addLogin" class="form-control" placeholder="Digite o login" required>
                  </div>
                  <div class="col-md-6 mb-3">
                      <label class="form-label font-weight-bold opacity-75">Senha</label>
                      <input type="password" id="addSenha" class="form-control" placeholder="Digite a senha" required>
                  </div>
              </div>
              <div class="mb-3">
                  <label class="form-label fw-bold opacity-75">OM (campo obrigatório) <span class="text-danger">*</span></label>
                  <select id="addOm" class="form-select" required>
                      <option value="">Selecione a OM...</option>
                      <?php foreach($pdo->query("SELECT nome FROM tb_cad_om ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN) as $om_item): ?>
                      <option value="<?php echo e($om_item); ?>"><?php echo e($om_item); ?></option>
                      <?php endforeach; ?>
                  </select>
                  <!-- <div class="form-text text-muted small"><i class="bi bi-building"></i> Organização Militar de lotação do militar.</div> -->
              </div>
              <div class="mb-3">
                  <label class="form-label font-weight-bold opacity-75">Perfis e Acessos</label>
                  <div id="addPerfisContainer">
                      <!-- Grupos de perfil serão adicionados aqui -->
                  </div>
                  <button type="button" id="addPerfilGroupBtn" class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-plus"></i> Adicionar Perfil</button>
                  <div class="form-text text-muted small mt-1"><i class="bi bi-info-circle"></i> Selecione perfis e seus acessos permitidos.</div>
              </div>
          </div>
          <div class="modal-footer bg-light p-3">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-success"><i class="bi bi-person-plus"></i> Criar Usuário</button>
          </div>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- =====================================================
     MODAL DE CONFIRMAÇÃO (reutilizável)
===================================================== -->
<div class="modal fade" id="modalConfirm" tabindex="-1" aria-labelledby="modalConfirmLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header text-white" style="background-color: var(--eb-green);">
        <h5 class="modal-title" id="modalConfirmLabel">
          <i class="bi bi-question-circle-fill me-2"></i>
          <span id="modalConfirmTitle">Confirmar Ação</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body px-4 py-4">
        <p id="modalConfirmMsg" class="mb-0 fs-6" style="line-height:1.6;"></p>
      </div>
      <div class="modal-footer bg-light border-0 px-4 pb-4 pt-0">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
          <i class="bi bi-x-lg me-1"></i> Cancelar
        </button>
        <button type="button" class="btn btn-success" id="modalConfirmOk">
          <i class="bi bi-check-lg me-1"></i> Confirmar
        </button>
      </div>
    </div>
  </div>
</div>

<!-- =====================================================
     MODAL DE ALERTA / ERRO (reutilizável)
===================================================== -->
<div class="modal fade" id="modalAlert" tabindex="-1" aria-labelledby="modalAlertLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header text-white" id="modalAlertHeader">
        <h5 class="modal-title" id="modalAlertLabel">
          <i id="modalAlertIcon" class="bi bi-info-circle-fill me-2"></i>
          <span id="modalAlertTitle">Aviso</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body px-4 py-4">
        <p id="modalAlertMsg" class="mb-0 fs-6" style="line-height:1.6;"></p>
      </div>
      <div class="modal-footer bg-light border-0 px-4 pb-4 pt-0">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
          <i class="bi bi-x-lg me-1"></i> Fechar
        </button>
      </div>
    </div>
  </div>
</div>

<script>
const dicAdmin = <?php echo json_encode($dic); ?>;
const CSRF_TOKEN = '<?php echo csrf_token(); ?>';

// =======================================================
// Helpers: modais de confirmação e alerta Bootstrap
// =======================================================
function sysConfirm(msg, title, onConfirm, { btnLabel = 'Confirmar', btnClass = 'btn-success', icon = 'bi-question-circle-fill', danger = false } = {}) {
    $('#modalConfirmMsg').html(msg);
    $('#modalConfirmTitle').text(title || 'Confirmar Ação');
    const okBtn = $('#modalConfirmOk');
    okBtn.removeClass('btn-success btn-danger').addClass(danger ? 'btn-danger' : btnClass);
    okBtn.html(`<i class="bi ${danger ? 'bi-trash' : 'bi-check-lg'} me-1"></i> ${btnLabel}`);
    okBtn.off('click').on('click', function() {
        bootstrap.Modal.getInstance(document.getElementById('modalConfirm')).hide();
        onConfirm();
    });
    new bootstrap.Modal(document.getElementById('modalConfirm')).show();
}

function sysAlert(msg, title, type = 'error') {
    const configs = {
        error:   { bg: '#dc3545', icon: 'bi-exclamation-triangle-fill', label: title || 'Erro' },
        success: { bg: 'var(--eb-green)', icon: 'bi-check-circle-fill', label: title || 'Sucesso' },
        info:    { bg: '#0d6efd', icon: 'bi-info-circle-fill', label: title || 'Informação' },
        warning: { bg: '#fd7e14', icon: 'bi-exclamation-circle-fill', label: title || 'Atenção' },
    };
    const cfg = configs[type] || configs.info;
    $('#modalAlertHeader').css('background-color', cfg.bg);
    $('#modalAlertIcon').attr('class', 'bi ' + cfg.icon + ' me-2');
    $('#modalAlertTitle').text(cfg.label);
    $('#modalAlertMsg').html(msg);
    new bootstrap.Modal(document.getElementById('modalAlert')).show();
}

$(document).ready(function() {
    // --- LÓGICA DE BACKUP ---
    $('.btn-generate-backup').click(function() {
        const action = $(this).data('action');
        const btn = $(this);
        const originalHtml = btn.html();

        sysConfirm(
            `Você está prestes a gerar um ${action === 'db' ? 'backup do banco de dados' : 'backup completo do sistema'}. O arquivo será gerado e baixado imediatamente para o seu computador. Deseja continuar?`,
            'Confirmar Backup',
            function() {
                // Como é um download de arquivo, usamos window.location para o endpoint que envia os headers de download
                const url = `api_backup.php?action=${action}&csrf_token=${CSRF_TOKEN}`;
                
                // Mostrar feedback visual de processamento
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Processando...');
                
                // Iniciar o download
                window.location.href = url;

                // Restaurar o botão após um tempo (estimado para o início do download)
                setTimeout(() => {
                    btn.prop('disabled', false).html(originalHtml);
                }, 5000);
            },
            { btnLabel: 'Gerar e Baixar', btnClass: action === 'db' ? 'btn-success' : 'btn-primary' }
        );
    });

    // Ações de Usuário (Aprovar, Bloquear, Reset, Excluir)
    $('.btn-user-action').click(function() {
        const id     = $(this).data('id');
        const action = $(this).data('action');

        const configs = {
            aprovar: {
                title:    'Aprovar Usuário',
                msg:      'Deseja <b>aprovar</b> este usuário e liberar o acesso ao sistema?',
                btn:      'Aprovar',
                btnClass: 'btn-success',
                danger:   false
            },
            bloquear: {
                title:    'Bloquear Usuário',
                msg:      'Deseja <b>bloquear</b> este usuário? Ele perderá o acesso imediatamente.',
                btn:      'Bloquear',
                btnClass: 'btn-danger',
                danger:   true
            },
            reset: {
                title:    'Resetar Senha',
                msg:      "A senha será redefinida para <b>logistica@123</b>. O usuário deverá alterá-la no próximo acesso.",
                btn:      'Resetar Senha',
                btnClass: 'btn-warning',
                danger:   false
            },
            excluir: {
                title:    'Excluir Usuário',
                msg:      '<b>Atenção:</b> Esta ação é <u>irreversível</u>. O usuário e todos os seus dados serão permanentemente removidos.',
                btn:      'Excluir',
                btnClass: 'btn-danger',
                danger:   true
            }
        };

        const cfg = configs[action] || { title: 'Confirmar', msg: 'Deseja continuar?', btn: 'Confirmar', danger: false };

        sysConfirm(cfg.msg, cfg.title, function() {
            $.post('api_admin.php', { type: 'user', action: action, id: id, csrf_token: CSRF_TOKEN }, function(res) {
                if (res.success) {
                    location.reload();
                } else {
                    sysAlert(res.error, 'Erro ao executar ação', 'error');
                }
            }, 'json');
        }, { btnLabel: cfg.btn, btnClass: cfg.btnClass, danger: cfg.danger });
    });

    // Função Principal para Criar Grupo de Perfil + Acesso
    function createPerfilGroup(containerId, perfilId = '', selectedAccesses = []) {
        const group = document.createElement('div');
        group.className = 'perfil-group border rounded p-3 mb-3 bg-light shadow-sm';
        const index = document.querySelectorAll('#' + containerId + ' .perfil-group').length + 1;
        const groupUid = Math.random().toString(36).substr(2, 9);
        
        group.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong class="text-secondary"><i class="bi bi-person-badge me-1"></i>Perfil ${index}</strong>
                <button type="button" class="btn btn-outline-danger btn-sm remove-perfil" ${index === 1 ? 'style="display:none;"' : ''}><i class="bi bi-trash"></i></button>
            </div>
            <div class="mb-2">
                <select class="form-select form-select-sm perfil-select shadow-none" required>
                    <option value="">Selecione o perfil...</option>
                    <?php foreach($perfis as $p): ?>
                    <option value="<?php echo $p['id']; ?>" data-nome="<?php echo $p['nome']; ?>"><?php echo $p['nome']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="acessos-box" style="display:none;">
                <label class="form-label small fw-bold mt-2 mb-1 text-muted">Acessos Permitidos</label>
                <div class="acessos-list border rounded p-2 bg-white" style="max-height:160px; overflow-y:auto; column-count:2; column-gap:1rem;">
                    <!-- Preenchido dinamicamente -->
                </div>
            </div>
            <div class="acesso-total-msg text-success small mt-2" style="display:none;">
                <i class="bi bi-check-all"></i> Este perfil possui acesso total ao sistema.
            </div>
        `;
        
        document.getElementById(containerId).appendChild(group);
        const select = group.querySelector('.perfil-select');
        const box    = group.querySelector('.acessos-box');
        const list   = group.querySelector('.acessos-list');
        const msg    = group.querySelector('.acesso-total-msg');

        select.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            const nome = opt.dataset.nome || '';
            list.innerHTML = '';
            box.style.display = 'none';
            msg.style.display = 'none';

            if (dicAdmin[nome]) {
                const items = dicAdmin[nome];
                if (items.length > 0) {
                    items.forEach((item, i) => {
                        list.innerHTML += `
                            <div class="form-check mb-1" style="break-inside: avoid;">
                                <input class="form-check-input group-vinc-cbx" type="checkbox" value="${item}" id="cbx_${groupUid}_${i}">
                                <label class="form-check-label small" for="cbx_${groupUid}_${i}">${item}</label>
                            </div>
                        `;
                    });
                    
                    // Marcar acessos se fornecidos
                    if (selectedAccesses.length > 0) {
                        group.querySelectorAll('.group-vinc-cbx').forEach(cbx => {
                            if (selectedAccesses.includes(cbx.value)) cbx.checked = true;
                        });
                    }
                    box.style.display = 'block';
                }
            } else if (nome === 'Administrador' || nome === 'Gestor RM') {
                msg.style.display = 'block';
            }
        });

        if (perfilId) {
            select.value = perfilId;
            select.dispatchEvent(new Event('change'));
        }
        
        group.querySelector('.remove-perfil').addEventListener('click', function() {
            group.remove();
            updateGroupNumbers(containerId);
        });
    }

    function updateGroupNumbers(containerId) {
        const groups = document.querySelectorAll('#' + containerId + ' .perfil-group');
        groups.forEach((group, idx) => {
            group.querySelector('strong').innerHTML = `<i class="bi bi-person-badge me-1"></i>Perfil ${idx + 1}`;
            group.querySelector('.remove-perfil').style.display = idx === 0 ? 'none' : 'inline-block';
        });
    }

    // Modal ADICIONAR Usuário
    $('#modalAddUser').on('shown.bs.modal', function() {
        document.getElementById('addPerfisContainer').innerHTML = '';
        createPerfilGroup('addPerfisContainer');
    });

    $('#addPerfilGroupBtn').click(function() {
        createPerfilGroup('addPerfisContainer');
    });

    // Modal EDITAR Usuário
    $('.btn-edit-user').click(function() {
        const id       = $(this).data('id');
        const perfis   = $(this).data('perfis') || [];
        const vinculos = $(this).data('vinculos') || [];
        const om       = $(this).data('om') || '';

        $('#editUserId').val(id);
        $('#modalEditUser').data('perfis',  perfis);
        $('#modalEditUser').data('vinculos', vinculos);
        $('#modalEditUser').data('om',      om);

        new bootstrap.Modal(document.getElementById('modalEditUser')).show();
    });

    $('#modalEditUser').on('shown.bs.modal', function() {
        document.getElementById('editPerfisContainer').innerHTML = '';
        const perfis   = $(this).data('perfis')  || [];
        const vinculos = $(this).data('vinculos') || [];
        const om       = $(this).data('om')       || '';

        // Pré-selecionar OM
        $('#editOm').val(om);

        if (perfis.length === 0) {
            createPerfilGroup('editPerfisContainer');
        } else {
            perfis.forEach(pid => {
                createPerfilGroup('editPerfisContainer', pid, vinculos);
            });
        }
    });

    $('#editAddPerfilGroupBtn').click(function() {
        createPerfilGroup('editPerfisContainer');
    });

    // Submissão de Formulários
    $('#formAddUser').submit(function(e) {
        e.preventDefault();
        const nome  = $('#addNome').val().trim();
        const login = $('#addLogin').val().trim();
        const senha = $('#addSenha').val();
        const om    = $('#addOm').val().trim();

        const perfis             = [];
        const vinculos_por_perfil = {};
        $('#addPerfisContainer .perfil-group').each(function() {
            const perfil = $(this).find('.perfil-select').val();
            if (perfil) {
                perfis.push(parseInt(perfil));
                const pvinculos = [];
                $(this).find('.group-vinc-cbx:checked').each(function() {
                    pvinculos.push($(this).val());
                });
                vinculos_por_perfil[perfil] = pvinculos;
            }
        });

        if (!nome || !login || !senha || !om || perfis.length === 0) {
            sysAlert('Preencha todos os campos obrigatórios: <b>Nome</b>, <b>Login</b>, <b>Senha</b>, <b>OM</b> e pelo menos um <b>Perfil</b>.', 'Campos obrigatórios', 'warning');
            return;
        }

        $.post('api_admin.php', {
            type:               'user',
            action:             'add',
            nome:               nome,
            login:              login,
            senha:              senha,
            om:                 om,
            id_perfis:          perfis,
            vinculos_por_perfil: JSON.stringify(vinculos_por_perfil),
            csrf_token:         CSRF_TOKEN
        }, function(res) {
            if (res.success) location.reload();
            else sysAlert(res.error, 'Erro ao criar usuário', 'error');
        }, 'json');
    });

    $('#formEditUser').submit(function(e) {
        e.preventDefault();
        const id = $('#editUserId').val();
        const om = $('#editOm').val().trim();

        const perfis             = [];
        const vinculos_por_perfil = {};
        $('#editPerfisContainer .perfil-group').each(function() {
            const perfil = $(this).find('.perfil-select').val();
            if (perfil) {
                perfis.push(parseInt(perfil));
                const pvinculos = [];
                $(this).find('.group-vinc-cbx:checked').each(function() {
                    pvinculos.push($(this).val());
                });
                vinculos_por_perfil[perfil] = pvinculos;
            }
        });

        if (perfis.length === 0) {
            sysAlert('Selecione pelo menos um <b>Perfil</b> antes de salvar.', 'Campo obrigatório', 'warning');
            return;
        }

        $.post('api_admin.php', {
            type:               'user',
            action:             'editar',
            id:                 id,
            om:                 om,
            id_perfis:          perfis,
            vinculos_por_perfil: JSON.stringify(vinculos_por_perfil),
            csrf_token:         CSRF_TOKEN
        }, function(res) {
            if (res.success) location.reload();
            else sysAlert(res.error, 'Erro ao salvar alterações', 'error');
        }, 'json');
    });

    // Gestão de Catálogos
    function loadCatalog(table) {
        $.get('api_admin.php', { type: 'catalog_list', table: table }, function(res) {
            const list = $('#list_' + table);
            list.empty();
            res.data.forEach(item => {
                list.append(`
                    <li class="list-group-item d-flex justify-content-between align-items-center py-1 px-0 border-0" style="padding-right: 12px !important;">
                        <span>${item.nome}</span>
                        <button class="btn btn-link btn-sm text-danger p-0 btn-del-catalog" data-table="${table}" data-id="${item.id}">
                            <i class="bi bi-x-circle"></i>
                        </button>
                    </li>
                `);
            });
        }, 'json');
    }

    $('.btn-add-catalog').click(function() {
        const table = $(this).data('table');
        const nome = $('#add_' + table).val();
        if(!nome) return;
        
        $.post('api_admin.php', { type: 'catalog_add', table: table, nome: nome, csrf_token: CSRF_TOKEN }, function(res) {
            if (res.success) {
                $('#add_' + table).val('');
                loadCatalog(table);
            } else { sysAlert(res.error, 'Erro ao adicionar item', 'error'); }
        }, 'json');
    });

    $(document).on('click', '.btn-del-catalog', function() {
        const table = $(this).data('table');
        const id    = $(this).data('id');
        sysConfirm(
            'Deseja <b>excluir</b> este item do cadastro? Esta ação não pode ser desfeita.',
            'Excluir Item',
            function() {
                $.post('api_admin.php', { type: 'catalog_del', table: table, id: id, csrf_token: CSRF_TOKEN }, function(res) {
                    if (res.success) loadCatalog(table);
                    else sysAlert(res.error, 'Erro ao excluir item', 'error');
                }, 'json');
            },
            { btnLabel: 'Excluir', danger: true }
        );
    });

    // Init Catalogs
    ['gestao', 'om', 'gu', 'classe', 'grupo'].forEach(t => loadCatalog(t));

    // ============================================================
    // GESTÃO DE METAS
    // ============================================================
    const months_pt = {'01':'JAN','02':'FEV','03':'MAR','04':'ABR','05':'MAI','06':'JUN','07':'JUL','08':'AGO','09':'SET','10':'OUT','11':'NOV','12':'DEZ'};

    function fmtDate(d) {
        const p = d.split('-');
        return p[1] + '/' + (months_pt[p[0]] || p[0]);
    }

    function loadMetas() {
        $.get('api_admin.php', { type: 'meta_list' }, function(res) {
            if (!res.success) return;
            const container = $('#metas_container');
            container.empty();

            const grupos = {};
            res.data.forEach(r => {
                if (!grupos[r.meta_grupo]) grupos[r.meta_grupo] = [];
                grupos[r.meta_grupo].push(r);
            });

            Object.keys(grupos).sort().forEach(grupo => {
                const rows = grupos[grupo].map(r => {
                    const dataFmt = r.data_limite ? r.data_limite.split('-').reverse().join('-') : '';
                    return `
                    <tr data-id="${r.id}">
                        <td><input type="text" class="form-control form-control-sm meta-data" value="${dataFmt}" style="width:100px" placeholder="DD-MM"></td>
                        <td><input type="number" class="form-control form-control-sm meta-emp" value="${Math.round(r.emp_cred)}" min="0" max="100" step="1" style="width:80px"></td>
                        <td><input type="number" class="form-control form-control-sm meta-liq-cred" value="${Math.round(r.liq_cred)}" min="0" max="100" step="1" style="width:80px"></td>
                        <td><input type="number" class="form-control form-control-sm meta-liq-rpnp" value="${Math.round(r.liq_rpnp)}" min="0" max="100" step="1" style="width:80px"></td>
                        <td>
                            <button class="btn btn-sm btn-primary btn-meta-save me-1" data-id="${r.id}" title="Salvar"><i class="bi bi-floppy"></i></button>
                            <button class="btn btn-sm btn-outline-danger btn-meta-del" data-id="${r.id}" title="Excluir"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>`;
                });

                container.append(`
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-header bg-white fw-bold py-2" style="border-left: 4px solid var(--eb-green)">
                            <i class="bi bi-bullseye me-2 text-success"></i> ${grupo}
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size:0.88rem">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Data Limite <small class="text-muted">(DD-MM)</small></th>
                                            <th>% Emp.</th>
                                            <th>% Liq. Cred</th>
                                            <th>% Liq. RPNP</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>${rows.join('')}</tbody>
                                </table>
                            </div>
                        </div>
                    </div>`);
            });
        }, 'json');
    }

    $(document).on('click', '.btn-meta-save', function() {
        const tr = $(this).closest('tr');
        const id = $(this).data('id');
        const rawData = tr.find('.meta-data').val();
        const dataDb = rawData ? rawData.split('-').reverse().join('-') : '';
        $.post('api_admin.php', {
            type: 'meta_save',
            id: id,
            data_limite: dataDb,
            emp_cred:    tr.find('.meta-emp').val(),
            liq_cred:    tr.find('.meta-liq-cred').val(),
            liq_rpnp:    tr.find('.meta-liq-rpnp').val(),
            csrf_token:  CSRF_TOKEN
        }, function(res) {
            if (res.success) {
                const btn = $(`[data-id="${id}"].btn-meta-save`);
                btn.removeClass('btn-primary').addClass('btn-success');
                setTimeout(() => btn.removeClass('btn-success').addClass('btn-primary'), 1500);
            } else { sysAlert(res.error, 'Erro ao salvar meta', 'error'); }
        }, 'json');
    });

    $(document).on('click', '.btn-meta-del', function() {
        const id = $(this).data('id');
        sysConfirm(
            'Deseja <b>excluir</b> este marco de meta? A ação não pode ser desfeita.',
            'Excluir Marco de Meta',
            function() {
                $.post('api_admin.php', { type: 'meta_del', id: id, csrf_token: CSRF_TOKEN }, function(res) {
                    if (res.success) loadMetas();
                    else sysAlert(res.error, 'Erro ao excluir meta', 'error');
                }, 'json');
            },
            { btnLabel: 'Excluir', danger: true }
        );
    });

    $('#btn_add_meta').click(function() {
        const grupo = $('#add_meta_grupo_custom').val().trim() || $('#add_meta_grupo').val();
        if (!grupo) { sysAlert('Selecione ou informe um <b>Grupo / Meta</b>.', 'Campo obrigatório', 'warning'); return; }
        const rawData = $('#add_meta_data').val();
        const dataDb = rawData ? rawData.split('-').reverse().join('-') : '';
        $.post('api_admin.php', {
            type: 'meta_add',
            meta_grupo:  grupo,
            data_limite: dataDb,
            emp_cred:    $('#add_meta_emp').val() || 0,
            liq_cred:    $('#add_meta_liq_cred').val() || 0,
            liq_rpnp:    $('#add_meta_liq_rpnp').val() || 0,
            csrf_token:  CSRF_TOKEN
        }, function(res) {
            if (res.success) {
                $('#add_meta_data, #add_meta_emp, #add_meta_liq_cred, #add_meta_liq_rpnp, #add_meta_grupo_custom').val('');
                $('#add_meta_grupo').val('');
                loadMetas();
            } else { sysAlert(res.error, 'Erro ao adicionar marco', 'error'); }
        }, 'json');
    });

    $('#metas-tab').on('shown.bs.tab', function() { loadMetas(); });

    // ============================================================
    // LOGS DE ACESSO
    // ============================================================
    function loadLogs() {
        const limite  = $('#log_limite').val() || 50;
        const filtro  = $('#log_filtro_usuario').val().trim();
        $('#logs_tbody').html('<tr><td colspan="6" class="text-center py-3"><div class="spinner-border spinner-border-sm text-success"></div> Carregando...</td></tr>');
        $.get('api_admin.php', { type: 'log_list', limite: limite, filtro: filtro }, function(res) {
            const tbody = $('#logs_tbody');
            tbody.empty();
            if (!res.success || !res.data.length) {
                tbody.html('<tr><td colspan="6" class="text-center text-muted py-4">Nenhum registro encontrado.</td></tr>');
                return;
            }
            res.data.forEach((r, i) => {
                tbody.append(`
                    <tr>
                        <td class="text-muted small">${i+1}</td>
                        <td><div class="fw-bold">${r.nome}</div><small class="text-muted">${r.perfil}</small></td>
                        <td><code>${r.login}</code></td>
                        <td><span class="badge bg-secondary">${r.perfil}</span></td>
                        <td><small class="font-monospace">${r.ip}</small></td>
                        <td><span class="badge bg-light text-dark border">${r.acessado_em_fmt}</span></td>
                    </tr>
                `);
            });
        }, 'json');
    }

    $('#btn_load_logs').click(loadLogs);
    $('#log_filtro_usuario').on('keypress', function(e) { if(e.which === 13) loadLogs(); });
    $('#logs-tab').on('shown.bs.tab', loadLogs);

    $('#btn_limpar_logs').click(function() {
        sysConfirm(
            '<b>Atenção:</b> Todos os registros de log serão permanentemente apagados. Esta ação <u>não pode ser desfeita</u>.',
            'Limpar Todos os Logs',
            function() {
                $.post('api_admin.php', { type: 'log_clear', csrf_token: CSRF_TOKEN }, function(res) {
                    if (res.success) loadLogs();
                    else sysAlert(res.error, 'Erro ao limpar logs', 'error');
                }, 'json');
            },
            { btnLabel: 'Limpar Tudo', danger: true }
        );
    });

});
</script>
