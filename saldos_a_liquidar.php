<?php
require_once 'config/database.php';
include 'includes/header.php';

if (isset($_SESSION['perfil']) && $_SESSION['perfil'] === 'Usuário') {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

include 'includes/sidebar.php';

$filterCols = [
    'meta' => 'Meta', 'gestao' => 'Gestão', 'gu' => 'GU', 'ug' => 'UG', 'codug' => 'Cód UG',
    'emissao_ne' => 'Emissão da NE', 'nr_ne' => 'Nr da NE', 'cpf_cnpj' => 'CPF/CNPJ do Favorecido', 'nome_favorecido' => 'Nome do Favorecido',
    'nd' => 'ND', 'acao' => 'Ação', 'po' => 'Plano Orçamentário', 'pi' => 'Plano Interno', 
    'classe_secao' => 'Classe/Seção', 'grupo' => 'Grupo'
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-hourglass-split me-2"></i> Saldos a Liquidar
    </h4>
</div>

<div id="formFiltros" class="card mb-4 border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-header bg-white font-weight-bold d-flex justify-content-between align-items-center" style="border-bottom: 2px solid var(--eb-green-light); color: var(--eb-green-dark);">
        <span><i class="bi bi-funnel-fill me-2"></i> Filtros (Saldos a Liquidar)</span>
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

<div class="card border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tblRelatorio" class="table table-hover table-bordered table-striped align-middle" style="width:100%; font-size: 0.85rem;">
                <thead class="table-light text-center" style="color: var(--eb-green-dark);">
                    <tr>
                        <th>META</th><th>GESTÃO</th><th>GU</th><th>UG</th><th>CODUG</th><th>EMISSÃO DA NE</th>
                        <th>DIAS</th><th>Nr NE</th><th>CPF/CNPJ</th><th>FAVORECIDO</th><th>ND</th>
                        <th>AÇÃO</th><th>PO</th><th>PI</th><th>CLASSE/SEÇÃO</th><th>GRUPO</th><th>SALDO A LIQUIDAR</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Mega Modal Dinâmico: ITENS DA NE -->
<div class="modal fade" id="modalNe" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content">
      <div class="modal-header" style="background-color: var(--eb-green-dark); color: white;">
        <h5 class="modal-title font-weight-bold"><i class="bi bi-card-list me-2"></i> Detalhamento da Nota de Empenho: <span id="md_nr_ne" class="text-warning"></span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4 bg-light">
          
          <div id="md_loading" class="text-center py-4 text-muted" style="display:none;">
              <div class="spinner-border mb-2"></div><br>Conectando ao Banco de Dados...
          </div>
          
          <div id="md_error" class="alert alert-warning text-center" style="display:none;">
              <i class="bi bi-exclamation-triangle-fill"></i> Nenhuma Nota de Empenho com esse registro consta na base de dados.
          </div>
          
<div id="md_content" style="display:none;">
               <div id="md_header" class="row g-2 mb-3 p-2 bg-white border rounded">
               </div>
               <div class="table-responsive">
                  <table class="table table-bordered table-sm m-0 bg-white text-center align-middle" style="font-size: 0.85rem;">
                      <thead class="table-secondary">
                          <tr>
                              <th>NR</th>
                              <th class="text-start">DESCRIÇÃO</th>
                              <th>OPERAÇÃO</th>
                              <th>QTE</th>
                              <th>VALOR UNITÁRIO</th>
                              <th>SITUAÇÃO</th>
                          </tr>
                      </thead>
                      <tbody id="md_itens_body">
                      </tbody>
                  </table>
              </div>
          </div>
          
      </div>
      <div class="modal-footer bg-white d-flex justify-content-between align-items-center">
          <div class="fs-5 font-weight-bold" style="color: var(--eb-green-dark);">
              TOTAL DA NE: <span class="text-success" id="md_total_ne">R$ 0,00</span>
          </div>
          <div>
              <button type="button" class="btn btn-primary me-2" id="btnImprimirNe"><i class="bi bi-printer-fill me-1"></i> Gerar PDF</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
          </div>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    $('.filtro-dinamico').select2({ placeholder: "Selecionar...", width: '100%', allowClear: true });
    
    let blockApi = false;
    
    function renderMoney(data, type) { if(type === 'display') { return 'R$ ' + parseFloat(data||0).toLocaleString('pt-BR', {minimumFractionDigits: 2}); } return parseFloat(data||0); }
    function renderDate(data, type) { if(data && data !== '0000-00-00' && data !== '-') { if(type === 'display' || type === 'export' || type === 'filter') { let p = data.split('-'); if(p.length===3) return p[2]+'/'+p[1]+'/'+p[0]; } } else return '-'; return data; }

    let dtRelatorio = $('#tblRelatorio').DataTable({
        "data": [], "deferRender": true, "pageLength": 5, "lengthMenu": [[5, 10, 25, 50, 100, -1], [5, 10, 25, 50, 100, "Todos"]],
        "language": { "url": "assets/plugins/datatables/pt-BR.json" },
        "dom": '<"row mb-3"<"col-md-6"l><"col-md-6 d-flex justify-content-end"fB>>rt<"row mt-3"<"col-md-6"i><"col-md-6 text-end"p>>',
        "buttons": [{ extend: 'excelHtml5', text: '<i class="bi bi-file-earmark-excel"></i> Exportar XLSX', className: 'btn btn-success btn-sm ms-2', exportOptions: { orthogonal: 'export', format: { body: function(d,r,c,n) { if(typeof d==='number') return d; if(typeof d==='string' && d.trim()!==''){ if(d.match(/^\d{2}\/\d{2}\/\d{4}$/)) return d; if(d.indexOf('R$')===-1) return '\u200C'+d; } return d; } } } }],
        "columns": [
            { "data": "nome_da_meta", "defaultContent": "-" }, { "data": "gestao", "defaultContent": "-" }, { "data": "gu", "defaultContent": "-" }, { "data": "ug", "defaultContent": "-" },
            { "data": "codug", "defaultContent": "-" }, { "data": "emissao_da_ne", "render": renderDate }, { "data": "dias", "defaultContent": "-" },
            { 
                "data": "nr_ne",
                "defaultContent": "-",
                "render": function(data, type) {
                    if (type === 'display' && data) return '<a href="#" class="linker-ne fw-bold text-success" data-ne="'+data+'">'+data+'</a>';
                    return data;
                }
            },
            { "data": "cpf_cnpj_favorecido", "defaultContent": "-" }, { "data": "nome_favorecido", "defaultContent": "-" }, { "data": "nd_subitem", "defaultContent": "-" },
            { "data": "po_acao", "defaultContent": "-" }, { "data": "po_codigo", "defaultContent": "-" }, { "data": "pi", "defaultContent": "-" },
            { "data": "classe_secao", "defaultContent": "-" }, { "data": "grupo", "defaultContent": "-" }, { "data": "saldo_a_liquidar", "render": renderMoney, "class": "moeda" }
        ]
    });

    function recalcularSistema() {
        if(blockApi) return;
        blockApi = true;
        let payload = { table: "tb_saldos_liquidar", filters: {} };
        $('.filtro-dinamico').each(function() { let n = $(this).attr('name'); let vals = $(this).val(); if(vals && vals.length > 0) { 
            // O de-para mapeia 'nd' para 'nd_subitem' na query do backend.
            if(n==='nd') n='nd_subitem'; payload.filters[n] = vals; 
        } });
        
        $('#status-sync').html('<i class="bi bi-arrow-repeat spinner-border spinner-border-sm text-primary"></i> Sync...');
        
        // Atualizar Filtros Cascata
        $.ajax({
            url: 'api_filtros_tabela.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload),
            success: function(resp) {
                // A chave 'nd_subitem' volta preenchida para o filtro 'nd'
                let safeResp = Object.assign({}, resp);
                if(safeResp.nd_subitem) { safeResp.nd = safeResp.nd_subitem; delete safeResp.nd_subitem; }

                for(let key in safeResp) {
                    let $select = $('#filtro_'+key); let atuais = $select.val() || []; $select.empty();
                    // Opções Especiais
                    $select.append(new Option('▶ SELECIONAR TODOS', 'SELECT_ALL', false, false));
                    $select.append(new Option('▶ LIMPAR TODOS', 'CLEAR_ALL', false, false));
                    
                    safeResp[key].forEach(opt => {
                        let text = opt;
                        if(opt !== 'Sem meta' && opt !== '-') { if (key.includes('emissao') || key.includes('data')) { let pp = opt.toString().split('-'); if(pp.length === 3) text = pp[2]+'/'+pp[1]+'/'+pp[0]; } else if (key === 'valor' || key.includes('saldo') || key.includes('total')) { text = 'R$ ' + parseFloat(opt).toLocaleString('pt-BR', {minimumFractionDigits:2}); } }
                        $select.append(new Option(text, opt, false, atuais.includes(opt)));
                    });
                    $select.trigger('change.select2');
                }
            }
        });
        
        // Atualizar Tabela Principal
        $.ajax({
            url: 'api_tabelas.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload),
            success: function(resp) { 
                dtRelatorio.clear(); dtRelatorio.rows.add(resp.data); dtRelatorio.draw(); 
                $('#status-sync').html('<i class="bi bi-check-circle-fill text-success"></i> Pronto'); 
                blockApi = false; 
            },
            error: function() { $('#status-sync').html('<i class="bi bi-x-circle-fill text-danger"></i> Erro'); blockApi = false; }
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
    
    // Função utilitária de impressão em nova janela
    function imprimirJanela(html, titulo) {
        var w = window.open('', '_blank', 'width=900,height=700');
        w.document.write('<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>' + titulo + '</title><style>'
            + 'body{font-family:Arial,sans-serif;font-size:12px;color:#333;margin:24px}'
            + 'h2{color:#2E4A2C;border-bottom:2px solid #3B5A38;padding-bottom:8px;margin-bottom:16px;font-size:16px}'
            + '.header-box{background:#f9f9f9;border:1px solid #ddd;border-radius:4px;padding:12px;margin-bottom:15px;display:flex;flex-wrap:wrap;gap:12px}'
            + '.campo{min-width:140px;flex:1}.campo-full{width:100%;flex-basis:100%}'
            + '.campo-label{font-size:10px;text-transform:uppercase;color:#666;font-weight:bold;margin-bottom:2px}'
            + '.campo-valor{font-size:12px}'
            + 'table{width:100%;border-collapse:collapse;margin-top:10px}'
            + 'th{background:#3B5A38;color:#fff;padding:6px 8px;font-size:11px;text-align:center}'
            + 'td{border:1px solid #ccc;padding:5px 8px;font-size:11px;text-align:center}'
            + 'td.td-desc{text-align:left}'
            + 'tr:nth-child(even) td{background:#f5f5f5}'
            + '.total-bar{margin-top:15px;font-size:14px;font-weight:bold;color:#2E4A2C;border-top:2px solid #3B5A38;padding-top:10px;text-align:right}'
            + '.footer-info{margin-top:20px;font-size:10px;color:#999;border-top:1px solid #eee;padding-top:6px}'
            + '@media print{body{margin:0}}'
            + '</style></head><body>'
            + html
            + '<div class="footer-info">Gerado em: ' + new Date().toLocaleString('pt-BR') + '</div>'
            + '<script>window.onload=function(){window.print();}<\/script>'
            + '</body></html>');
        w.document.close();
    }

    // Botão PDF modal NE
    document.getElementById('btnImprimirNe').addEventListener('click', function() {
        var nr    = document.getElementById('md_nr_ne').textContent.trim();
        var total = document.getElementById('md_total_ne').textContent.trim();

        // Header: extrai pares label/valor do md_header
        var headerHtml = '<div class="header-box">';
        document.querySelectorAll('#md_header [class*="col-"]').forEach(function(col) {
            var labelEl = col.querySelector('.text-muted');
            var valueEl = col.querySelector('.fw-bold');
            if (labelEl && valueEl) {
                var extraClass = col.classList.contains('col-12') ? ' campo-full' : '';
                headerHtml += '<div class="campo' + extraClass + '"><div class="campo-label">' + labelEl.textContent.trim() + '</div><div class="campo-valor">' + valueEl.textContent.trim() + '</div></div>';
            }
        });
        headerHtml += '</div>';

        // Itens: lê as linhas da tabela
        var tableHtml = '<table><thead><tr><th>NR</th><th style="text-align:left">DESCRI&Ccedil;&Atilde;O</th><th>OPERA&Ccedil;&Atilde;O</th><th>QTE</th><th>VALOR UNIT&Aacute;RIO</th><th>SITUA&Ccedil;&Atilde;O</th></tr></thead><tbody>';
        document.querySelectorAll('#md_itens_body tr').forEach(function(tr) {
            var tds = tr.querySelectorAll('td');
            if (tds.length < 6) return;
            var situacaoStyle = tds[5].classList.contains('text-danger') ? 'style="color:red;font-weight:bold;"' : 'style="color:green;"';
            tableHtml += '<tr>'
                + '<td>' + tds[0].textContent.trim() + '</td>'
                + '<td class="td-desc">' + tds[1].textContent.trim() + '</td>'
                + '<td>' + tds[2].textContent.trim() + '</td>'
                + '<td>' + tds[3].textContent.trim() + '</td>'
                + '<td>' + tds[4].textContent.trim() + '</td>'
                + '<td ' + situacaoStyle + '>' + tds[5].textContent.trim() + '</td>'
                + '</tr>';
        });
        tableHtml += '</tbody></table>';

        var html = '<h2>Nota de Empenho: ' + nr + '</h2>' + headerHtml + tableHtml
            + '<div class="total-bar">TOTAL DA NE: ' + total + '</div>';

        imprimirJanela(html, 'Nota de Empenho - ' + nr);
    });

    // Modal Dinâmico
    $('#tabelaRelatorio tbody, #tblRelatorio tbody').on('click', '.linker-ne', function(e) {
        e.preventDefault();
        let valNe = $(this).data('ne');
        
        $('#md_nr_ne').text(valNe);
        $('#md_loading').show();
        $('#md_content').hide();
        $('#md_error').hide();
        var m = new bootstrap.Modal(document.getElementById('modalNe'));
        m.show();
        
        $.ajax({
            url: 'api_ne.php', type: 'POST', contentType: 'application/json', data: JSON.stringify({ nr_ne: valNe }),
            success: function(res) {
                $('#md_loading').hide();
                if(res.error) { $('#md_error').text(res.error).show(); $('#md_total_ne').text('R$ 0,00'); return; }
                if(res.data && res.data.length > 0) {
                    let h = res.header || {};
                    let htmlH = '<div class="col-12 mb-3"><div class="text-muted text-uppercase small fw-bold mb-1">DESCRIÇÃO DA NE</div><div class="fw-bold">'+(h.descricao_da_ne||'-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">UG</div><div class="fw-bold">'+(h.ug||'-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">CODUG</div><div class="fw-bold">'+(h.codug||'-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">DATA DA NE</div><div class="fw-bold">'+(h.data_da_ne ? h.data_da_ne.split('-').reverse().join('/') : '-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">CPF/CNPJ</div><div class="fw-bold">'+(h.cpf_cnpj_favorecido||'-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">FAVORECIDO</div><div class="fw-bold">'+(h.nome_favorecido||'-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">ND</div><div class="fw-bold">'+(h.nd||'-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">AÇÃO</div><div class="fw-bold">'+(h.acao||'-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">PO</div><div class="fw-bold">'+(h.po_codigo||'-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">PI</div><div class="fw-bold">'+(h.pi||'-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">CLASSE/SEÇÃO</div><div class="fw-bold">'+(h.classe_secao||'-')+'</div></div>';
                    htmlH += '<div class="col-md-3 col-6"><div class="text-muted small">GRUPO</div><div class="fw-bold">'+(h.grupo||'-')+'</div></div>';
                    $('#md_header').html(htmlH);
                    
                    let html = '';
                    res.data.forEach(item => {
                        let situacaoColor = item.item_anulado && item.item_anulado.toUpperCase() === 'SIM' ? 'text-danger fw-bold' : 'text-success';
                        html += '<tr>';
                        html += '<td>'+(item.nr_item_da_ne || '-')+'</td>';
                        html += '<td class="text-start">'+(item.descricao_do_item_da_ne || '-')+'</td>';
                        html += '<td>'+(item.operacao_do_item || '-')+'</td>';
                        html += '<td>'+parseFloat(item.qte_do_item||0).toLocaleString('pt-BR')+'</td>';
                        html += '<td>R$ '+parseFloat(item.valor_do_item||0).toLocaleString('pt-BR', {minimumFractionDigits:2})+'</td>';
                        html += '<td class="'+situacaoColor+'">'+(item.item_anulado || '-')+'</td>';
                        html += '</tr>';
                    });
                    $('#md_itens_body').html(html);
                    $('#md_total_ne').text('R$ ' + parseFloat(res.total||0).toLocaleString('pt-BR', {minimumFractionDigits:2}));
                    $('#md_content').show();
                } else {
                    $('#md_error').show();
                    $('#md_total_ne').text('R$ 0,00');
                }
            },
            error: function() {
                $('#md_loading').hide();
                $('#md_error').show();
            }
        });
    });
});
</script>
