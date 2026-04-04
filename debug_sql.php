<?php
require_once 'config/database.php';
require_once 'auth.php';

// Simular parâmetros da api_tabelas.php
$table = 'tb_ne_itens';
$whereSQL = 'WHERE 1=1';
$whereSQL .= Auth::getSecurityFilter($pdo);

$sqlMain = "SELECT *, 
            (SELECT SUM(CASE 
                WHEN UPPER(t2.operacao_do_item) IN ('INCLUSAO', 'REFORÇO') THEN t2.total_da_ne
                WHEN UPPER(t2.operacao_do_item) IN ('ANULACAO', 'ANULAÇÃO POR BAIXA DE SALDO', 'NAO SE APLICA') THEN -t2.total_da_ne
                ELSE 0 END) 
             FROM tb_ne_itens t2 WHERE t2.nr_ne = tb_ne_itens.nr_ne) as total_calculado_ne
            FROM `tb_ne_itens` $whereSQL LIMIT 5";

$log = "SQL: " . $sqlMain . "\n";
try {
    $stmt = $pdo->prepare($sqlMain);
    $stmt->execute([]);
    $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $log .= "SUCCESS: Found " . count($res) . " rows.\n";
    $log .= "Sample: " . json_encode($res[0] ?? [], JSON_PRETTY_PRINT) . "\n";
} catch (Exception $e) {
    $log .= "ERROR: " . $e->getMessage() . "\n";
}

file_put_contents('sql_debug.log', $log);
echo "Debug finished. Check sql_debug.log\n";
?>
