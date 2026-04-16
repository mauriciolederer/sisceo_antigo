<?php
require_once 'config/database.php';
include 'includes/header.php';
?>

<div class="modal fade show" id="modalSucesso" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" style="display: block;">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header text-white" style="background-color: var(--eb-green);">
        <h5 class="modal-title"><i class="bi bi-check-circle-fill me-2"></i> Upload Concluído</h5>
      </div>
      <div class="modal-body p-4 text-center">
        <i class="bi bi-cloud-check-fill" style="font-size: 4rem; color: var(--eb-green);"></i>
        <h4 class="mt-3 mb-2" style="color: var(--eb-green-dark);">Dados Atualizados com Sucesso!</h4>
        <p class="text-muted">A planilha foi processada e os dados foram sincronizados com o banco de dados.</p>
      </div>
      <div class="modal-footer bg-light p-3 justify-content-center">
        <a href="index.php" class="btn btn-success px-4"><i class="bi bi-house-fill me-2"></i> Ir para Dashboard</a>
      </div>
    </div>
  </div>
</div>

<style>
.modal-backdrop { background-color: rgba(0,0,0,0.5); }
</style>