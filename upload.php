<?php
require_once 'auth.php';
Auth::requireAdmin();
require_once 'includes/header.php';

require_once 'config/database.php';

$pdo->exec("CREATE TABLE IF NOT EXISTS tb_upload_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_hora DATETIME NOT NULL,
    arquivo_principal VARCHAR(255),
    arquivo_ne VARCHAR(255),
    status ENUM('erro', 'concluido') NOT NULL,
    mensagem TEXT,
    registros INT DEFAULT 0
)");

$stmt = $pdo->query("SELECT id, data_hora, arquivo_principal, arquivo_ne, status, registros 
    FROM tb_upload_historico ORDER BY data_hora DESC LIMIT 10");
$historico = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/sidebar.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-cloud-arrow-up-fill me-2"></i> Módulo de Importação
    </h4>
</div>

<div class="card mb-4 border-0 shadow-sm" style="border-radius: 8px; border-left: 5px solid var(--eb-gold) !important;">
    <div class="card-body bg-white p-4">
        <h5 style="color: var(--eb-green-dark); font-weight: 700;">Instruções para Carga da Dados</h5>
        <p class="text-muted mb-2">Selecione os arquivos Excel com os dados da execução orçamentária (formato <strong>.xlsx</strong>) para sincronizar com o Banco de Dados.</p>
        <div class="alert alert-info py-2 mb-4 d-flex align-items-center" role="alert" style="font-size: 0.9rem;">
            <i class="bi bi-info-circle-fill flex-shrink-0 me-2 text-dark"></i>
            <div>
                <strong>Envie um ou ambos os arquivos:</strong><br>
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
        
        <form action="processar_upload.php" method="POST" enctype="multipart/form-data" class="p-5 border rounded bg-light text-center" style="border-style: dashed !important; border-width: 2px !important;" id="uploadForm">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            
            <div class="row justify-content-center mb-4">
                <div class="col-md-6 mb-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-file-earmark-spreadsheet mb-3 d-block" style="font-size: 2.5rem; color: #1f7244;"></i>
                            <h6 class="font-weight-bold" style="color: var(--eb-green-dark);">Arquivo Principal</h6>
                            <p class="text-muted small mb-2">Contém: nc, creditos_ano, rpnp, rpp, saldos_a_liquidar</p>
                            <input class="form-control shadow-sm" type="file" id="arquivo_principal" name="arquivo_principal" accept=".xlsx">
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-file-earmark-spreadsheet mb-3 d-block" style="font-size: 2.5rem; color: #2f5a8a;"></i>
                            <h6 class="font-weight-bold" style="color: #2f5a8a;">Arquivo NE</h6>
                            <p class="text-muted small mb-2">Contém: ne_com_itens</p>
                            <input class="form-control shadow-sm" type="file" id="arquivo_ne" name="arquivo_ne" accept=".xlsx">
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-lg px-5 shadow-sm text-white" style="background-color: var(--eb-green-dark); border-radius: 6px; font-weight: 600;" id="btnEnviar">
                <i class="bi bi-upload me-2"></i> Iniciar upload
            </button>
            
            <div id="loading" class="mt-4 text-muted d-none">
                <div class="spinner-border spinner-border-sm text-success" role="status"></div>
                <span class="ms-2">Processando upload...</span>
            </div>
        </form>
    </div>
</div>

<div class="card mb-4 border-0 shadow-sm" style="border-radius: 8px;">
    <div class="card-body p-4">
        <h5 style="color: var(--eb-green-dark); font-weight: 700;">
            <i class="bi bi-clock-history me-2"></i> Histórico de Importações
        </h5>
        
        <?php if (empty($historico)): ?>
            <p class="text-muted mb-0">Nenhum registro de importação encontrado.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size: 0.9rem;">
                    <thead class="thead-light">
                        <tr>
                            <th>Data/Hora</th>
                            <th>Arquivo Principal</th>
                            <th>Arquivo NE</th>
                            <th>Registros</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($historico as $h): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($h['data_hora'])); ?></td>
                            <td><?php echo $h['arquivo_principal'] ? substr($h['arquivo_principal'], 0, 30) : '-'; ?></td>
                            <td><?php echo $h['arquivo_ne'] ? substr($h['arquivo_ne'], 0, 30) : '-'; ?></td>
                            <td><?php echo number_format($h['registros'], 0, ',', '.'); ?></td>
                            <td>
                                <?php if($h['status'] === 'concluido'): ?>
                                    <span class="badge bg-success">Concluído</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Erro</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('uploadForm').addEventListener('submit', function(e) {
    var p = document.getElementById('arquivo_principal').files.length;
    var n = document.getElementById('arquivo_ne').files.length;
    if (!p && !n) {
        e.preventDefault();
        alert('Selecione pelo menos um arquivo para importar.');
        return;
    }
    document.getElementById('btnEnviar').disabled = true;
    document.getElementById('loading').classList.remove('d-none');
    document.getElementById('btnEnviar').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Processando...';
});
</script>

<?php include 'includes/footer.php'; ?>