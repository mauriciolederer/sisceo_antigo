<?php
require_once 'auth.php';
Auth::requireAdmin();
require_once 'includes/header.php';
?>
<?php include 'includes/sidebar.php'; ?>

<!-- Cabeçalho -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-cloud-arrow-up-fill me-2"></i> Módulo de Importação
    </h4>
</div>

<!-- Card Orientação -->
<div class="card mb-4 border-0 shadow-sm" style="border-radius: 8px; border-left: 5px solid var(--eb-gold) !important;">
    <div class="card-body bg-white p-4">
        <h5 style="color: var(--eb-green-dark); font-weight: 700;">Instruções para Carga da Dados</h5>
        <p class="text-muted mb-2">Selecione os arquivos Excel com os dados da execução orçamentária (formato <strong>.xlsx</strong>) para sincronizar com o Banco de Dados.</p>
        <div class="alert alert-info py-2 mb-4 d-flex align-items-center" role="alert" style="font-size: 0.9rem;">
            <i class="bi bi-info-circle-fill flex-shrink-0 me-2 text-dark"></i>
            <div>
                <strong>Dois arquivos necessários:</strong><br>
                1) <strong>Arquivo Principal</strong> - contém as planilhas: nc, creditos_ano, rpnp, rpp, saldos_a_liquidar<br>
                2) <strong>Arquivo NE</strong> - contém a planilha: ne_com_itens
            </div>
        </div>
        <div class="alert alert-warning py-2 mb-4 d-flex align-items-center" role="alert" style="font-size: 0.9rem;">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 me-2 text-dark"></i>
            <div>
                <strong>Alerta:</strong> O envio apaga os dados antigos (zera o painel) e insere a planilha atualizada.
            </div>
        </div>
        
        <!-- Formulário Restrito -->
        <form action="processar_upload.php" method="POST" enctype="multipart/form-data" class="p-5 border rounded bg-light text-center dashed-border" id="uploadForm" style="border-style: dashed !important; border-width: 2px !important;">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            
            <div class="row justify-content-center mb-4">
                <div class="col-md-6 mb-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-file-earmark-spreadsheet mb-3 d-block" style="font-size: 2.5rem; color: #1f7244;"></i>
                            <h6 class="font-weight-bold" style="color: var(--eb-green-dark);">Arquivo Principal</h6>
                            <p class="text-muted small mb-2">Contém: nc, creditos_ano, rpnp, rpp, saldos_a_liquidar</p>
                            <input class="form-control shadow-sm" type="file" id="arquivo_principal" name="arquivo_principal" accept=".xlsx" required>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-file-earmark-spreadsheet mb-3 d-block" style="font-size: 2.5rem; color: #2f5a8a;"></i>
                            <h6 class="font-weight-bold" style="color: #2f5a8a;">Arquivo NE</h6>
                            <p class="text-muted small mb-2">Contém: ne_com_itens</p>
                            <input class="form-control shadow-sm" type="file" id="arquivo_ne" name="arquivo_ne" accept=".xlsx" required>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-lg px-5 shadow-sm text-white" style="background-color: var(--eb-green-dark); border-radius: 6px; font-weight: 600;" id="btnEnviar">
                <i class="bi bi-upload me-2"></i> Iniciar upload
            </button>
            
            <div id="loading" class="mt-4 text-muted d-none">
                <div class="spinner-border spinner-border-sm text-success" role="status"></div>
                <span class="ms-2 font-monospace" style="font-size: 0.85rem;">Processamento inicializado. Lendo arquivo...</span>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('uploadForm').addEventListener('submit', function() {
    const btn = document.getElementById('btnEnviar');
    btn.classList.add('disabled');
    btn.innerHTML = '<i class="bi bi-gear-wide-connected bi-spin me-2"></i> Lendo Estruturas...';
    document.getElementById('loading').classList.remove('d-none');
});
</script>

<?php include 'includes/footer.php'; ?>
