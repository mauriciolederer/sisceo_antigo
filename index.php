<?php
require_once 'config/database.php';

$filterCols = [
    'meta' => 'Meta', 
    'gestao' => 'Gestão', 
    'gu' => 'GU', 
    'om' => 'OM', 
    'ug' => 'UG',
    'acao' => 'Ação', 
    'po' => 'Plano Orçamentário', 
    'pi' => 'Plano Interno', 
    'gestor_da_acao' => 'Gestor da Ação',
    'classe_secao' => 'Classe/Seção', 
    'grupo' => 'Grupo', 
    'nd' => 'ND'
];

// Data real do último upload
try {
    $cfg_upload = $pdo->query("SELECT valor FROM tb_configuracoes WHERE chave='ultimo_upload'")->fetchColumn();
    $data_upload = $cfg_upload ? date('d/m/Y H:i', strtotime($cfg_upload)) : 'Nunca atualizado';
} catch(Exception $e) {
    $data_upload = date('d/m/Y');
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<!-- Título e Ações -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-speedometer2 me-2"></i> Visão Geral da Execução Orçamentária
    </h4>
    <div>
        <span class="badge bg-light text-dark border me-2 py-2 px-3 shadow-sm"><i class="bi bi-cloud-arrow-up me-1"></i> Atualizado em: <?php echo $data_upload; ?></span>
    </div>
</div>

<!-- Filtros Globais Responsivos & Independentes -->
<div id="formFiltros" class="card mb-4 border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-header bg-white font-weight-bold d-flex justify-content-between align-items-center" style="border-bottom: 2px solid var(--eb-green-light); color: var(--eb-green-dark);">
        <span><i class="bi bi-funnel-fill me-2"></i> Filtros</span>
        <div>
            <span class="text-muted small me-3" id="status-sync"><i class="bi bi-lightning-fill text-warning"></i> Tempo Real Ativado</span>
            <button type="button" class="btn btn-sm btn-outline-secondary me-2" id="limparTodos"><i class="bi bi-eraser-fill"></i> Limpar Filtros</button>
        </div>
    </div>
    <div class="card-body py-4 px-4 bg-light">
        <div class="row g-3">
            <?php foreach($filterCols as $key => $label): ?>
            <div class="col-xl-2 col-lg-3 col-md-4 col-6">
                <label class="form-label mb-1">
                    <?php echo $label; ?>
                </label>
                <!-- Select2 Mutiple -->
                <select class="form-control filtro-dinamico" name="<?php echo $key; ?>[]" id="filtro_<?php echo $key; ?>" multiple="multiple" style="width: 100%;">
                </select>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ===== BLOCO A: CRÉDITOS DO ANO ===== -->
<h5 class="mb-3 mt-4" style="color: var(--eb-green-dark); font-weight: 700; border-bottom: 2px solid #e0e0e0; padding-bottom: 10px;">Créditos do Ano</h5>
<div class="row g-3 mb-4">
    <div class="col"><div class="kpi-card h-100 kpi-card-gold"><div class="kpi-content"><span class="kpi-title">Recebido (Total)</span><span class="kpi-value">R$ <span id="k_cred_receb">...</span></span><span class="kpi-sub">100%</span><span class="kpi-sub"></span></div><div class="kpi-icon"></div></div></div>
    <div class="col"><div class="kpi-card h-100" style="border-left-color: #8B0000;"><div class="kpi-content"><span class="kpi-title">Disponível</span><span class="kpi-value" style="color:#8B0000;">R$ <span id="k_cred_disp">...</span></span><span class="kpi-sub" id="p_cred_disp">...</span></div><div class="kpi-icon"></div></div></div>
    <div class="col"><div class="kpi-card h-100" style="border-left-color: #2E4A2C;"><div class="kpi-content"><span class="kpi-title">Empenhado</span><span class="kpi-value" style="color:#2E4A2C;">R$ <span id="k_cred_emp">...</span></span><span class="kpi-sub" id="p_cred_emp">...</span></div><div class="kpi-icon"></div></div></div>
    <div class="col"><div class="kpi-card h-100" style="border-left-color: #fd7e14;"><div class="kpi-content"><span class="kpi-title">A Liquidar</span><span class="kpi-value" style="color:#fd7e14;">R$ <span id="k_cred_aliq">...</span></span><span class="kpi-sub" id="p_cred_aliq">...</span></div></div></div>
    <div class="col"><div class="kpi-card h-100" style="border-left-color: #8B4513;"><div class="kpi-content"><span class="kpi-title">Liquidado</span><span class="kpi-value" style="color:#8B4513;">R$ <span id="k_cred_liq">...</span></span><span class="kpi-sub" id="p_cred_liq">...</span></div></div></div>
</div>
<div class="row mb-5">
    <div class="col-md-6"><div class="chart-card"><div class="chart-card-header">Créditos do Ano (Disponível x Empenhado)</div><div id="pCred1" style="height: 250px;"></div></div></div>
    <div class="col-md-6"><div class="chart-card"><div class="chart-card-header">Créditos do Ano (A Liquidar x Liquidado)</div><div id="pCred2" style="height: 250px;"></div></div></div>
</div>

<!-- ===== BLOCO B: RPNP ===== -->
<h5 class="mb-3" style="color: var(--eb-green-dark); font-weight: 700; border-bottom: 2px solid #e0e0e0; padding-bottom: 10px;">Restos a Pagar Não Processados (RPNP)</h5>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="kpi-card h-100 kpi-card-gold"><div class="kpi-content"><span class="kpi-title">Inscrito (Total)</span><span class="kpi-value">R$ <span id="k_rpnp_insc">...</span></span><span class="kpi-sub">100%</span></div></div></div>
    <div class="col-md-3"><div class="kpi-card h-100" style="border-left-color: #8B0000;"><div class="kpi-content"><span class="kpi-title">A Liquidar</span><span class="kpi-value" style="color:#8B0000;">R$ <span id="k_rpnp_aliq">...</span></span><span class="kpi-sub" id="p_rpnp_aliq">...</span></div></div></div>
    <div class="col-md-3"><div class="kpi-card h-100" style="border-left-color: #0d6efd;"><div class="kpi-content"><span class="kpi-title">Liquidado</span><span class="kpi-value text-primary">R$ <span id="k_rpnp_liq">...</span></span><span class="kpi-sub" id="p_rpnp_liq">...</span></div></div></div>
    <div class="col-md-3"><div class="kpi-card h-100" style="border-left-color: #ffc107;"><div class="kpi-content"><span class="kpi-title">Cancelado</span><span class="kpi-value text-warning">R$ <span id="k_rpnp_canc">...</span></span><span class="kpi-sub" id="p_rpnp_canc">...</span></div></div></div>
</div>
<div class="row mb-5">
    <div class="col-md-12"><div class="chart-card"><div class="chart-card-header">RPNP (A Liquidar x Liquidado)</div><div id="pRPNP" style="height: 250px;"></div></div></div>
</div>

<!-- ===== BLOCO C: RPP ===== -->
<h5 class="mb-3" style="color: var(--eb-green-dark); font-weight: 700; border-bottom: 2px solid #e0e0e0; padding-bottom: 10px;">Restos a Pagar Processados (RPP)</h5>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="kpi-card h-100 kpi-card-gold"><div class="kpi-content"><span class="kpi-title">Inscrito (Total)</span><span class="kpi-value">R$ <span id="k_rpp_insc">...</span></span><span class="kpi-sub">100%</span></div></div></div>
    <div class="col-md-3"><div class="kpi-card h-100" style="border-left-color: #8B0000;"><div class="kpi-content"><span class="kpi-title">A Pagar</span><span class="kpi-value" style="color:#8B0000;">R$ <span id="k_rpp_apag">...</span></span><span class="kpi-sub" id="p_rpp_apag">...</span></div></div></div>
    <div class="col-md-3"><div class="kpi-card h-100" style="border-left-color: #0d6efd;"><div class="kpi-content"><span class="kpi-title">Pago</span><span class="kpi-value text-primary">R$ <span id="k_rpp_pago">...</span></span><span class="kpi-sub" id="p_rpp_pago">...</span></div></div></div>
    <div class="col-md-3"><div class="kpi-card h-100" style="border-left-color: #ffc107;"><div class="kpi-content"><span class="kpi-title">Cancelado</span><span class="kpi-value text-warning">R$ <span id="k_rpp_canc">...</span></span><span class="kpi-sub" id="p_rpp_canc">...</span></div></div></div>
</div>
<div class="row mb-5">
    <div class="col-md-12"><div class="chart-card"><div class="chart-card-header">RPP (A Pagar x Pago)</div><div id="pRPP" style="height: 250px;"></div></div></div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    
    // Iniciar Highcharts Módulos Dinâmicos
    const commonPie = {
        chart: { type: 'pie', margin: [0, 0, 0, 0], spacingTop: 20, spacingBottom: 10 },
        title: { align: 'left', style: { fontSize: '12px', fontWeight: 'bold', color: '#2E4A2C' } },
        tooltip: { pointFormat: '<b>R$ {point.y}</b> ({point.percentage:.2f}%)' },
        plotOptions: { pie: { innerSize: '40%', allowPointSelect: true, dataLabels: { enabled: true, format: '{point.name}: {point.percentage:.2f}%', style: { fontSize: '14px' } } } },
        credits: { enabled: false },
        exporting: { enabled: true }
    };
    
    // Objetos Globais dos Graficos
    let chartCred1 = Highcharts.chart('pCred1', Highcharts.merge(commonPie, { title: { text: 'Créditos do Ano (Disponível x Empenhado)' }, colors: ['#8B0000', '#00008B'], series: [{ data: [] }] }));
    let chartCred2 = Highcharts.chart('pCred2', Highcharts.merge(commonPie, { title: { text: 'Créditos do Ano (A Liquidar x Liquidado)' }, colors: ['#8B0000', '#00008B'], series: [{ data: [] }] }));
    let chartRPNP  = Highcharts.chart('pRPNP', Highcharts.merge(commonPie, { title: { text: 'RPNP (A Liquidar x Liquidado)' }, colors: ['#8B0000', '#00008B'], series: [{ data: [] }] }));
    let chartRPP   = Highcharts.chart('pRPP', Highcharts.merge(commonPie, { title: { text: 'RPP (A Pagar x Pago)' }, colors: ['#8B0000', '#00008B'], series: [{ data: [] }] }));

    // Iniciar Select2
    $('.filtro-dinamico').select2({ placeholder: "Selecionar...", width: '100%', allowClear: true });
    
    let blockApi = false;
    
    // Processamento central em tempo real
    function recalcularSistema() {
        if(blockApi) return;
        blockApi = true;
        
        let payload = {};
        $('.filtro-dinamico').each(function() {
            let n = $(this).attr('name').replace('[]','');
            let vals = $(this).val();
            if(vals && vals.length > 0) payload[n] = vals;
        });
        
        $('#status-sync').html('<i class="bi bi-arrow-repeat spinner-border spinner-border-sm text-primary"></i> Sincronizando...');
        
        // 1. Reconstruir a Cascata dos Filtros
        $.ajax({
            url: 'api_filtros.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload),
            success: function(resp) {
                for(let key in resp) {
                    let $select = $('#filtro_'+key);
                    let atuais = $select.val() || [];
                    $select.empty();
                    
                    // Adicionar opções especiais
                    $select.append(new Option('▶ SELECIONAR TODOS', 'SELECT_ALL', false, false));
                    $select.append(new Option('▶ LIMPAR TODOS', 'CLEAR_ALL', false, false));
                    
                    resp[key].forEach(opt => {
                        let selected = atuais.includes(opt) ? 'selected' : '';
                        $select.append(new Option(opt, opt, false, selected !== ''));
                    });
                    $select.trigger('change.select2');
                }
            }
        });
        
        // 2. Atualizar todos os KPIs e Graficos da Tela (API Backend)
        $.ajax({
            url: 'api_dashboard.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload),
            success: function(dash) {
                // Atualizar KPIs via ID
                for(let k in dash.kpis) {
                    $('#k_'+k).text(dash.kpis[k]);
                    $('#p_'+k).text(dash.kpis[k+'_pct']);
                }
                // Atualizar Graficos via setData fluido (nativa Highcharts)
                chartCred1.series[0].setData(dash.charts.pCred1);
                chartCred2.series[0].setData(dash.charts.pCred2);
                chartRPNP.series[0].setData(dash.charts.pRPNP);
                chartRPP.series[0].setData(dash.charts.pRPP);
                
                $('#status-sync').html('<i class="bi bi-check-circle-fill text-success"></i> Sincronizado');
                blockApi = false;
            },
            error: function() {
                $('#status-sync').html('<i class="bi bi-x-circle-fill text-danger"></i> Erro');
                blockApi = false;
            }
        });
    }

    // Tiro inicial do App
    recalcularSistema();
    
    // A cada toque nos comboboxes, a mágica do recálculo ocorre na hora
    $('.filtro-dinamico').on('change', function(e) {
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

    // Botoes Utilitarios
    $('#limparTodos').click(function() { $('.filtro-dinamico').val(null).trigger('change.select2'); recalcularSistema(); });
});
</script>
