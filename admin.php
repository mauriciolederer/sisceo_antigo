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
    'om' => 'OM',
    'gu' => 'GU',
    'classe' => 'Classe/Seção',
    'grupo' => 'Grupo'
];

$dic = [
    'Gestor OM' => $pdo->query("SELECT nome FROM tb_cad_om ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Gestor GU' => $pdo->query("SELECT nome FROM tb_cad_gu ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Gestor Seção' => $pdo->query("SELECT nome FROM tb_cad_classe ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN),
    'Gestor Escalão' => $pdo->query("SELECT nome FROM tb_cad_gestao ORDER BY nome ASC")->fetchAll(PDO::FETCH_COLUMN)
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-gear-fill me-2"></i> Administração
    </h4>
</div>

<ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active" id="users-tab" data-bs-toggle="tab" data-bs-target="#users-pane" type="button" role="tab">Gerenciar Usuários</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="catalog-tab" data-bs-toggle="tab" data-bs-target="#catalog-pane" type="button" role="tab">Cadastros Base</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="metas-tab" data-bs-toggle="tab" data-bs-target="#metas-pane" type="button" role="tab"><i class="bi bi-bullseye me-1"></i>Gestão de Metas</button>
  </li>
</ul>

<div class="tab-content" id="adminTabsContent">
  <!-- ABA USUÁRIOS -->
  <div class="tab-pane fade show active" id="users-pane" role="tabpanel">
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle" style="font-size: 0.9rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Militares</th>
                            <th>Login</th>
                            <th>Perfil / Papel</th>
                            <th>Vínculo</th>
                            <th>Situação</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($usuarios as $u): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?php echo e($u['nome']); ?></div>
                                <small class="text-muted">Cadastrado em: <?php echo date('d/m/Y', strtotime($u['created_at'])); ?></small>
                            </td>
                            <td><?php echo e($u['login']); ?></td>
                            <td><span class="badge bg-secondary"><?php echo e($u['perfil_nome']); ?></span></td>
                            <td><?php echo e($u['vinculo'] ?? '-'); ?></td>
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
                                
                                <button class="btn btn-sm btn-info text-white btn-edit-user" data-id="<?php echo $u['id']; ?>" data-perfil="<?php echo $u['id_perfil'] ?? ''; ?>" data-nomeperfil="<?php echo e($u['perfil_nome'] ?? ''); ?>" data-vinculo="<?php echo e($u['vinculo'] ?? ''); ?>" title="Editar Perfil"><i class="bi bi-pencil-square"></i></button>
                                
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
            <label class="form-label small fw-bold">Data Limite <span class="text-muted">(MM-DD)</span></label>
            <input type="text" id="add_meta_data" class="form-control form-control-sm" placeholder="ex: 04-30">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold">% Emp. Cred</label>
            <input type="number" id="add_meta_emp" class="form-control form-control-sm" min="0" max="100" step="0.01" placeholder="0-100">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold">% Liq. Cred</label>
            <input type="number" id="add_meta_liq_cred" class="form-control form-control-sm" min="0" max="100" step="0.01" placeholder="0-100">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold">% Liq. RPNP</label>
            <input type="number" id="add_meta_liq_rpnp" class="form-control form-control-sm" min="0" max="100" step="0.01" placeholder="0-100">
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
</div>

<!-- Modal de Edição de Perfil -->
<div class="modal fade" id="modalEditUser" tabindex="-1">
  <div class="modal-dialog">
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
                  <label class="form-label font-weight-bold opacity-75">Perfil da Conta</label>
                  <select id="editSelectPerfil" class="form-select" required>
                      <option value="">Selecione o perfil...</option>
                      <?php foreach($perfis as $p): ?>
                        <option value="<?php echo $p['id']; ?>" data-nome="<?php echo $p['nome']; ?>"><?php echo $p['nome']; ?></option>
                      <?php endforeach; ?>
                  </select>
              </div>
              <div class="mb-3" id="editBoxVinculo" style="display:none;">
                  <label class="form-label font-weight-bold opacity-75">Vínculo</label>
                  <select id="editSelectVinculo" class="form-select">
                      <option value="">Selecione...</option>
                  </select>
              </div>
          </div>
          <div class="modal-footer bg-light p-3">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-success"><i class="bi bi-floppy"></i> Salvar Alteraçōes</button>
          </div>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
const dicAdmin = <?php echo json_encode($dic); ?>;
const CSRF_TOKEN = '<?php echo csrf_token(); ?>';

$(document).ready(function() {
    // Ações de Usuário
    $('.btn-user-action').click(function() {
        const id = $(this).data('id');
        const action = $(this).data('action');
        let msg = `Deseja realmente aplicar a ação [${action}] neste registro?`;
        if(action === 'reset') msg = "Deseja resetar a senha para 'Exército@123'?";
        
        if(confirm(msg)) {
            $.post('api_admin.php', { type: 'user', action: action, id: id, csrf_token: CSRF_TOKEN }, function(res) {
                if(res.success) {
                    location.reload();
                } else {
                    alert('Erro: ' + res.error);
                }
            }, 'json');
        }
    });

    $('.btn-edit-user').click(function() {
        const id = $(this).data('id');
        const idPerfil = $(this).data('perfil');
        const vinculo = $(this).data('vinculo');
        
        $('#editUserId').val(id);
        $('#editSelectPerfil').val(idPerfil).trigger('change');
        
        setTimeout(() => {
            if (vinculo) $('#editSelectVinculo').val(vinculo);
        }, 50);

        new bootstrap.Modal(document.getElementById('modalEditUser')).show();
    });

    $('#editSelectPerfil').on('change', function() {
        const opt = $(this).find('option:selected');
        const nomePerfil = opt.data('nome');
        const selV = $('#editSelectVinculo');
        const boxV = $('#editBoxVinculo');
        
        selV.empty().append('<option value="">Selecione...</option>');
        
        if (dicAdmin[nomePerfil]) {
            dicAdmin[nomePerfil].forEach(item => {
                selV.append(new Option(item, item));
            });
            boxV.show();
            selV.prop('required', true);
        } else {
            boxV.hide();
            selV.prop('required', false);
        }
    });

    $('#formEditUser').submit(function(e) {
        e.preventDefault();
        const id = $('#editUserId').val();
        const perfil = $('#editSelectPerfil').val();
        const vinculo = $('#editSelectVinculo').val();
        
        $.post('api_admin.php', {
            type: 'user',
            action: 'editar',
            id: id,
            id_perfil: perfil,
            vinculo: vinculo,
            csrf_token: CSRF_TOKEN
        }, function(res) {
            if(res.success) location.reload();
            else alert('Erro: ' + res.error);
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
            if(res.success) {
                $('#add_' + table).val('');
                loadCatalog(table);
            } else { alert('Erro: ' + res.error); }
        }, 'json');
    });

    $(document).on('click', '.btn-del-catalog', function() {
        const table = $(this).data('table');
        const id = $(this).data('id');
        if(confirm('Excluir este item?')) {
            $.post('api_admin.php', { type: 'catalog_del', table: table, id: id, csrf_token: CSRF_TOKEN }, function(res) {
                if(res.success) loadCatalog(table);
                else alert('Erro: ' + res.error);
            }, 'json');
        }
    });

    // Init Catalogs
    ['gestao', 'om', 'gu', 'classe', 'grupo'].forEach(t => loadCatalog(t));

    // ============================================================
    // GESTÃO DE METAS
    // ============================================================
    const months_pt = {'01':'JAN','02':'FEV','03':'MAR','04':'ABR','05':'MAI','06':'JUN','07':'JUL','08':'AGO','09':'SET','10':'OUT','11':'NOV','12':'DEZ'};

    function fmtDate(d) {
        // d: 'MM-DD'
        const p = d.split('-');
        return p[1] + '/' + (months_pt[p[0]] || p[0]);
    }

    function loadMetas() {
        $.get('api_admin.php', { type: 'meta_list' }, function(res) {
            if (!res.success) return;
            const container = $('#metas_container');
            container.empty();

            // Agrupar por grupo
            const grupos = {};
            res.data.forEach(r => {
                if (!grupos[r.meta_grupo]) grupos[r.meta_grupo] = [];
                grupos[r.meta_grupo].push(r);
            });

            Object.keys(grupos).sort().forEach(grupo => {
                const rows = grupos[grupo].map(r => `
                    <tr data-id="${r.id}">
                        <td><input type="text" class="form-control form-control-sm meta-data" value="${r.data_limite}" style="width:90px" title="Formato MM-DD"></td>
                        <td><input type="number" class="form-control form-control-sm meta-emp" value="${r.emp_cred}" min="0" max="100" step="0.01" style="width:90px"></td>
                        <td><input type="number" class="form-control form-control-sm meta-liq-cred" value="${r.liq_cred}" min="0" max="100" step="0.01" style="width:90px"></td>
                        <td><input type="number" class="form-control form-control-sm meta-liq-rpnp" value="${r.liq_rpnp}" min="0" max="100" step="0.01" style="width:90px"></td>
                        <td>
                            <button class="btn btn-sm btn-primary btn-meta-save me-1" data-id="${r.id}" title="Salvar"><i class="bi bi-floppy"></i></button>
                            <button class="btn btn-sm btn-outline-danger btn-meta-del" data-id="${r.id}" title="Excluir"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>`);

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
                                            <th>Data Limite <small class="text-muted">(MM-DD)</small></th>
                                            <th>% Emp. Cred</th>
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

    // Salvar linha
    $(document).on('click', '.btn-meta-save', function() {
        const tr = $(this).closest('tr');
        const id = $(this).data('id');
        $.post('api_admin.php', {
            type: 'meta_save',
            id: id,
            data_limite: tr.find('.meta-data').val(),
            emp_cred:    tr.find('.meta-emp').val(),
            liq_cred:    tr.find('.meta-liq-cred').val(),
            liq_rpnp:    tr.find('.meta-liq-rpnp').val(),
            csrf_token:  CSRF_TOKEN
        }, function(res) {
            if (res.success) {
                const btn = $(`[data-id="${id}"].btn-meta-save`);
                btn.removeClass('btn-primary').addClass('btn-success');
                setTimeout(() => btn.removeClass('btn-success').addClass('btn-primary'), 1500);
            } else { alert('Erro: ' + res.error); }
        }, 'json');
    });

    // Excluir marco
    $(document).on('click', '.btn-meta-del', function() {
        if (!confirm('Excluir este marco de meta?')) return;
        const id = $(this).data('id');
        $.post('api_admin.php', { type: 'meta_del', id: id, csrf_token: CSRF_TOKEN }, function(res) {
            if (res.success) loadMetas();
            else alert('Erro: ' + res.error);
        }, 'json');
    });

    // Adicionar novo marco
    $('#btn_add_meta').click(function() {
        const grupo = $('#add_meta_grupo_custom').val().trim() || $('#add_meta_grupo').val();
        if (!grupo) { alert('Selecione ou informe um grupo.'); return; }
        $.post('api_admin.php', {
            type: 'meta_add',
            meta_grupo:  grupo,
            data_limite: $('#add_meta_data').val(),
            emp_cred:    $('#add_meta_emp').val() || 0,
            liq_cred:    $('#add_meta_liq_cred').val() || 0,
            liq_rpnp:    $('#add_meta_liq_rpnp').val() || 0,
            csrf_token:  CSRF_TOKEN
        }, function(res) {
            if (res.success) {
                $('#add_meta_data, #add_meta_emp, #add_meta_liq_cred, #add_meta_liq_rpnp, #add_meta_grupo_custom').val('');
                $('#add_meta_grupo').val('');
                loadMetas();
            } else { alert('Erro: ' + res.error); }
        }, 'json');
    });

    // Carregar ao clicar na aba
    $('#metas-tab').on('shown.bs.tab', function() { loadMetas(); });

});
</script>
