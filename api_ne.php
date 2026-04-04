<?php
require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');

$req = json_decode(file_get_contents('php://input'), true);
if (!$req && !empty($_POST)) $req = $_POST;

if (empty($req['nr_ne'])) {
    echo json_encode(['data' => [], 'total' => 0]);
    exit;
}

$nrNe = $req['nr_ne'];
require_once 'auth.php';
$sec = Auth::getSecurityFilter($pdo, 'tb_ne_itens');

try {
    $stmt = $pdo->prepare("SELECT * FROM tb_ne_itens WHERE nr_ne = ? $sec ORDER BY id ASC");
    $stmt->execute([$nrNe]);
    
    $data = [];
    $totalNE = 0;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $op = strtoupper($row['operacao_do_item'] ?? '');
        $val = (float)($row['total_da_ne'] ?? 0);
        
        if ($op === 'INCLUSAO' || $op === 'REFORÇO') {
            $totalNE += $val;
        } elseif ($op === 'ANULACAO' || $op === 'ANULAÇÃO POR BAIXA DE SALDO' || $op === 'NAO SE APLICA') {
            $totalNE -= $val;
        }
        
        $data[] = $row;
    }
    
    echo json_encode(['data' => $data, 'total' => $totalNE]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage(), 'data' => [], 'total' => 0]);
}
?>
