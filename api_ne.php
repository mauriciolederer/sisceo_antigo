<?php
require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');

$req = json_decode(file_get_contents('php://input'), true);
if (!$req && !empty($_POST)) $req = $_POST;

if (empty($req['nr_ne'])) {
    echo json_encode(['data' => [], 'header' => [], 'total' => 0]);
    exit;
}

$nrNe = $req['nr_ne'];
require_once 'auth.php';
$sec = Auth::getSecurityFilter($pdo, 'tb_ne_itens');

try {
    // Buscar dados do cabeçalho da NE
    $stmtHead = $pdo->prepare("SELECT ug, codug, data_da_ne, descricao_da_ne, cpf_cnpj_favorecido, nome_favorecido, nd, acao, codigo_do_po, pi, classe_secao, grupo FROM tb_ne_itens WHERE nr_ne = ? $sec LIMIT 1");
    $stmtHead->execute([$nrNe]);
    $header = $stmtHead->fetch(PDO::FETCH_ASSOC) ?: [];
    if (!$header) {
        echo json_encode(['data' => [], 'header' => [], 'total' => 0]);
        exit;
    }
    $header['po_codigo'] = $header['codigo_do_po'];
    unset($header['codigo_do_po']);
    
    $stmt = $pdo->prepare("SELECT * FROM tb_ne_itens WHERE nr_ne = ? $sec ORDER BY id ASC");
    $stmt->execute([$nrNe]);
    
    $data = [];
    $totalNE = 0;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $op = strtoupper($row['operacao_do_item'] ?? '');
        $val = (float)($row['total_da_ne'] ?? 0);
        
        if ($op === 'INCLUSAO' || $op === 'REFORÇO') {
            $totalNE += $val;
        } elseif ($op === 'ANULACAO' || $op === 'ANULAÇÃO POR BAIXA DE SALDO') {
            $totalNE -= $val;
        }
        
        $data[] = $row;
    }
    
    echo json_encode(['data' => $data, 'header' => $header, 'total' => $totalNE]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage(), 'data' => [], 'header' => [], 'total' => 0]);
}
?>
