<?php
require_once 'c:\laragon\www\sisceo\config\database.php';
$pdo->exec("UPDATE tb_nc SET nome_da_meta = 'Sem meta' WHERE nome_da_meta IS NULL OR trim(nome_da_meta) = '';");
$pdo->exec("UPDATE tb_creditos_ano SET nome_da_meta = 'Sem meta' WHERE nome_da_meta IS NULL OR trim(nome_da_meta) = '';");
$pdo->exec("UPDATE tb_rpnp SET nome_da_meta = 'Sem meta' WHERE nome_da_meta IS NULL OR trim(nome_da_meta) = '';");
$pdo->exec("UPDATE tb_rpp SET nome_da_meta = 'Sem meta' WHERE nome_da_meta IS NULL OR trim(nome_da_meta) = '';");
$pdo->exec("UPDATE tb_saldos_liquidar SET nome_da_meta = 'Sem meta' WHERE nome_da_meta IS NULL OR trim(nome_da_meta) = '';");
$pdo->exec("UPDATE tb_ne_itens SET nome_da_meta = 'Sem meta' WHERE nome_da_meta IS NULL OR trim(nome_da_meta) = '';");
echo "Updated successfully.";
?>
