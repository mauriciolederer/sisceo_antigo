<?php
require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

$req = json_decode(file_get_contents('php://input'), true);
if (!$req && !empty($_POST)) $req = $_POST;

if (!isset($req['table'])) {
    echo json_encode(['data' => []]);
    exit;
}

$table = preg_replace('/[^a-zA-Z0-9_]/', '', $req['table'] ?? '');
$allowedTables = ['tb_nc', 'tb_creditos_ano', 'tb_rpnp', 'tb_rpp', 'tb_saldos_liquidar', 'tb_ne_itens', 'tb_ne_itens_flat'];

if (!in_array($table, $allowedTables)) {
    echo json_encode(['data' => [], 'error' => 'Acesso negado à tabela solicitada.']);
    exit;
}

// tb_ne_itens_flat usa a mesma tabela mas retorna linhas individuais (sem GROUP BY)
$flatMode = ($table === 'tb_ne_itens_flat');
if ($flatMode) $table = 'tb_ne_itens';
$filters = isset($req['filters']) ? $req['filters'] : [];

$colMap = [
    'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'om' => 'om', 'uge' => 'uge', 'ug' => 'ug',
    'nd' => 'nd', 'pi' => 'pi', 'acao' => 'po_acao', 'po' => 'po_codigo', 'emissao' => 'emissao',
    'nr' => 'nr', 'valor' => 'valor', 'obs' => 'obs', 'classe_secao' => 'classe_secao', 'grupo' => 'grupo',
    'gestor_da_acao' => 'gestor_da_acao', 'codug' => 'codug', 'cpf_cnpj' => 'cpf_cnpj_favorecido', 
    'data_ne' => 'data_da_ne', 'emissao_ne' => 'emissao_da_ne', 'nr_ne' => 'nr_ne',
    'acao_ne' => 'acao', 'po_ne' => 'codigo_do_po',
    'nome_favorecido' => 'nome_favorecido', 'nd_subitem' => 'nd_subitem',
    'natureza_despesa' => 'natureza_despesa', 'fonte' => 'fonte', 'ptres' => 'ptres',
    'operacao_item' => 'operacao_do_item', 'item_anulado' => 'item_anulado'
];

$whereArgs = [];
$params = [];
$whereSQL = "";

foreach ($filters as $k => $v) {
    if (isset($colMap[$k]) && is_array($v) && count($v) > 0) {
        
        if ($k === 'nd_subitem') {
            $qmarks = str_repeat('?,', count($v) - 1) . '?';
            $whereSQL .= ($whereSQL === "" ? "" : " AND ") . "SUBSTRING(`nd_subitem`, 1, 6) IN ($qmarks)";
            foreach($v as $val) { $params[] = $val; }
        } else {
            $column = $colMap[$k];
            $qmarks = str_repeat('?,', count($v) - 1) . '?';
            $whereSQL .= ($whereSQL === "" ? "" : " AND ") . "`$column` IN ($qmarks)";
            foreach($v as $val) { $params[] = $val; }
        }
        
    }
}

$whereSQL = ($whereSQL !== "") ? 'WHERE ' . $whereSQL : 'WHERE 1=1';
require_once 'auth.php';
$secFilter = Auth::getSecurityFilter($pdo, $table);

$whereSQL .= $secFilter;

$sqlMain = "SELECT * FROM `$table` $whereSQL";

// Se for a tabela de NE com Itens agrupada, calculamos o total consolidado por NE
if ($table === 'tb_ne_itens' && !$flatMode) {
    $sqlMain = "SELECT
                    MAX(nome_da_meta) as nome_da_meta, MAX(gestao) as gestao, MAX(gu) as gu, MAX(ug) as ug,
                    MAX(codug) as codug, MAX(data_da_ne) as data_da_ne, nr_ne,
                    MAX(descricao_da_ne) as descricao_da_ne, MAX(cpf_cnpj_favorecido) as cpf_cnpj_favorecido,
                    MAX(nome_favorecido) as nome_favorecido, MAX(nd) as nd, MAX(acao) as acao,
                    MAX(codigo_do_po) as codigo_do_po, MAX(pi) as pi, MAX(classe_secao) as classe_secao,
                    MAX(grupo) as grupo,
                    SUM(CASE
                        WHEN UPPER(operacao_do_item) IN ('INCLUSAO', 'REFORÇO') THEN total_da_ne
                        WHEN UPPER(operacao_do_item) IN ('ANULACAO', 'ANULAÇÃO POR BAIXA DE SALDO', 'NAO SE APLICA') THEN -total_da_ne
                        ELSE 0 END) as total_da_ne
                FROM `tb_ne_itens` $whereSQL
                GROUP BY nr_ne";
}
// Modo flat: retorna cada item individualmente com valor total calculado por item
if ($table === 'tb_ne_itens' && $flatMode) {
    $sqlMain = "SELECT
                    gu, ug, codug, nr_ne, data_da_ne, nd, acao, codigo_do_po, pi,
                    nome_favorecido, cpf_cnpj_favorecido,
                    nr_item_da_ne, descricao_do_item_da_ne, operacao_do_item,
                    qte_do_item, valor_do_item,
                    (qte_do_item * valor_do_item) as valor_total_item,
                    item_anulado, nome_da_meta, gestao, classe_secao, grupo
                FROM `tb_ne_itens` $whereSQL
                ORDER BY nr_ne ASC, nr_item_da_ne ASC";
}

$stmt = $pdo->prepare($sqlMain);
$stmt->execute($params);

$data = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    // Log debug
    static $debugCount = 0;
    $debugCount++;
    if ($table === 'tb_nc' && $debugCount <= 3) {
        error_log("API tb_nc row $debugCount: nome_da_meta='" . ($row['nome_da_meta'] ?? 'NULL') . "'");
    }
    
    // Casting monetário universal para o DataTables Order e Export funcionar
    foreach($row as $colName => $colValue) {
        
        // Regra de Negócio: Limitar ND aos 6 primeiros dígitos nas tabelas exigidas
        if ($table === 'tb_saldos_liquidar' && $colName === 'nd_subitem' && $colValue !== null) {
            $row[$colName] = substr((string)$colValue, 0, 6);
        }
        
        // Assume colunas com decimais ou 'valor' como float puro
        if (strpos($colName, 'valor') !== false || strpos($colName, 'disponivel') !== false || strpos($colName, 'empenhado') !== false || strpos($colName, 'liquidar') !== false || strpos($colName, 'liquidado') !== false || strpos($colName, 'pagar') !== false || strpos($colName, 'pago') !== false || strpos($colName, 'cancelado') !== false || strpos($colName, 'total') !== false || strpos($colName, 'disp') !== false || strpos($colName, 'aliq') !== false) {
            $row[$colName] = $colValue !== null ? (float)$colValue : 0.0;
        }
    }
    
    $data[] = $row;
}

echo json_encode(['data' => $data]);
?>
