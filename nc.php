<?php
require_once 'config/database.php';
include 'includes/header.php';
include 'includes/sidebar.php';

$filterCols = [
    'meta' => 'Meta',
    'gestao' => 'Gestão',
    'gu' => 'GU',
    'om' => 'OM',
    'uge' => 'UGE',
    'nd' => 'ND',
    'pi' => 'Plano Interno',
    'acao' => 'Ação',
    'po' => 'Plano Orçamentário',
    'emissao' => 'Emissão',
    'nr' => 'NR',
    'valor' => 'Valor',
    'obs' => 'OBS',
    'classe_secao' => 'Classe/Seção',
    'grupo' => 'Grupo'
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-file-earmark-text me-2"></i> Notas de Crédito (NC)
    </h4>
</div>

<!-- Filtros Globais Responsivos & Independentes -->
<div id="formFiltros" class="card mb-4 border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-header bg-white font-weight-bold d-flex justify-content-between align-items-center" style="border-bottom: 2px solid var(--eb-green-light); color: var(--eb-green-dark);">
        <span><i class="bi bi-funnel-fill me-2"></i> Filtros (NC)</span>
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
            <table id="tabelaNC" class="table table-hover table-bordered table-striped align-middle" style="width:100%; font-size: 0.85rem;">
                <thead class="table-light text-center" style="color: var(--eb-green-dark);">
                    <tr>
                        <th>META</th>
                        <th>GESTÃO</th>
                        <th>GU</th>
                        <th>OM</th>
                        <th>UGE</th>
                        <th>ND</th>
                        <th>PI</th>
                        <th>CLASSE/SEÇÃO</th>
                        <th>GRUPO</th>
                        <th>AÇÃO</th>
                        <th>PO</th>
                        <th>EMISSÃO</th>
                        <th>NR</th>                        
                        <th>OBS</th>
                        <th>VALOR</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Detalhe NR -->
<div class="modal fade" id="modalNr" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="background-color: var(--eb-green-dark); color: white;">
        <h5 class="modal-title font-weight-bold">
            <i class="bi bi-info-circle me-2"></i> Detalhamento da Nota de Crédito: 
            <span id="m_nr_titulo" class="text-warning"></span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4 bg-light">
          <div class="row g-3">
              <!-- Preenchido via JS -->
              <div class="col-md-4"><label class="text-muted small fw-bold">OM</label><div class="fs-6" id="m_om">...</div></div>
              <div class="col-md-4"><label class="text-muted small fw-bold">UGE</label><div class="fs-6" id="m_uge">...</div></div>
              <div class="col-md-4"><label class="text-muted small fw-bold">ND</label><div class="fs-6" id="m_nd">...</div></div>
              <div class="col-md-4"><label class="text-muted small fw-bold">PI</label><div class="fs-6" id="m_pi">...</div></div>
              <div class="col-md-4"><label class="text-muted small fw-bold">EMISSÃO</label><div class="fs-6" id="m_emissao">...</div></div>
              <div class="col-md-4"><label class="text-muted small fw-bold">VALOR</label><div class="fs-6 fw-bold text-success" id="m_valor">...</div></div>
              <div class="col-md-12"><label class="text-muted small fw-bold">OBSERVAÇÕES</label><div class="fs-6" id="m_obs">...</div></div>
          </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="btnImprimirNc"><i class="bi bi-printer-fill me-1"></i> Gerar PDF</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- Plugins JSZip (Obrigatório para Excel offline) antes do Datatables Bootstrap Bundle -->
<!-- Usaremos a versão contida no nosso pacote local na pasta plugins -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    
    // Iniciar Select2
    $('.filtro-dinamico').select2({ placeholder: "Selecionar...", width: '100%', allowClear: true });
    
    let blockApi = false;
    let mapDataCache = []; // Para Modal Lookup Rápido
    
    // Config DataTable
    let dtNC = $('#tabelaNC').DataTable({
        "data": [],
        "deferRender": true,
        "pageLength": 10,
        "lengthMenu": [[5, 10, 25, 50, 100, -1], [5, 10, 25, 50, 100, "Todos"]], "pageLength": 5,
        "language": {
            "url": "assets/plugins/datatables/pt-BR.json"
        },
        "dom": '<"row mb-3"<"col-md-6"l><"col-md-6 d-flex justify-content-end"fB>>rt<"row mt-3"<"col-md-6"i><"col-md-6 text-end"p>>',
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '<i class="bi bi-file-earmark-excel"></i> Exportar XLSX',
                className: 'btn btn-success btn-sm ms-2',
                exportOptions: { orthogonal: 'export', format: { body: function(d,r,c,n) { if(typeof d==='number') return d; if(typeof d==='string' && d.trim()!==''){ if(d.match(/^\d{2}\/\d{2}\/\d{4}$/)) return d; if(d.indexOf('R$')===-1) return '\u200C'+d; } return d; } } }
            }
        ],
        "columns": [
            { "data": "nome_da_meta", "defaultContent": "-" },
            { "data": "gestao", "defaultContent": "-" },
            { "data": "gu", "defaultContent": "-" },
            { "data": "om", "defaultContent": "-" },
            { "data": "uge", "defaultContent": "-" },
            { "data": "nd", "defaultContent": "-" },
            { "data": "pi", "defaultContent": "-" },
            { "data": "classe_secao", "defaultContent": "-" },
            { "data": "grupo", "defaultContent": "-" },
            { "data": "po_acao", "defaultContent": "-" },
            { "data": "po_codigo", "defaultContent": "-" },
            { 
                "data": "emissao",
                "defaultContent": "-",
                "render": function(data, type, row) {
                    if (data && data !== '0000-00-00' && data !== '-') {
                        if (type === 'display' || type === 'export' || type === 'filter') {
                            let parts = data.split('-');
                            if(parts.length === 3) return parts[2] + '/' + parts[1] + '/' + parts[0];
                        }
                    } else {
                        return '-';
                    }
                    return data;
                }
            },
            { 
                "data": "nr",
                "defaultContent": "-",
                "render": function(data, type, row) {
                    if(type === 'display' && data) {
                        return '<a href="#" class="linker-nr fw-bold text-success" data-nr="'+data+'">'+data+'</a>';
                    }
                    return data;
                }
            },            
            { "data": "obs", "defaultContent": "-" },
            { 
                "data": "valor",
                "defaultContent": "0",
                "class": "moeda",
                "render": function(data, type, row) {
                    if (type === 'display') {
                        return 'R$ ' + parseFloat(data).toLocaleString('pt-BR', {minimumFractionDigits: 2});
                    }
                    if (type === 'export' || type === 'sort') {
                        return parseFloat(data);
                    }
                    return data;
                }
            }
            
        ]
    });
    
    // Tratamento CSS do fallback do json pt-br offline caso caia internet (opcional)
    // Se estiver estritamente offline, remova a url remota language e crie uma const local, 
    // mas o DT continuará operando em en-US de forma transparente.

    function recalcularSistema() {
        if(blockApi) return;
        blockApi = true;
        
        let payload = {
            table: "tb_nc",
            filters: {}
        };
        $('.filtro-dinamico').each(function() {
            let n = $(this).attr('name');
            let vals = $(this).val();
            if(vals && vals.length > 0) payload.filters[n] = vals;
        });
        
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
                        if(opt && opt !== 'Sem meta' && opt !== '-') {
                            if (key === 'emissao' || key === 'emissao_ne' || key === 'data_ne') {
                                let pp = opt.toString().split('-');
                                if(pp.length === 3) text = pp[2]+'/'+pp[1]+'/'+pp[0];
                            } else if (key === 'valor' || key.includes('saldo') || key.includes('total')) {
                                text = 'R$ ' + parseFloat(opt).toLocaleString('pt-BR', {minimumFractionDigits:2});
                            }
                        }
                        
                        let selected = atuais.includes(opt) ? 'selected' : '';
                        $select.append(new Option(text, opt, false, selected !== ''));
                    });
                    $select.trigger('change.select2');
                }
            }
        });
        
        // Atualizar Tabela Principal
        $.ajax({
            url: 'api_tabelas.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload),
            success: function(resp) {
                console.log('Keys in first row:', Object.keys(resp.data[0] || {}));
                console.log('nome_da_meta:', resp.data[0]?.nome_da_meta);
                console.log('qtd com nome_da_meta:', resp.data.filter(r => r.nome_da_meta).length);
                console.log('qtd sem nome_da_meta:', resp.data.filter(r => !r.nome_da_meta).length);
                mapDataCache = resp.data;
                dtNC.clear();
                dtNC.rows.add(resp.data);
                dtNC.draw();
                
                $('#status-sync').html('<i class="bi bi-check-circle-fill text-success"></i> Pronto');
                blockApi = false;
            },
            error: function() {
                $('#status-sync').html('<i class="bi bi-x-circle-fill text-danger"></i> Erro');
                blockApi = false;
            }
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
            + '.campo{min-width:140px;flex:1}.campo-obs{width:100%;flex-basis:100%}'
            + '.campo-label{font-size:10px;text-transform:uppercase;color:#666;font-weight:bold;margin-bottom:2px}'
            + '.campo-valor{font-size:13px}.valor-destaque{color:#2e7d32;font-weight:bold;font-size:14px}'
            + 'table{width:100%;border-collapse:collapse;margin-top:10px}'
            + 'th{background:#3B5A38;color:#fff;padding:6px 8px;font-size:11px;text-align:center}'
            + 'td{border:1px solid #ccc;padding:5px 8px;font-size:11px}'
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

    // Botão PDF modal NC
    document.getElementById('btnImprimirNc').addEventListener('click', function() {
        var nr      = document.getElementById('m_nr_titulo').textContent.trim();
        var om      = document.getElementById('m_om').textContent.trim();
        var uge     = document.getElementById('m_uge').textContent.trim();
        var nd      = document.getElementById('m_nd').textContent.trim();
        var pi      = document.getElementById('m_pi').textContent.trim();
        var emissao = document.getElementById('m_emissao').textContent.trim();
        var valor   = document.getElementById('m_valor').textContent.trim();
        var obs     = document.getElementById('m_obs').textContent.trim();

        var html = '<h2>Nota de Cr&eacute;dito: ' + nr + '</h2>'
            + '<div class="header-box">'
            + '<div class="campo"><div class="campo-label">OM</div><div class="campo-valor">' + om + '</div></div>'
            + '<div class="campo"><div class="campo-label">UGE</div><div class="campo-valor">' + uge + '</div></div>'
            + '<div class="campo"><div class="campo-label">ND</div><div class="campo-valor">' + nd + '</div></div>'
            + '<div class="campo"><div class="campo-label">PI</div><div class="campo-valor">' + pi + '</div></div>'
            + '<div class="campo"><div class="campo-label">EMISS&Atilde;O</div><div class="campo-valor">' + emissao + '</div></div>'
            + '<div class="campo"><div class="campo-label">VALOR</div><div class="campo-valor valor-destaque">' + valor + '</div></div>'
            + '<div class="campo campo-obs"><div class="campo-label">OBSERVA&Ccedil;&Otilde;ES</div><div class="campo-valor">' + obs + '</div></div>'
            + '</div>';

        imprimirJanela(html, 'Nota de Crédito - ' + nr);
    });

    // Lógica do Modal NR
    $('#tabelaNC tbody').on('click', '.linker-nr', function(e) {
        e.preventDefault();
        let valNr = $(this).data('nr');
        
        // Buscar no cache local da tabela para evitar requisição extra
        let achou = mapDataCache.find(r => r.nr == valNr);
        
        if(achou) {
            $('#m_om').text(achou.om || '-');
            $('#m_uge').text(achou.uge || '-');
            $('#m_nd').text(achou.nd || '-');
            $('#m_pi').text(achou.pi || '-');
            
            // Format emissao on modal
            let eStr = achou.emissao || '-';
            if (eStr !== '-' && eStr !== '0000-00-00' && eStr.indexOf('-') !== -1) {
                let ep = eStr.split('-');
                if(ep.length === 3) eStr = ep[2] + '/' + ep[1] + '/' + ep[0];
            }
            $('#m_emissao').text(eStr);
            
            $('#m_nr_titulo').text(achou.nr || '-');
            $('#m_valor').text('R$ ' + parseFloat(achou.valor || 0).toLocaleString('pt-BR', {minimumFractionDigits:2}));
            $('#m_obs').text(achou.obs || '-');
            
            var m = new bootstrap.Modal(document.getElementById('modalNr'));
            m.show();
        } else {
            alert('Registro NR não encontrado na base de dados carregada.');
        }
    });

});
</script>
