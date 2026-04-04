<?php
require_once 'config/database.php';
include 'includes/header.php';
include 'includes/sidebar.php';

$filterCols = [
    'meta' => 'Meta', 'gestao' => 'Gestão', 'gu' => 'GU', 'om' => 'OM', 'ug' => 'UG',
    'acao' => 'Ação', 'po' => 'PO', 'pi' => 'PI', 'gestor_da_acao' => 'Gestor da Ação',
    'classe_secao' => 'Classe/Seção', 'grupo' => 'Grupo'
];

$groupOptions = [
    'gu' => 'Grandes Unidades (GU)',
    'om' => 'Organizações Militares (OM)',
    'gestao' => 'Gestão',
    'po_acao' => 'Ações Setoriais',
    'pi' => 'Planos Internos (PI)',
    'nome_da_meta' => 'Metas do Comandante',
    'classe_secao' => 'Classes/Seções'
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
        <button type="button" class="btn btn-sm btn-eb" id="btnGerarRelatorio"><i class="bi bi-play-fill"></i> Gerar Relatório</button>
    </div>
    <div class="card-body bg-light">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">1. Base de Dados</label>
                <select id="selView" class="form-select select2-basic">
                    <option value="" selected disabled>Selecionar...</option>
                    <?php foreach($viewOptions as $val => $lab): ?>
                        <option value="<?php echo $val; ?>"><?php echo $lab; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">2. Agrupar Por</label>
                <select id="selGroup" class="form-select select2-basic">
                    <option value="" selected disabled>Selecionar...</option>
                    <?php foreach($groupOptions as $val => $lab): ?>
                        <option value="<?php echo $val; ?>"><?php echo $lab; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">3. Parâmetros (Medidas)</label>
                <select id="selMeasures" class="form-control filtro-dinamico" multiple="multiple" style="width: 100%;">
                    <!-- Dinâmico via JS -->
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">4. Colunas de Identificação</label>
                <select id="selExtraCols" class="form-control filtro-dinamico" multiple="multiple" style="width: 100%;">
                    <?php foreach($filterCols as $val => $lab): ?>
                        <option value="<?php echo $val; ?>"><?php echo $lab; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">5. Ordenação</label>
                <select id="selOrder" class="form-select select2-basic">
                    <option value="" selected disabled>Selecionar...</option>
                    <option value="label ASC">Ordem Alfabética</option>
                    <option value="total DESC">Maior Valor Total</option>
                    <option value="total ASC">Menor Valor Total</option>
                </select>
            </div>
        </div>
        
        <hr class="my-4">
        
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
    .dt-controls-row { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 1rem; gap: 10px; }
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

        let order = $('#selOrder').val();
        if(!order) { alert('Por favor, selecione a Ordenação (Passo 5).'); return; }

        let extraCols = $('#selExtraCols').val() || [];

        let payload = {
            view: view,
            group: group,
            measures: measures,
            extraCols: extraCols,
            order: order,
            filters: {}
        };
        $('.filtro-dinamico').each(function() { 
            let n = $(this).attr('name'); 
            if(!n) return;
            let vals = $(this).val(); 
            if(vals && vals.length > 0) payload.filters[n] = vals; 
        });

        $('#reportEmpty').hide();
        $('#reportResult').hide();
        
        $.ajax({
            url: 'api_relatorios.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload),
            success: function(resp) {
                if(resp.error) { alert("Erro no backend: " + resp.error); return; }
                if(dtRelatorio) { dtRelatorio.destroy(); $('#tblHeader').empty(); $('#tblFooter').empty(); }
                
                // Construir Header
                let headerHtml = '';
                resp.identColumns.forEach(ic => { headerHtml += '<th>'+ic.label+'</th>'; });
                resp.columns.forEach(c => { headerHtml += '<th>'+c.label+'</th>'; });
                $('#tblHeader').html(headerHtml);

                // Configurar Datatable
                let columnsArr = [];
                resp.identColumns.forEach(ic => { columnsArr.push({ data: ic.key }); });
                resp.columns.forEach(c => { 
                    columnsArr.push({ 
                        data: c.key, 
                        render: (v, type) => renderMoney(v, type)
                    }); 
                });

                dtRelatorio = $('#tblRelatorio').DataTable({
                    "data": resp.data,
                    "columns": columnsArr,
                    "language": { "url": "assets/plugins/datatables/pt-BR.json" },
                    "dom": '<"dt-controls-row"lBf>rtip',
                    "buttons": [{ extend: 'excelHtml5', text: '<i class="bi bi-file-earmark-spreadsheet"></i> Exportar XLSX', className: 'btn btn-success btn-sm', exportOptions: { orthogonal: 'export', format: { body: function(d,r,c,n) { if(typeof d==='number') return d; if(typeof d==='string' && d.trim()!==''){ if(d.match(/^\d{2}\/\d{2}\/\d{4}$/)) return d; if(d.indexOf('R$')===-1) return '\u200C'+d; } return d; } } } }]
                });

                // Footer Totais
                let footerHtml = '';
                for(let i=0; i<resp.identColumns.length; i++) {
                    footerHtml += '<td>'+(i===0 ? 'TOTAIS' : '')+'</td>';
                }
                resp.columns.forEach(c => { footerHtml += '<td>'+renderMoney(resp.totals[c.key])+'</td>'; });
                $('#tblFooter').html(footerHtml);

                // Renderizar Gráfico
                renderChart(resp);

                $('#reportResult').fadeIn();
            },
            error: function() {
                alert("Erro crítico ao gerar relatório. Verifique a conexão.");
            }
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
            title: { text: 'Visualização dos Dados Agrupados', style: { fontWeight: 'bold', color: '#2E4A2C' } },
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
