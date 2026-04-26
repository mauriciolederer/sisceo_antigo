<?php
require_once 'config/database.php';
include 'includes/header.php';
include 'includes/sidebar.php';

$filterCols = [
    'meta' => 'Meta', 'gestao' => 'Gestão', 'gu' => 'GU', 'om' => 'OM', 'ug' => 'UG',
    'acao' => 'Ação', 'po' => 'Plano Orçamentário', 'pi' => 'Plano Interno', 'gestor_da_acao' => 'Gestor da Ação',
    'classe_secao' => 'Classe/Seção', 'grupo' => 'Grupo', 'nd' => 'ND'
];

$groupOptions = [
    'nome_da_meta' => 'Metas',
    'gestao' => 'Gestão',    
    'po_acao' => 'Ações Setoriais',
    'pi' => 'Planos Internos (PI)',
    'classe_secao' => 'Classes/Seções',
    'grupo' => 'Grupos',
    'gu' => 'Grandes Unidades (GU)',
    'om' => 'Organizações Militares (OM)'
];

$viewOptions = [
    'tb_creditos_ano' => 'Créditos do Ano (Corrente)',
    'tb_rpnp' => 'Restos a Pagar Não Processados (RPNP)',
    'tb_rpp' => 'Restos a Pagar Processados (RPP)'
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-file-earmark-bar-graph-fill me-2"></i> Relatórios Customizados (Parâmetros Variáveis)
    </h4>
</div>

<!-- Painel de Parâmetros -->
<div class="card mb-4 border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-header bg-white font-weight-bold d-flex justify-content-between align-items-center" style="border-bottom: 2px solid var(--eb-green-light); color: var(--eb-green-dark);">
        <span><i class="bi bi-gear-fill me-2"></i> Configuração do Relatório</span>
        <button type="button" class="btn btn-lg btn-success shadow-sm px-4 py-2 fw-bold" id="btnGerarRelatorio" style="font-size:1rem;"><i class="bi bi-play-fill"></i> Gerar Relatório</button>
    </div>
    <div class="card-body bg-light">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-bold">1. Base de Dados</label>
                <select id="selView" class="form-select select2-basic">
                    <option value="" selected disabled>Selecionar...</option>
                    <?php foreach($viewOptions as $val => $lab): ?>
                        <option value="<?php echo $val; ?>"><?php echo $lab; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">2. Agrupar Por</label>
                <select id="selGroup" class="form-select select2-basic">
                    <option value="" selected disabled>Selecionar...</option>
                    <?php foreach($groupOptions as $val => $lab): ?>
                        <option value="<?php echo $val; ?>"><?php echo $lab; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">3. Parâmetros (Medidas)</label>
                <select id="selMeasures" class="form-control filtro-dinamico" multiple="multiple" style="width: 100%;">
                    <!-- Dinâmico via JS -->
                </select>
            </div>
        </div>

        <hr class="my-3">

        <div class="row g-3 mb-3">
            <div class="col-12 mb-1">
                <span class="text-muted small fw-bold text-uppercase"><i class="bi bi-tag"></i> Colunas de Identificação (Opcional)</span>
            </div>
            <div class="col-md-6">
                <select id="selExtraCols" class="form-control filtro-dinamico" multiple="multiple" style="width: 100%;">
                    <?php foreach($filterCols as $val => $lab): ?>
                        <option value="<?php echo $val; ?>"><?php echo $lab; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <hr class="my-3">

        <div class="row g-3">
            <div class="col-12 mb-2">
                <span class="text-muted small fw-bold text-uppercase"><i class="bi bi-funnel"></i> Filtros Opcionais</span>
            </div>
            <?php foreach($filterCols as $key => $label): ?>
            <div class="col-xl-2 col-lg-3 col-md-4 col-6">
                <label class="form-label mb-1"><?php echo $label; ?></label>
                <select class="form-control filtro-dinamico" name="<?php echo $key; ?>" id="filtro_<?php echo $key; ?>" multiple="multiple" style="width: 100%;"></select>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Resultado -->
<style>
    /* Ajustes DataTables para mesma linha */
    .dataTables_length { margin: 0 !important; }
    .dataTables_filter { margin: 0 !important; }
    .dt-buttons { margin: 0 !important; }
    div.dataTables_wrapper div.dataTables_filter input { width: 250px; display: inline-block; margin-left: 0.5em; }
</style>

<div class="card border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-body">
        <div id="reportEmpty" class="text-center py-5 text-muted">
            <i class="bi bi-file-earmark-spreadsheet-fill fs-1 d-block mb-3 opacity-25"></i>
            Selecione os parâmetros acima e clique em "Gerar Relatório"
        </div>
        
        <div id="reportResult" style="display:none;">
            <!-- Gráfico de Barras -->
            <div id="reportChart" class="mb-4 shadow-sm border" style="height: 400px; border-radius: 8px; background: #fff;"></div>

            <div class="table-responsive">
                <table id="tblRelatorio" class="table table-hover table-bordered table-striped align-middle" style="width:100%;">
                    <thead class="table-light">
                        <tr id="tblHeader">
                            <!-- Dinâmico -->
                        </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot class="table-light fw-bold">
                        <tr id="tblFooter">
                            <!-- Dinâmico -->
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    $('.select2-basic').select2({ placeholder: "Selecionar...", width: '100%', allowClear: true });
    $('.filtro-dinamico').select2({ placeholder: "Selecionar...", width: '100%', allowClear: true });
    
    let blockApi = false;
    let dtRelatorio = null;

    function renderMoney(v, type) { if(type === 'display') { return 'R$ ' + parseFloat(v||0).toLocaleString('pt-BR', {minimumFractionDigits: 2}); } return parseFloat(v||0); }

    const measuresDict = {
        'tb_creditos_ano': [
            { id: 'disponivel', text: 'DISPONÍVEL' },
            { id: 'empenhado', text: 'EMPENHADO' },
            { id: 'a_liquidar', text: 'A LIQUIDAR' },
            { id: 'liquidado', text: 'LIQUIDADO' },
            { id: 'total', text: 'TOTAL RECEBIDO' }
        ],
        'tb_rpnp': [
            { id: 'a_liquidar', text: 'A LIQUIDAR RPNP' },
            { id: 'liquidado', text: 'LIQUIDADO RPNP' },
            { id: 'cancelado', text: 'CANCELADO RPNP' },
            { id: 'total', text: 'TOTAL INSCRITO' }
        ],
        'tb_rpp': [
            { id: 'a_pagar', text: 'A PAGAR RPP' },
            { id: 'pago', text: 'PAGO RPP' },
            { id: 'cancelado', text: 'CANCELADO RPP' },
            { id: 'total', text: 'TOTAL INSCRITO' }
        ]
    };

    function updateMeasures() {
        let view = $('#selView').val();
        let $m = $('#selMeasures');
        $m.empty();
        if(view && measuresDict[view]) {
            measuresDict[view].forEach(m => {
                $m.append(new Option(m.text, m.id, true, true));
            });
        }
        $m.trigger('change.select2');
    }

    function recalcularFiltros() {
        if(blockApi) return;
        let view = $('#selView').val();
        if(!view) return;

        blockApi = true;
        let payload = { table: view, filters: {} };
        $('.filtro-dinamico').each(function() { 
            let n = $(this).attr('name'); 
            if(!n) return; // pular medidas
            let vals = $(this).val(); 
            if(vals && vals.length > 0) payload.filters[n] = vals; 
        });
        
        $.ajax({
            url: 'api_filtros_tabela.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload),
            success: function(resp) {
                for(let key in resp) {
                    let $select = $('#filtro_'+key); let atuais = $select.val() || []; $select.empty();
                    $select.append(new Option('▶ SELECIONAR TODOS', 'SELECT_ALL', false, false));
                    $select.append(new Option('▶ LIMPAR TODOS', 'CLEAR_ALL', false, false));
                    resp[key].forEach(opt => {
                        $select.append(new Option(opt, opt, false, atuais.includes(opt)));
                    });
                    $select.trigger('change.select2');
                }
                blockApi = false;
            },
            error: function() {
                blockApi = false;
                console.error("Erro ao carregar filtros dinâmicos.");
            }
        });
    }

    $('#selView').on('change', function() {
        $('#selGroup').val('').trigger('change'); // Limpar agrupamento ao trocar base
        updateMeasures();
        recalcularFiltros();
    });
    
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
        recalcularFiltros();
    });

    $('#btnGerarRelatorio').click(function() {
        let view = $('#selView').val();
        if(!view) { alert('Por favor, selecione a Base de Dados (Passo 1).'); return; }

        let group = $('#selGroup').val();
        if(!group) { alert('Por favor, selecione uma dimensão para agrupar (Passo 2).'); return; }
        
        let measures = $('#selMeasures').val();
        if(!measures || measures.length === 0) { alert('Por favor, selecione ao menos um parâmetro (Passo 3).'); return; }

        let extraCols = $('#selExtraCols').val() || [];

        let basePayload = {
            view: view,
            group: group,
            measures: measures,
            filters: {}
        };
        $('.filtro-dinamico').each(function() {
            let n = $(this).attr('name');
            if(!n) return;
            let vals = $(this).val();
            if(vals && vals.length > 0) basePayload.filters[n] = vals;
        });

        let chartPayload = jQuery.extend(true, {}, basePayload);
        let tablePayload = jQuery.extend(true, {}, basePayload, { extraCols: extraCols });

        $('#reportEmpty').hide();
        $('#reportResult').hide();

        $.when($.ajax({ url: 'api_relatorios.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(chartPayload) }),
               $.ajax({ url: 'api_relatorios.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(tablePayload) }))
         .done(function(chartResp, tableResp) {
            let chartData = chartResp[0];
            let tableData = tableResp[0];

            if(chartData.error || tableData.error) { alert("Erro no backend: " + (chartData.error || tableData.error)); return; }

            try {
                if($.fn.dataTable.isDataTable('#tblRelatorio')) {
                    $('#tblRelatorio').DataTable().destroy();
                } else if(dtRelatorio) {
                    try { dtRelatorio.destroy(); } catch(e) {}
                }
                dtRelatorio = null;
                $('#tblHeader').empty();
                $('#tblFooter').empty();

                // Construir Header
                let headerHtml = '';
                tableData.identColumns.forEach(ic => { headerHtml += '<th>'+ic.label+'</th>'; });
                tableData.columns.forEach(c => { headerHtml += '<th>'+c.label+'</th>'; });
                $('#tblHeader').html(headerHtml);

                // Configurar Datatable
                let columnsArr = [];
                tableData.identColumns.forEach(ic => { columnsArr.push({ data: ic.key }); });
                tableData.columns.forEach(c => {
                    columnsArr.push({
                        data: c.key,
                        render: (v, type) => renderMoney(v, type)
                    });
                });

                dtRelatorio = $('#tblRelatorio').DataTable({
                    "data": tableData.data,
                    "columns": columnsArr,
                    "language": { "url": "assets/plugins/datatables/pt-BR.json" },
                    "dom": '<"row mb-3"<"col-md-6"l><"col-md-6 d-flex justify-content-end"fB>>rt<"row mt-3"<"col-md-6"i><"col-md-6 text-end"p>>',
                    "buttons": [{ extend: 'excelHtml5', text: '<i class="bi bi-file-earmark-spreadsheet"></i> Exportar XLSX', className: 'btn btn-success btn-sm ms-2', exportOptions: { orthogonal: 'export', format: { body: function(d,r,c,n) { if(typeof d==='number') return d; if(typeof d==='string' && d.trim()!==''){ if(d.match(/^\d{2}\/\d{2}\/\d{4}$/)) return d; if(d.indexOf('R$')===-1) return '\u200C'+d; } return d; } } } }]
                });

                // Footer Totais
                let footerHtml = '';
                for(let i=0; i<tableData.identColumns.length; i++) {
                    footerHtml += '<td>'+(i===0 ? 'TOTAIS' : '')+'</td>';
                }
                tableData.columns.forEach(c => { footerHtml += '<td class="text-end">'+renderMoney(tableData.totals[c.key], 'display')+'</td>'; });
                $('#tblFooter').html(footerHtml);
            } catch(e) {
                console.error('Erro ao montar tabela:', e);
            }

            // Renderizar Gráfico com dados SEM extraCols
            renderChart(chartData);

            $('#reportResult').fadeIn();
        })
        .fail(function() {
            alert("Erro crítico ao gerar relatório. Verifique a conexão.");
        });
    });

    function renderChart(resp) {
        if(!resp.data || resp.data.length === 0) {
            $('#reportChart').hide();
            return;
        }
        $('#reportChart').show();

        let categories = resp.data.map(d => d.label);
        let series = resp.columns.map(c => {
            return {
                name: c.label,
                data: resp.data.map(d => parseFloat(d[c.key] || 0))
            };
        });

        Highcharts.chart('reportChart', {
            chart: { type: 'column', backgroundColor: 'transparent' },
            title: { text: 'Gráfico dos Dados', style: { fontWeight: 'bold', color: '#2E4A2C' } },
            xAxis: { categories: categories, crosshair: true },
            yAxis: { title: { text: 'Valores (R$)' } },
            tooltip: {
                headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
                pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                    '<td style="padding:0"><b>R$ {point.y:,.2f}</b></td></tr>',
                footerFormat: '</table>',
                shared: true,
                useHTML: true
            },
            plotOptions: {
                column: { pointPadding: 0.2, borderWidth: 0, dataLabels: { enabled: true, format: '{point.y:,.0f}', style: { fontSize: '9px' } } }
            },
            series: series,
            credits: { enabled: false },
            exporting: { enabled: true }
        });
    }
});
</script>
