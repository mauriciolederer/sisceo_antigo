<?php
require_once 'config/database.php';
$msg = $_GET['msg'] ?? 'Erro desconhecido.';
include 'includes/header.php';
?>

<div class="modal fade show" id="modalErro" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" style="display: block;">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header text-white" style="background-color: #dc3545;">
        <h5 class="modal-title"><i class="bi bi-exclamation-triangle-fill me-2"></i> Erro no Upload</h5>
      </div>
      <div class="modal-body p-4 text-center">
        <i class="bi bi-cloud-x-fill" style="font-size: 4rem; color: #dc3545;"></i>
        <h4 class="mt-3 mb-2" style="color: #dc3545;">Falha ao Processar</h4>
        <p class="text-muted"><?php echo htmlspecialchars($msg); ?></p>
      </div>
      <div class="modal-footer bg-light p-3 justify-content-center">
        <a href="upload.php" class="btn btn-secondary px-4"><i class="bi bi-arrow-left me-2"></i> Voltar</a>
      </div>
    </div>
  </div>
</div>

<style>
.modal-backdrop { background-color: rgba(0,0,0,0.5); }
</style>