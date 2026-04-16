<?php
require_once 'config/database.php';
include 'includes/header.php';
include 'includes/sidebar.php';

$filterCols = [
    'gestao' => 'Gestão', 'gu' => 'GU', 'om' => 'OM', 'ug' => 'UG',
    'acao' => 'Ação', 'po' => 'Plano Orçamentário', 'pi' => 'Plano Interno', 'gestor_da_acao' => 'Gestor da Ação',
    'classe_secao' => 'Classe/Seção', 'grupo' => 'Grupo'
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-graph-up-arrow me-2"></i> Metas
    </h4>
    <button class="btn btn-outline-success btn-sm" id="btn_ver_metas" data-bs-toggle="modal" data-bs-target="#modalTodasMetas">
        <i class="bi bi-table me-1"></i> Ver Todas as Metas
    </button>
</div>

<div id="formFiltros" class="card mb-4 border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-header bg-white font-weight-bold d-flex justify-content-between align-items-center" style="border-bottom: 2px solid var(--eb-green-light); color: var(--eb-green-dark);">
        <span><i class="bi bi-funnel-fill me-2"></i> Filtros</span>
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

<ul class="nav nav-pills mb-4" id="abaMetas" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active" id="tab-creditos" data-bs-toggle="pill" data-bs-target="#box-creditos" type="button" role="tab" style="font-weight: 600;">Créditos do Ano</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="tab-rpnp" data-bs-toggle="pill" data-bs-target="#box-rpnp" type="button" role="tab" style="font-weight: 600;">RPNP</button>
  </li>
</ul>

<div class="tab-content" id="abaMetasContent">
  <!-- ABA CRÉDITOS DO ANO -->
  <div class="tab-pane fade show active" id="box-creditos" role="tabpanel">
     <div id="c_loading_cred" class="text-center text-muted mb-4" style="display:none;"><div class="spinner-border text-success"></div> Processando algoritmos dimensionais de Créditos...</div>
     <div id="container-charts-creditos" class="row"></div>
  </div>

  <!-- ABA RPNP -->
  <div class="tab-pane fade" id="box-rpnp" role="tabpanel">
     <div id="c_loading_rpnp" class="text-center text-muted mb-4" style="display:none;"><div class="spinner-border text-success"></div> Processando algoritmos dimensionais de RPNP...</div>
     <div id="container-charts-rpnp" class="row"></div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- Modal: Todas as Metas -->
<div class="modal fade" id="modalTodasMetas" tabindex="-1" aria-labelledby="modalMetasLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content border-0 shadow">
      <div class="modal-header text-white" style="background-color: var(--eb-green-dark);">
        <h5 class="modal-title" id="modalMetasLabel"><i class="bi bi-table me-2"></i> Cronograma de Metas — Todos os Marcos</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body p-0" id="modalMetasBody">
        <div class="text-center py-5"><div class="spinner-border text-success"></div> Carregando...</div>
      </div>
      <div class="modal-footer bg-light">
        <span class="text-muted small me-auto"><i class="bi bi-info-circle"></i> As metas são configuradas na área de Administração &rsaquo; Gestão de Metas.</span>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>


<script>
document.addEventListener("DOMContentLoaded", function () {
    $('.filtro-dinamico').select2({ placeholder: "Selecionar...", width: '100%', allowClear: true });
    
    let blockApi = false;
    let currentAba = 'creditos_ano';

    $('#tab-creditos').on('shown.bs.tab', function(e) { currentAba = 'creditos_ano'; renderizarAbaConfig(); });
    $('#tab-rpnp').on('shown.bs.tab', function(e) { currentAba = 'rpnp'; renderizarAbaConfig(); });

    function recalcularFiltrosDOM() {
        if(blockApi) return;
        blockApi = true;
        let payload = { table: currentAba === 'rpnp' ? 'tb_rpnp' : 'tb_creditos_ano', filters: {} };
        $('.filtro-dinamico').each(function() { let n = $(this).attr('name'); let vals = $(this).val(); if(vals && vals.length > 0) payload.filters[n] = vals; });
        
        $('#status-sync').html('<i class="bi bi-arrow-repeat spinner-border spinner-border-sm text-primary"></i> Sync...');
        
        // Sincronizar UI de Filtros via Engine Standalone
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
                        if(opt !== 'Sem meta' && opt !== '-') { if (key.includes('emissao') || key.includes('data')) { let pp = opt.toString().split('-'); if(pp.length === 3) text = pp[2]+'/'+pp[1]+'/'+pp[0]; } else if (key === 'valor' || key.includes('saldo') || key.includes('total')) { text = 'R$ ' + parseFloat(opt).toLocaleString('pt-BR', {minimumFractionDigits:2}); } }
                        $select.append(new Option(text, opt, false, atuais.includes(opt)));
                    });
                    $select.trigger('change.select2');
                }
                blockApi = false;
                renderizarAbaConfig();
            },
            error: function() { blockApi = false; }
        });
    }

    // Engine Mestre de Gráficos de Combinação
    function renderizarAbaConfig() {
        let payload = { aba: currentAba, filters: {} };
        $('.filtro-dinamico').each(function() { let n = $(this).attr('name'); let vals = $(this).val(); if(vals && vals.length > 0) payload.filters[n] = vals; });
        
        let targetDiv = currentAba === 'creditos_ano' ? '#container-charts-creditos' : '#container-charts-rpnp';
        let loader = currentAba === 'creditos_ano' ? '#c_loading_cred' : '#c_loading_rpnp';
        
        $(loader).show(); $(targetDiv).empty();
        
        $.ajax({
            url: 'api_metas.php', type: 'POST', contentType: 'application/json', data: JSON.stringify(payload),
            success: function(res) {
                if (res.error) {
                    $(loader).hide();
                    $(targetDiv).html('<div class="col-12 text-center text-danger py-4"><i class="bi bi-exclamation-triangle-fill me-2"></i> Erro na API: ' + res.error + '</div>');
                    $('#status-sync').html('<i class="bi bi-x-circle-fill text-danger"></i> Erro na Sincronização');
                    return;
                }
                
                let d = res.data || {};
                let t = res.targets || {};
                let pIdx = res.timeline.past_idx;
                let nIdx = res.timeline.next_idx;
                let labels = res.timeline.labels || [];
                let dates = res.timeline.dates; // datas brutas MM-DD
                
                // Helper: dado o array de marcos de um grupo, retorna o alvo
                // cujo date_limite é o mais próximo (passado e futuro) de hoje
                function getTargetsForGroup(metaInfo) {
                    const today = new Date();
                    const year = today.getFullYear();
                    
                    // Converter cada marco para Date real
                    const sorted = metaInfo.map(m => {
                        const [mm, dd] = m.date.split('-');
                        return { ...m, ts: new Date(year, parseInt(mm)-1, parseInt(dd)) };
                    }).sort((a, b) => a.ts - b.ts);
                    
                    let past = null, pastLabel = 'Início', pastTs = null;
                    let next = sorted[0], nextLabel = labels[0] || '';
                    
                    for (let i = 0; i < sorted.length; i++) {
                        if (sorted[i].ts <= today) {
                            past = sorted[i]; pastTs = i;
                            // label: achar na timeline global
                            const di = dates ? dates.indexOf(sorted[i].date) : -1;
                            pastLabel = (di >= 0 && labels[di]) ? labels[di] : sorted[i].date;
                            next = (i + 1 < sorted.length) ? sorted[i + 1] : sorted[i];
                            const ni = dates ? dates.indexOf(next.date) : -1;
                            nextLabel = (ni >= 0 && labels[ni]) ? labels[ni] : next.date;
                        } else {
                            if (!past) {
                                next = sorted[i];
                                const ni = dates ? dates.indexOf(next.date) : -1;
                                nextLabel = (ni >= 0 && labels[ni]) ? labels[ni] : next.date;
                            }
                            break;
                        }
                    }
                    return { past, next, pastLabel, nextLabel };
                }
                
                const grupos = Object.keys(d);
                if (grupos.length === 0) {
                    $(targetDiv).html('<div class="col-12 text-center text-muted py-5"><i class="bi bi-info-circle me-2"></i> Nenhum dado encontrado para os filtros selecionados.</div>');
                } else {
                    grupos.forEach(grupo => {
                        if(!t[grupo] || d[grupo].length === 0) return;
                        
                        const metaInfo = t[grupo];
                        const { past, next, pastLabel, nextLabel } = getTargetsForGroup(metaInfo);
                        
                        const tgEmpCred_p  = past ? past.emp_cred  : 0;
                        const tgEmpCred_n  = next ? next.emp_cred  : 100;
                        const tgLiqCred_p  = past ? past.liq_cred  : 0;
                        const tgLiqCred_n  = next ? next.liq_cred  : 100;
                        const tgLiqRpnp_p  = past ? past.liq_rpnp  : 0;
                        const tgLiqRpnp_n  = next ? next.liq_rpnp  : 100;
                        const nomeT_p = pastLabel;
                        const nomeT_n = nextLabel;
                        const hasPast = past !== null;
                        
                        let domId_1 = `cht_${currentAba}_grp_${grupo.replace(/\s/g,'')}_1`;
                        let domId_2 = `cht_${currentAba}_grp_${grupo.replace(/\s/g,'')}_2`;

                        // Lógica para Créditos do Ano (2 Charts por grupo: Empenho e Liquidação)
                        if (currentAba === 'creditos_ano') {
                            $(targetDiv).append(`
                                <div class="col-12 mb-4">
                                    <h5 class="fw-bold text-success border-bottom pb-2"><i class="bi bi-tag-fill me-2"></i> ${grupo}</h5>
                                </div>
                                <div class="col-xl-6 col-lg-12 mb-4"><div class="card shadow-sm"><div class="card-body" id="${domId_1}"></div></div></div>
                                <div class="col-xl-6 col-lg-12 mb-4"><div class="card shadow-sm"><div class="card-body" id="${domId_2}"></div></div></div>
                            `);
                            
                            montarGraficoCombo(domId_1, grupo + ' - Empenho (%)', d[grupo], 'pct_emp', tgEmpCred_p, tgEmpCred_n, nomeT_p, nomeT_n, hasPast);
                            montarGraficoCombo(domId_2, grupo + ' - Liquidação (%)', d[grupo], 'pct_liq', tgLiqCred_p, tgLiqCred_n, nomeT_p, nomeT_n, hasPast);
                        } 
                        // Lógica para RPNP (1 Chart por grupo: Liquidação)
                        else {
                            $(targetDiv).append(`
                                <div class="col-12 mb-4">
                                    <h5 class="fw-bold text-success border-bottom pb-2"><i class="bi bi-tag-fill me-2"></i> ${grupo}</h5>
                                </div>
                                <div class="col-xl-12 mb-4"><div class="card shadow-sm"><div class="card-body" id="${domId_2}"></div></div></div>
                            `);
                            montarGraficoCombo(domId_2, grupo + ' - Liquidação RPNP (%)', d[grupo], 'pct_liq', tgLiqRpnp_p, tgLiqRpnp_n, nomeT_p, nomeT_n, hasPast);
                        }
                    });
                }
                
                $(loader).hide();
                $('#status-sync').html('<i class="bi bi-check-circle-fill text-success"></i> Gráficos Rendenizados'); 
            },
            error: function(xhr) {
                $(loader).hide();
                $(targetDiv).html('<div class="col-12 text-center text-danger py-4"><i class="bi bi-exclamation-triangle-fill me-2"></i> Erro de conexão com o servidor.</div>');
                $('#status-sync').html('<i class="bi bi-x-circle-fill text-danger"></i> Erro de Rede');
            }
        });
    }

    function montarGraficoCombo(domId, titulo, dataArray, paramMetric, pTg, nTg, lblPast, lblNext, hasPast) {
        let arr = [...dataArray];
        arr.sort((a,b) => b[paramMetric] - a[paramMetric]); // ordem decrescente obrigatoria do param Y
        
        let cats = arr.map(a => a.om);
        let seris = arr.map(a => {
            let v = a[paramMetric];
            let c = '#dc3545'; // padrao red
            if (!hasPast) { // Trimestre Inicial (Jan-Mar)
                c = (v >= nTg) ? '#0d6efd' : '#ffc107';
            } else {
                if (v < pTg) c = '#dc3545';
                else if (v >= pTg && v < nTg) c = '#ffc107';
                else c = '#0d6efd';
            }
            return { y: v, color: c, name: a.om };
        });
        
        let maxScale = 100;
        let pLines = [];
        
        if (hasPast) {
            pLines.push({ value: pTg, color: '#0d6efd', dashStyle: 'dash', width: 2, label: { text: lblPast + ' ('+pTg+'%)', align: 'right', style: { color: '#0b2463', backgroundColor: '#e7f1ff', padding: '3px 6px', borderRadius: '4px', fontWeight: 'bold', fontSize: '11px' } }, zIndex: 4 });
        }
        pLines.push({ value: nTg, color: '#dc3545', dashStyle: 'dash', width: 2, label: { text: lblNext + ' ('+nTg+'%)', align: 'right', style: { color: '#7a0b16', backgroundColor: '#ffe0e0', padding: '3px 6px', borderRadius: '4px', fontWeight: 'bold', fontSize: '11px' } }, zIndex: 4 });
        
        Highcharts.chart(domId, {
            chart: {
                type: 'column',
                marginBottom: 100,
                style: { fontFamily: 'sans-serif' }
            },
            title: { text: titulo, style: { fontWeight: 'bold' } },
            xAxis: {
                categories: cats,
                labels: {
                    rotation: -45,
                    align: 'right',
                    step: 1,
                    style: { fontSize: '12px', fontWeight: '700', color: '#2d3436' }
                }
            },
            yAxis: {
                title: { text: '%' },
                max: maxScale,
                plotLines: pLines
            },
            legend: { enabled: false },
            tooltip: { pointFormat: '{point.name}: <b>{point.y:.2f}%</b>' },
            plotOptions: {
                column: {
                    dataLabels: { enabled: true, format: '{point.y:.2f}%' }
                }
            },
            series: [{
                name: 'OM',
                data: seris
            }],
            credits: { enabled: false }
        });
    }

    recalcularFiltrosDOM(); // trigger init
    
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
        recalcularFiltrosDOM(); 
    });
    $('#limparTodos').click(function() { $('.filtro-dinamico').val(null).trigger('change.select2'); recalcularFiltrosDOM(); });

    // -------------------------------------------------------
    // Modal: Ver Todas as Metas
    // -------------------------------------------------------
    const monthsPt = {'01':'JAN','02':'FEV','03':'MAR','04':'ABR','05':'MAI','06':'JUN','07':'JUL','08':'AGO','09':'SET','10':'OUT','11':'NOV','12':'DEZ'};
    function fmtMetaDate(d) {
        const p = d.split('-');
        return p[1] + '/' + (monthsPt[p[0]] || p[0]);
    }
    function pctBadge(v) {
        const n = Math.round(parseFloat(v));
        return `${n}%`;
    }

    let metasLoaded = false;
    $('#modalTodasMetas').on('show.bs.modal', function() {
        if (metasLoaded) return;
        $('#modalMetasBody').html('<div class="text-center py-5"><div class="spinner-border text-success"></div> Carregando...</div>');
        $.get('api_admin.php', { type: 'meta_list' }, function(res) {
            if (!res.success || !res.data.length) {
                $('#modalMetasBody').html('<div class="text-center text-muted py-5">Nenhuma meta cadastrada.</div>');
                return;
            }
            const grupos = {};
            res.data.forEach(r => {
                if (!grupos[r.meta_grupo]) grupos[r.meta_grupo] = [];
                grupos[r.meta_grupo].push(r);
            });

            let html = '';
            const today = new Date();
            const customOrder = ['Discricionária', 'Alimentação', 'Suprimento de Fardamento', 'Fiscalização de Produtos Controlados', 'Movimentação', 'Saúde', 'Engenharia', 'PEE'];
            Object.keys(grupos).sort((a, b) => {
                let idxA = customOrder.indexOf(a);
                let idxB = customOrder.indexOf(b);
                if (idxA === -1) idxA = 999;
                if (idxB === -1) idxB = 999;
                return idxA - idxB || a.localeCompare(b);
            }).forEach(grupo => {
                html += `<div style="border-left: 4px solid var(--eb-green); background:#f9fafb;" class="px-4 py-2 mb-0">
                            <strong class="text-success"><i class="bi bi-bullseye me-1"></i>${grupo}</strong>
                         </div>
                         <div class="table-responsive mb-0">
                           <table class="table table-sm table-hover align-middle mb-0" style="font-size:0.875rem;">
                             <thead class="table-light">
                               <tr>
                                 <th>Data Limite</th>
                                 <th class="text-center">% Emp. Cred</th>
                                 <th class="text-center">% Liq. Cred</th>
                                 <th class="text-center">% Liq. RPNP</th>
                               </tr>
                             </thead>
                             <tbody>`;

                grupos[grupo].forEach(r => {
                    const [mm, dd] = r.data_limite.split('-');
                    const dt = new Date(today.getFullYear(), parseInt(mm)-1, parseInt(dd));
                    const isPast = dt <= today;
                    html += `<tr class="${isPast ? 'text-muted' : ''}">
                                <td><i class="bi bi-calendar3 me-1 text-muted"></i><strong>${fmtMetaDate(r.data_limite)}</strong></td>
                                <td class="text-center">${pctBadge(r.emp_cred)}</td>
                                <td class="text-center">${pctBadge(r.liq_cred)}</td>
                                <td class="text-center">${pctBadge(r.liq_rpnp)}</td>
                             </tr>`;
                });
                html += `    </tbody></table></div><hr class="my-0">`;
            });

            $('#modalMetasBody').html(html);
            metasLoaded = true;
        }, 'json');
    });

});
</script>

