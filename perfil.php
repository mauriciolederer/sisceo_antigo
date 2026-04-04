<?php
require_once 'auth.php';
include 'includes/header.php';
include 'includes/sidebar.php';

$id_usuario = $_SESSION['usuario_id'];
$erro = ''; $sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $atual = $_POST['senha_atual'] ?? '';
    $nova = $_POST['nova_senha'] ?? '';
    $confirma = $_POST['confirma_senha'] ?? '';
    
    if ($atual && $nova && $confirma) {
        if ($nova !== $confirma) {
            $erro = "A nova senha e a confirmação não conferem.";
        } else {
            // Verificar senha atual
            $stmt = $pdo->prepare("SELECT senha FROM tb_usuarios WHERE id = ?");
            $stmt->execute([$id_usuario]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($atual, $user['senha'])) {
                $hash = password_hash($nova, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE tb_usuarios SET senha = ? WHERE id = ?");
                $stmt->execute([$hash, $id_usuario]);
                $sucesso = "Senha alterada com sucesso! Use a nova senha no próximo acesso.";
            } else {
                $erro = "A senha atual informada está incorreta.";
            }
        }
    } else {
        $erro = "Preencha todos os campos.";
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="m-0 font-weight-bold" style="color: var(--eb-green-dark); font-weight: 700;">
        <i class="bi bi-person-badge-fill me-2"></i> Meu Perfil Militar
    </h4>
</div>

<div class="row">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 text-center">
                <i class="bi bi-person-circle fs-1 text-success mb-3"></i>
                <h5 class="fw-bold m-0"><?php echo htmlspecialchars($_SESSION['nome']); ?></h5>
                <p class="badge bg-secondary mb-3"><?php echo htmlspecialchars($_SESSION['perfil']); ?></p>
                <div class="text-muted small"><strong>Vínculo:</strong> <?php echo htmlspecialchars($_SESSION['vinculo'] ?? 'Acesso Irrestrito'); ?></div>
            </div>
        </div>
    </div>
    
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-shield-lock me-2"></i> Alterar Senha de Acesso
            </div>
            <div class="card-body p-4">
                <?php if($erro): ?>
                    <div class="alert alert-danger py-2"><?php echo $erro; ?></div>
                <?php endif; ?>
                <?php if($sucesso): ?>
                    <div class="alert alert-success py-2"><?php echo $sucesso; ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Senha Atual</label>
                        <input type="password" name="senha_atual" class="form-control" required>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Nova Senha</label>
                        <input type="password" name="nova_senha" class="form-control" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-muted small fw-bold">Confirmar Nova Senha</label>
                        <input type="password" name="confirma_senha" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-success fw-bold px-4"><i class="bi bi-save me-2"></i> Atualizar Credenciais</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
