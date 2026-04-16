<?php
require_once 'config/database.php';

$tables = ['tb_nc', 'tb_saldos_liquidar', 'tb_creditos_ano', 'tb_rpnp', 'tb_rpp', 'tb_ne_itens'];

foreach ($tables as $t) {
    try {
        $q = $pdo->query("SELECT COUNT(*) FROM $t WHERE nome_da_meta = '-' OR nome_da_meta IS NULL OR nome_da_meta = ''");
        echo "$t: " . $q->fetchColumn() . "\n";
        
        $q2 = $pdo->query("SELECT COUNT(*) FROM $t WHERE nome_da_meta = 'Sem meta'");
        echo "$t (Sem meta): " . $q2->fetchColumn() . "\n";

        $q3 = $pdo->query("SELECT DISTINCT nome_da_meta FROM $t LIMIT 5");
        $distincts = $q3->fetchAll(PDO::FETCH_COLUMN);
        echo "$t (Exemplos): " . implode(', ', $distincts) . "\n";
        echo "-------------------\n";
    } catch (Exception $e) {
        echo "$t: Error - " . $e->getMessage() . "\n";
    }
}
