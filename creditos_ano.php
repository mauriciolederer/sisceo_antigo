<?php
require_once 'config/database.php';
include 'includes/header.php';
include 'includes/sidebar.php';

$filterCols = [
    'meta' => 'Meta', 'gestao' => 'Gestão', 'gu' => 'GU', 'om' => 'OM', 'ug' => 'UG',
    'acao' => 'Ação', 'po' => 'Plano Orçamentário', 'pi' => 'Plano Interno', 'gestor_da_acao' => 'Gestor da Ação',
    'classe_secao' => 'Classe/Seção', 'grupo' => 'Grupo', 'nd' => 'ND'
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-cash-stack me-2"></i> Créditos do Ano
    </h4>
</div>

<!-- Filtros Globais Responsivos & Independentes -->
<div id="formFiltros" class="card mb-4 border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-header bg-white font-weight-bold d-flex justify-content-between align-items-center" style="border-bottom: 2px solid var(--eb-green-light); color: var(--eb-green-dark);">
        <span><i class="bi bi-funnel-fill me-2"></i> Filtros (Créditos do Ano)</span>
        <div>
            <span class="text-muted small me-3" id="status-sync"><i class="bi bi-check-circle-fill text-success"></i> Pronto</span>
            <button type="button" class="btn btn-sm btn-outline-secondary me-2" id="limparTodos"><i class="bi bi-eraser-fill"></i> Limpar Filtros</button>
        </div>
    </div>
    <div class="card-body py-4 px-4 bg-light">
        <div class="row g-3">
            <?php foreach($filterCols as $key => $label): ?>
            <div class="col-xl-2 col-lg-3 col-md-4 col-6">
                <label class="form-label mb-1"><?php echo $label; ?></label>
                <select class="form-control filtro-dinamico" name="<?php echo $key; ?>" id="filtro_<?php echo $key; ?>" multiple="multiple" style="width: 100%;"></select>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Blocos de KPI Reutilizados do Dashboard -->
<div class="row g-3 mb-4">
    <div class="col"><div class="kpi-card h-100 kpi-card-gold"><div class="kpi-content"><span class="kpi-title">Recebido (Total)</span><span class="kpi-value">R$ <span id="k_cred_receb">...</span></span><span class="kpi-sub">100%</span><span class="kpi-sub"></span></div><div class="kpi-icon"></div></div></div>
    <div class="col"><div class="kpi-card h-100" style="border-left-color: #8B0000;"><div class="kpi-content"><span class="kpi-title">Disponível</span><span class="kpi-value" style="color:#8B0000;">R$ <span id="k_cred_disp">...</span></span><span class="kpi-sub" id="p_cred_disp">...</span></div><div class="kpi-icon"></div></div></div>
    <div class="col"><div class="kpi-card h-100" style="border-left-color: #2E4A2C;"><div class="kpi-content"><span class="kpi-title">Empenhado</span><span class="kpi-value" style="color:#2E4A2C;">R$ <span id="k_cred_emp">...</span></span><span class="kpi-sub" id="p_cred_emp">...</span></div><div class="kpi-icon"></div></div></div>
    <div class="col"><div class="kpi-card h-100" style="border-left-color: #fd7e14;"><div class="kpi-content"><span class="kpi-title">A Liquidar</span><span class="kpi-value" style="color:#fd7e14;">R$ <span id="k_cred_aliq">...</span></span><span class="kpi-sub" id="p_cred_aliq">...</span></div></div></div>
    <div class="col"><div class="kpi-card h-100" style="border-left-color: #8B4513;"><div class="kpi-content"><span class="kpi-title">Liquidado</span><span class="kpi-value" style="color:#8B4513;">R$ <span id="k_cred_liq">...</span></span><span class="kpi-sub" id="p_cred_liq">...</span></div></div></div>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tblRelatorio" class="table table-hover table-bordered table-striped align-middle" style="width:100%; font-size: 0.85rem;">
                <thead class="table-light text-center" style="color: var(--eb-green-dark);">
                    <tr>
                        <th>META</th><th>GESTÃO</th><th>GESTOR DA AÇÃO</th><th>GU</th><th>OM</th><th>UG</th><th>AÇÃO</th><th>PO</th>
                        <th>PI</th><th>CLASSE/SEÇÃO</th><th>GRUPO</th><th>ND</th>
                        <th>DISPONÍVEL</th><th>EMPENHADO</th><th>A LIQUIDAR</th><th>LIQUIDADO</th><th>TOTAL</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    $('.filtro-dinamico').select2({ placeholder: "Selecionar...", width: '100%', allowClear: true });
    
    let blockApi = false;
    
    let dtRelatorio = $('#tblRelatorio').DataTable({
        "data": [], "deferRender": true, "pageLength": 5, "lengthMenu": [[5, 10, 25, 50, 100, -1], [5, 10, 25, 50, 100, "Todos"]],
        "language": { "url": "assets/plugins/datatables/pt-BR.json" },
        "dom": '<"row mb-3"<"col-md-6"l><"col-md-6 d-flex justify-content-end"fB>>rt<"row mt-3"<"col-md-6"i><"col-md-6 text-end"p>>',
        "buttons": [{ extend: 'excelHtml5', text: '<i class="bi bi-file-earmark-excel"></i> Exportar XLSX', className: 'btn btn-success btn-sm ms-2', exportOptions: { orthogonal: 'export', format: { body: function(d,r,c,n) { if(typeof d==='number') return d; if(typeof d==='string' && d.trim()!==''){ if(d.match(/^\d{2}\/\d{2}\/\d{4}$/)) return d; if(d.indexOf('R$')===-1) return '\u200C'+d; } return d; } } } }],
        "columns": [
            { "data": "nome_da_meta", "defaultContent": "-" }, { "data": "gestao", "defaultContent": "-" }, { "data": "gestor_da_acao", "defaultContent": "-" }, { "data": "gu", "defaultContent": "-" }, { "data": "om", "defaultContent": "-" },
            { "data": "ug", "defaultContent": "-" }, { "data": "po_acao", "defaultContent": "-" }, { "data": "po_codigo", "defaultContent": "-" }, { "data": "pi", "defaultContent": "-" },
            { "data": "classe_secao", "defaultContent": "-" }, { "data": "grupo", "defaultContent": "-" }, { "data": "nd", "defaultContent": "-" },
            { "data": "disponivel", "render": renderMoney, "class": "moeda" }, { "data": "empenhado", "render": renderMoney, "class": "moeda" }, { "data": "a_liquidar", "render": renderMoney, "class": "moeda" },
            { "data": "liquidado", "render": renderMoney, "class": "moeda" }, { "data": "total", "render": renderMoney, "class": "moeda" }
        ]
    });
    
    function renderMoney(data, type) { if(type === 'display') { return 'R$ ' + parseFloat(data||0).toLocaleString('pt-BR', {minimumFractionDigits: 2}); } return parseFloat(data||0); }

    function recalcularSistema() {
        if(blockApi) return;
        blockApi = true;
        let payload = { table: "tb_creditos_ano", filters: {} };
        $('.filtro-dinamico').each(function() { let n = $(this).attr('name'); let vals = $(this).val(); if(vals && vals.length > 0) payload.filters[n] = vals; });
        
        $('#status-sync').html('<i class="bi bi-arrow-repeat spinner-border spinner-border-sm text-primary"></i> Sync...');
        
        // Atualizar Filtros Cascata
        $.ajax({
            url: 'api_filtros_tabela.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload),
            success: function(resp) {
                for(let key in resp) {
                    let $select = $('#filtro_'+key); let atuais = $select.val() || []; $select.empty();
                    // Opções Especiais
                    $select.append(new Option('▶ SELECIONAR TODOS', 'SELECT_ALL', false, false));
                    $select.append(new Option('▶ LIMPAR TODOS', 'CLEAR_ALL', false, false));
                    
                    resp[key].forEach(opt => {
                        let text = opt;
                        if(opt !== 'Sem meta' && opt !== '-') { if (key === 'emissao' || key === 'emissao_ne' || key === 'data_ne') { let pp = opt.toString().split('-'); if(pp.length === 3) text = pp[2]+'/'+pp[1]+'/'+pp[0]; } else if (key === 'valor' || key.includes('saldo') || key.includes('total')) { text = 'R$ ' + parseFloat(opt).toLocaleString('pt-BR', {minimumFractionDigits:2}); } }
                        $select.append(new Option(text, opt, false, atuais.includes(opt)));
                    });
                    $select.trigger('change.select2');
                }
            }
        });
        
        // Atualizar Tabela Principal
        $.ajax({
            url: 'api_tabelas.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload),
            success: function(resp) { dtRelatorio.clear(); dtRelatorio.rows.add(resp.data); dtRelatorio.draw(); }
        });
        
        // Atualizar KPIs Integrados usando a Dashboard API
        let dashPayload = {};
        for(let k in payload.filters) dashPayload[k] = payload.filters[k];
        $.ajax({
            url: 'api_dashboard.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(dashPayload),
            success: function(dash) {
                for(let k in dash.kpis) { $('#k_'+k).text(dash.kpis[k]); $('#p_'+k).text(dash.kpis[k+'_pct']); }
                $('#status-sync').html('<i class="bi bi-check-circle-fill text-success"></i> Pronto');
                blockApi = false;
            },
            error: function() { $('#status-sync').html('<i class="bi bi-x-circle-fill text-danger"></i> Erro Dashboard'); blockApi = false; }
        });
    }

    recalcularSistema();
    
    $('.filtro-dinamico').on('change', function() { 
        if(blockApi) return;
        let vals = $(this).val();
        if(vals && vals.includes('SELECT_ALL')) {
            $(this).find('option').prop('selected', true);
            $(this).find('option[value="SELECT_ALL"], option[value="CLEAR_ALL"]').prop('selected', false);
            $(this).trigger('change.select2');
            return;
        }
        if(vals && vals.includes('CLEAR_ALL')) {
            $(this).val(null).trigger('change.select2');
            return;
        }
        recalcularSistema(); 
    });
    $('#limparTodos').click(function() { $('.filtro-dinamico').val(null).trigger('change.select2'); recalcularSistema(); });
});
</script>
