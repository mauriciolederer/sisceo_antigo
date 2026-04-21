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
        <i class="bi bi-person-badge-fill me-2"></i> Meu Perfil
    </h4>
</div>

<div class="row">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 text-center">
                <i class="bi bi-person-circle fs-1 text-success mb-3"></i>
                <h5 class="fw-bold m-0"><?php echo htmlspecialchars($_SESSION['nome']); ?></h5>
                
                <?php 
                // Perfis
                $perfis = $_SESSION['perfis'] ?? [];
                $perfis = is_array($perfis) ? $perfis : [];
                
                if (empty($perfis) && !empty($_SESSION['perfil'])) {
                    $perfis = [$_SESSION['perfil']];
                }
                
                if (!empty($perfis)): 
                ?>
                <div class="mt-2">
                    <?php foreach ($perfis as $p): ?>
                        <?php 
                        $badgeClass = 'bg-secondary';
                        if (stripos($p, 'Admin') !== false) $badgeClass = 'bg-danger';
                        elseif (stripos($p, 'Cmt') !== false) $badgeClass = 'bg-primary';
                        elseif (stripos($p, 'Ord') !== false) $badgeClass = 'bg-warning text-dark';
                        elseif (stripos($p, 'Sec') !== false) $badgeClass = 'bg-info text-dark';
                        elseif (stripos($p, 'Gestor') !== false) $badgeClass = 'bg-success';
                        ?>
                        <span class="badge <?php echo $badgeClass; ?> me-1"><?php echo htmlspecialchars($p); ?></span>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="badge bg-secondary mb-3"><?php echo htmlspecialchars($_SESSION['perfil']); ?></p>
                <?php endif; ?>
                
                <?php 
                // Vínculos
                $vinculos = $_SESSION['vinculos'] ?? [];
                $vinculos = is_array($vinculos) ? $vinculos : [];
                
                if (empty($vinculos) && !empty($_SESSION['vinculo'])) {
                    $vinculos = [$_SESSION['vinculo']];
                }
                
                if (!empty($vinculos)): 
                    // Determinar label baseado no perfil
                    $labelVinculos = 'Vínculos';
                    if (!empty($perfis)) {
                        if (in_array('Gestor Escalão', $perfis)) $labelVinculos = 'Escalões';
                        elseif (in_array('Gestor Seção', $perfis)) $labelVinculos = 'Classes/Seções';
                        elseif (in_array('Gestor OM', $perfis)) $labelVinculos = 'Organizações Militares';
                        elseif (in_array('Gestor GU', $perfis)) $labelVinculos = 'Grandes Unidades';
                    }
                ?>
                <div class="mt-2">
                    <div class="text-muted small mb-1"><strong><?php echo $labelVinculos; ?>:</strong></div>
                    <?php foreach ($vinculos as $v): ?>
                        <span class="badge bg-outline-primary border text-primary me-1"><?php echo htmlspecialchars($v); ?></span>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-muted small mt-2"><strong>Vínculo:</strong> <?php echo htmlspecialchars($_SESSION['vinculo'] ?? 'Acesso Irrestrito'); ?></div>
                <?php endif; ?>
                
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
