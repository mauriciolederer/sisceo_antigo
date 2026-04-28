        <!-- Sidebar -->
        <nav id="sidebar">
            <div class="sidebar-header d-flex align-items-center justify-content-center py-3">
                <img src="assets/img/5ª RM.png" alt="5ª RM" style="width: 35px; filter: drop-shadow(0 0 2px rgba(0,0,0,0.5));" class="me-2">
                <h3 class="m-0 fs-5 fw-bold text-white"><span>SisCEO</span></h3>
            </div>

            <?php $activePage = basename($_SERVER['PHP_SELF']); ?>
            <ul class="list-unstyled components">
                <li class="<?= ($activePage == 'index.php') ? 'active':''; ?>">
                    <a href="index.php"><i class="bi bi-speedometer2"></i> <span>Dashboard Inicial</span></a>
                </li>
                <li class="<?= ($activePage == 'nc.php') ? 'active':''; ?>">
                    <a href="nc.php"><i class="bi bi-file-earmark-text"></i> <span>Notas de Crédito</span></a>
                </li>
                <li class="<?= ($activePage == 'creditos_ano.php') ? 'active':''; ?>">
                    <a href="creditos_ano.php"><i class="bi bi-cash-stack"></i> <span>Créditos do Ano</span></a>
                </li>
                <li class="<?= ($activePage == 'rpnp.php') ? 'active':''; ?>">
                    <a href="rpnp.php"><i class="bi bi-receipt-cutoff"></i> <span>RPNP</span></a>
                </li>
                <li class="<?= ($activePage == 'rpp.php') ? 'active':''; ?>">
                    <a href="rpp.php"><i class="bi bi-receipt"></i> <span>RPP</span></a>
                </li>
                <?php if(isset($_SESSION['perfil']) && $_SESSION['perfil'] !== 'Usuário'): ?>
                <li class="<?= ($activePage == 'saldos_a_liquidar.php') ? 'active':''; ?>">
                    <a href="saldos_a_liquidar.php"><i class="bi bi-hourglass-split"></i> <span>Saldos a Liquidar</span></a>
                </li>
                <li class="<?= ($activePage == 'ne_com_itens.php') ? 'active':''; ?>">
                    <a href="ne_com_itens.php"><i class="bi bi-list-columns-reverse"></i> <span>NE com Itens</span></a>
                </li>
                <li class="<?= ($activePage == 'itens_ne.php') ? 'active':''; ?>">
                    <a href="itens_ne.php"><i class="bi bi-list-ul"></i> <span>Itens das NE</span></a>
                </li>
                <?php endif; ?>
                <li class="<?= ($activePage == 'metas.php') ? 'active':''; ?>">
                    <a href="metas.php"><i class="bi bi-graph-up-arrow"></i> <span>Metas</span></a>
                </li>
                <li class="<?= ($activePage == 'relatorios.php') ? 'active':''; ?>">
                    <a href="relatorios.php" class="text-info fw-bold"><i class="bi bi-file-earmark-bar-graph-fill"></i> <span>Relatórios</span></a>
                </li>
                <?php if(isset($_SESSION['perfil']) && $_SESSION['perfil'] === 'Administrador'): ?>
                <?php
                    try {
                        $stmt_pend = $pdo->query("SELECT COUNT(*) FROM tb_usuarios WHERE status = 'Pendente'");
                        $qtd_pendentes = (int)$stmt_pend->fetchColumn();
                    } catch (Exception $e) {
                        $qtd_pendentes = 0;
                    }
                ?>
                <li style="margin-top: 2rem;">
                    <span class="text-white small fw-bold ms-3 px-2 py-1" style="background-color: var(--eb-green-dark); border-radius: 4px;"><i class="bi bi-shield-lock-fill"></i> Administração</span>
                </li>
                <?php if($qtd_pendentes > 0): ?>
                <li class="mt-2 px-3">
                    <div class="alert px-2 py-1 mb-1 text-center animation-pulse" style="background-color: #dc3545; color: white; font-size: 0.70rem; border-radius: 6px; border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.3);">
                        <i class="bi bi-person-fill-exclamation me-1"></i> <b><?php echo $qtd_pendentes; ?></b> pedido(s) pendente(s)
                    </div>
                </li>
                <?php endif; ?>
                <li class="<?= ($activePage == 'upload.php') ? 'active':''; ?>" style="margin-top: 0.5rem;">
                    <a href="upload.php" class="text-warning"><i class="bi bi-cloud-arrow-up-fill"></i> <span>Carregar dados</span></a>
                </li>
                <li class="<?= ($activePage == 'admin.php') ? 'active':''; ?>">
                    <a href="admin.php" class="text-warning"><i class="bi bi-gear-fill"></i> <span>Configuração</span></a>
                </li>
                <?php endif; ?>
                
                <li class="mt-4 px-3 mb-3">
                    <div class="alert alert-warning p-2 text-center text-dark" style="font-size: 0.75rem; border-radius: 8px; border: none; background: rgba(255,193,7,0.85);">
                        <i class="bi bi-exclamation-triangle-fill"></i> Inatividade superior a 60 dias causa suspensão de acesso.
                    </div>
                </li>
            </ul>
        </nav>
        
        <!-- Page Content -->
        <div id="content">
            <!-- Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light navbar-custom py-2 px-4">
                <div class="container-fluid">
                    <div class="ms-2 d-none d-lg-block d-flex justify-content-between align-items-center">
                        <span class="text-uppercase fw-bold" style="color: var(--eb-green-dark); font-size: 0.85rem; letter-spacing: 0.5px;">Sistema de Controle da Execução Orçamentária</span>
                        <span class="text-muted" style="font-size: 0.75rem; font-weight: 500;">
                            <i class="bi bi-person-badge me-1"></i><?php echo e($_SESSION['perfil_ativo'] ?? $_SESSION['perfil'] ?? ''); ?>
                            <?php
                            $v_ativo = $_SESSION['vinculos_ativos'][0] ?? $_SESSION['vinculo'] ?? '';
                            if ($v_ativo): ?>
                                - <?php echo e($v_ativo); ?>
                            <?php endif; ?>
                        </span>
                    </div>

                    <div class="ms-auto d-flex align-items-center">
                        <span class="me-3 text-muted d-none d-sm-inline" style="font-size: 0.8rem; font-weight: 500;">
                            <i class="bi bi-building"></i> 5ª Região Militar
                        </span>
                        <div class="dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="color: var(--eb-green-dark); font-weight: bold;">
                                <i class="bi bi-person-circle fs-5 me-1" style="color: var(--eb-green);"></i>
                                <?php echo e($_SESSION['nome'] ?? 'Militar'); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <li>
                                    <span class="dropdown-item fw-bold text-muted pe-none">
                                        <?php echo e($_SESSION['perfil_ativo'] ?? $_SESSION['perfil'] ?? ''); ?>
                                    </span>
                                </li>
                                <?php if (!empty($_SESSION['perfis_data']) && count($_SESSION['perfis_data']) > 1): ?>
                                <li>
                                    <a class="dropdown-item text-primary" href="selecionar_perfil.php?switch=1">
                                        <i class="bi bi-arrow-left-right me-1"></i> Trocar Perfil
                                    </a>
                                </li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="perfil.php"><i class="bi bi-person-badge me-1"></i> Meu Perfil</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger fw-bold" href="logout.php"><i class="bi bi-power me-1"></i> Desconectar</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>
            
            <div class="container-fluid p-4">
