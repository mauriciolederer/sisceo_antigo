<?php
require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');

// Receber o estado atual dos filtros (JSON ou POST)
$req = json_decode(file_get_contents('php://input'), true);
if (!$req) $req = $_POST;

// De-para das colunas do painel global para os nomes reais no MySQL
$filterCols = [
    'meta' => 'nome_da_meta',
    'gestao' => 'gestao',
    'gu' => 'gu',
    'om' => 'om',
    'ug' => 'ug',
    'acao' => 'po_acao',
    'po' => 'po_codigo',
    'pi' => 'pi',
    'gestor_da_acao' => 'gestor_da_acao',
    'classe_secao' => 'classe_secao',
    'grupo' => 'grupo',
    'nd' => 'nd'
];

$results = [];

// Para cada Select (Filtro), calculamos os seus Distincts baseados nas escolhas de TODOS OS OUTROS SELECTS
foreach ($filterCols as $key => $column) {
    
    $whereArgs = [];
    $params = [];
    
    foreach ($filterCols as $otherKey => $otherColumn) {
        // Ignorar o próprio filtro para não travar suas outras opções
        if ($otherKey !== $key && !empty($req[$otherKey]) && is_array($req[$otherKey])) {
            $inMarks = str_repeat('?,', count($req[$otherKey]) - 1) . '?';
            $whereArgs[] = "$otherColumn IN ($inMarks)";
            $params = array_merge($params, $req[$otherKey]);
        }
    }
    
    $baseWhere = "WHERE 1=1";
    require_once 'auth.php';
    $baseWhere .= Auth::getSecurityFilter($pdo, 'tb_creditos_ano');

    if (count($whereArgs) > 0) {
        $baseWhere .= " AND " . implode(' AND ', $whereArgs);
    }
    
    // Usamos tb_creditos_ano como o dicionário central unificado, pois ela contém todas as naturezas acima
    $q = "SELECT DISTINCT `$column` FROM tb_creditos_ano $baseWhere AND `$column` IS NOT NULL AND `$column` != '' ORDER BY `$column` ASC";
    
    try {
        $stmt = $pdo->prepare($q);
        $stmt->execute($params);
        $opts = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $opts[] = $row[$column];
        }
        $results[$key] = $opts;
    } catch (Exception $e) {
        $results[$key] = []; // Falha silenciosa para nao quebrar JSON
    }
}

echo json_encode($results);
?>
