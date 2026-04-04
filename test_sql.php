<?php
require_once 'config/database.php';
require_once 'auth.php';

$table = 'tb_ne_itens';
$whereSQL = 'WHERE 1=1';
$whereSQL .= Auth::getSecurityFilter($pdo);

$sqlMain = "SELECT t1.*, 
            (SELECT SUM(CASE 
                WHEN UPPER(t2.operacao_do_item) IN ('INCLUSAO', 'REFORÇO') THEN t2.total_da_ne
                WHEN UPPER(t2.operacao_do_item) IN ('ANULACAO', 'ANULAÇÃO POR BAIXA DE SALDO', 'NAO SE APLICA') THEN -t2.total_da_ne
                ELSE 0 END) 
             FROM tb_ne_itens t2 WHERE t2.nr_ne = t1.nr_ne) as total_calculado_ne
            FROM `tb_ne_itens` t1 $whereSQL LIMIT 1";

try {
    $stmt = $pdo->prepare($sqlMain);
    $stmt->execute([]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "SQL OK\n";
    print_r($res);
} catch (Exception $e) {
    echo "SQL ERROR: " . $e->getMessage() . "\n";
}
?>
