<?php
require_once 'config/database.php';

$tables = ['tb_nc', 'tb_saldos_liquidar'];

foreach ($tables as $t) {
    try {
        $stmt = $pdo->prepare("UPDATE `$t` SET nome_da_meta = 'Sem meta' WHERE nome_da_meta = '-' OR nome_da_meta IS NULL OR nome_da_meta = ''");
        $stmt->execute();
        echo "Table $t updated: " . $stmt->rowCount() . " rows affected.\n";
    } catch (Exception $e) {
        echo "Error updating $t: " . $e->getMessage() . "\n";
    }
}
