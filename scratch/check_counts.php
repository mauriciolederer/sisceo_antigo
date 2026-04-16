<?php
require_once 'c:/laragon/www/sisceo/config/database.php';
$tables = ['tb_nc', 'tb_creditos_ano', 'tb_rpnp', 'tb_rpp', 'tb_saldos_liquidar', 'tb_ne_itens'];
foreach ($tables as $t) {
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
        echo "$t: $count\n";
        if ($t === 'tb_ne_itens') {
            $uniqueNe = $pdo->query("SELECT COUNT(DISTINCT nr_ne) FROM tb_ne_itens")->fetchColumn();
            echo "tb_ne_itens (Unique nr_ne): $uniqueNe\n";
        }
    } catch (Exception $e) {
        echo "$t: Error " . $e->getMessage() . "\n";
    }
}
