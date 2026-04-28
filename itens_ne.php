<?php
require_once 'config/database.php';
include 'includes/header.php';

if (isset($_SESSION['perfil']) && $_SESSION['perfil'] === 'Usuário') {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

include 'includes/sidebar.php';

$filterCols = [
    'meta'           => 'Meta',
    'gestao'         => 'Gestão',
    'gu'             => 'GU',
    'ug'             => 'UG',
    'codug'          => 'Cód UG',
    'nr_ne'          => 'Nr NE',
    'nd'             => 'ND',
    'acao_ne'        => 'Ação',
    'po_ne'          => 'Plano Orçamentário',
    'pi'             => 'Plano Interno',
    'nome_favorecido' => 'Favorecido',
    'operacao_item'  => 'Operação',
    'classe_secao'   => 'Classe/Seção',
    'grupo'          => 'Grupo',
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-list-ul me-2"></i> Itens das Notas de Empenho
    </h4>
</div>

<!-- Filtros em Cascata -->
<div id="formFiltros" class="card mb-4 border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-header bg-white font-weight-bold d-flex justify-content-between align-items-center" style="border-bottom: 2px solid var(--eb-green-light); color: var(--eb-green-dark);">
        <span><i class="bi bi-funnel-fill me-2"></i> Filtros (Itens NE)</span>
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

<!-- Tabela de Itens -->
<div class="card border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tblItensNe" class="table table-hover table-bordered table-striped align-middle" style="width:100%; font-size: 0.82rem;">
                <thead class="table-light text-center" style="color: var(--eb-green-dark);">
                    <tr>
                        <th>GU</th>
                        <th>UG</th>
                        <th>Nº NE</th>
                        <th>EMISSÃO NE</th>
                        <th>ND</th>
                        <th>AÇÃO</th>
                        <th>PO</th>
                        <th>PI</th>
                        <th>FAVORECIDO</th>
                        <th>ITEM</th>
                        <th class="text-start">DESCRIÇÃO DO ITEM</th>
                        <th>OPERAÇÃO</th>
                        <th>QTD</th>
                        <th>VALOR UNIT</th>
                        <th>VALOR TOTAL</th>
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

    function renderMoney(data, type) {
        if (type === 'display') return 'R$ ' + parseFloat(data || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 });
        return parseFloat(data || 0);
    }

    function renderDate(data, type) {
        if (data && data !== '0000-00-00' && data !== '-') {
            if (type === 'display' || type === 'export' || type === 'filter') {
                let p = data.split('-');
                if (p.length === 3) return p[2] + '/' + p[1] + '/' + p[0];
            }
        } else return '-';
        return data;
    }

    let dtItens = $('#tblItensNe').DataTable({
        "data": [],
        "deferRender": true,
        "pageLength": 25,
        "lengthMenu": [[10, 25, 50, 100, 200, -1], [10, 25, 50, 100, 200, "Todos"]],
        "language": { "url": "assets/plugins/datatables/pt-BR.json" },
        "dom": '<"row mb-3"<"col-md-6"l><"col-md-6 d-flex justify-content-end"fB>>rt<"row mt-3"<"col-md-6"i><"col-md-6 text-end"p>>',
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '<i class="bi bi-file-earmark-excel"></i> Exportar XLSX',
                className: 'btn btn-success btn-sm ms-2',
                exportOptions: {
                    orthogonal: 'export',
                    format: {
                        body: function(d, r, c, n) {
                            if (typeof d === 'number') return d;
                            if (typeof d === 'string' && d.trim() !== '') {
                                if (d.match(/^\d{2}\/\d{2}\/\d{4}$/)) return d;
                                if (d.indexOf('R$') === -1) return '‌' + d;
                            }
                            return d;
                        }
                    }
                }
            }
        ],
        "columns": [
            { "data": "gu",                    "defaultContent": "-" },
            { "data": "ug",                    "defaultContent": "-" },
            { "data": "nr_ne",                 "defaultContent": "-" },
            { "data": "data_da_ne",            "render": renderDate },
            { "data": "nd",                    "defaultContent": "-" },
            { "data": "acao",                  "defaultContent": "-" },
            { "data": "codigo_do_po",          "defaultContent": "-" },
            { "data": "pi",                    "defaultContent": "-" },
            { "data": "nome_favorecido",       "defaultContent": "-" },
            { "data": "nr_item_da_ne",         "defaultContent": "-" },
            { "data": "descricao_do_item_da_ne", "defaultContent": "-", "className": "text-start" },
            {
                "data": "operacao_do_item",
                "defaultContent": "-",
                "render": function(data, type) {
                    if (type !== 'display' || !data) return data || '-';
                    let op = data.toUpperCase();
                    if (op === 'ANULACAO' || op.includes('ANULA')) return '<span class="badge bg-danger">' + data + '</span>';
                    if (op === 'REFORÇO' || op === 'REFORCO') return '<span class="badge bg-warning text-dark">' + data + '</span>';
                    return '<span class="badge bg-success">' + data + '</span>';
                }
            },
            {
                "data": "qte_do_item",
                "defaultContent": "0",
                "render": function(data, type) {
                    if (type === 'display') return parseFloat(data || 0).toLocaleString('pt-BR', { maximumFractionDigits: 4 });
                    return parseFloat(data || 0);
                }
            },
            { "data": "valor_do_item",    "render": renderMoney, "class": "moeda" },
            { "data": "valor_total_item", "render": renderMoney, "class": "moeda" }
        ],
        "order": [[2, 'asc'], [9, 'asc']]
    });

    function getPayload() {
        let payload = { table: "tb_ne_itens_flat", filters: {} };
        $('.filtro-dinamico').each(function() {
            let n    = $(this).attr('name');
            let vals = $(this).val();
            if (vals && vals.length > 0) payload.filters[n] = vals;
        });
        return payload;
    }

    function recalcularSistema() {
        if (blockApi) return;
        blockApi = true;
        let payload = getPayload();

        $('#status-sync').html('<i class="bi bi-arrow-repeat spinner-border spinner-border-sm text-primary"></i> Sync...');

        // Atualizar Filtros Cascata
        $.ajax({
            url: 'api_filtros_tabela.php', type: 'POST', contentType: 'application/json',
            data: JSON.stringify(payload),
            success: function(resp) {
                for (let key in resp) {
                    let $select = $('#filtro_' + key);
                    let atuais  = $select.val() || [];
                    $select.empty();
                    $select.append(new Option('▶ SELECIONAR TODOS', 'SELECT_ALL', false, false));
                    $select.append(new Option('▶ LIMPAR TODOS',     'CLEAR_ALL',  false, false));
                    resp[key].forEach(opt => {
                        let text = opt;
                        if (opt && opt !== '-') {
                            if (key.includes('data') || key === 'emissao_ne') {
                                let pp = opt.toString().split('-');
                                if (pp.length === 3) text = pp[2] + '/' + pp[1] + '/' + pp[0];
                            }
                        }
                        $select.append(new Option(text, opt, false, atuais.includes(opt)));
                    });
                    $select.trigger('change.select2');
                }
            }
        });

        // Atualizar Tabela Principal
        $.ajax({
            url: 'api_tabelas.php', type: 'POST', contentType: 'application/json',
            data: JSON.stringify(payload),
            success: function(resp) {
                dtItens.clear();
                dtItens.rows.add(resp.data);
                dtItens.draw();
                $('#status-sync').html('<i class="bi bi-check-circle-fill text-success"></i> Pronto (' + (resp.data ? resp.data.length : 0) + ' itens)');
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
        if (blockApi) return;
        let vals = $(this).val();
        if (vals && vals.includes('SELECT_ALL')) {
            $(this).find('option').prop('selected', true);
            $(this).find('option[value="SELECT_ALL"], option[value="CLEAR_ALL"]').prop('selected', false);
            $(this).trigger('change.select2');
            return;
        }
        if (vals && vals.includes('CLEAR_ALL')) {
            $(this).val(null).trigger('change.select2');
            return;
        }
        recalcularSistema();
    });

    $('#limparTodos').click(function() {
        $('.filtro-dinamico').val(null).trigger('change.select2');
        recalcularSistema();
    });
});
</script>
