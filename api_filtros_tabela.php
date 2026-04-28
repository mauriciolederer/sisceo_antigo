<?php
require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');

// Receber o estado atual dos filtros (JSON ou POST)
$req = json_decode(file_get_contents('php://input'), true);
if (!$req) $req = $_POST;

$table = preg_replace('/[^a-zA-Z0-9_]/', '', isset($req['table']) ? $req['table'] : 'tb_creditos_ano');
$filtros = isset($req['filters']) ? $req['filters'] : [];

// tb_ne_itens_flat usa a mesma tabela física mas com colunas de item expostas
$realTable = ($table === 'tb_ne_itens_flat') ? 'tb_ne_itens' : $table;

// Mapa de Colunas por Tabela (Garante que o filtro use a coluna certa de cada base)
$tableColsMap = [
    'tb_creditos_ano' => [
        'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'om' => 'om', 'ug' => 'ug',
        'acao' => 'po_acao', 'po' => 'po_codigo', 'pi' => 'pi', 'gestor_da_acao' => 'gestor_da_acao',
        'classe_secao' => 'classe_secao', 'grupo' => 'grupo', 'nd' => 'nd'
    ],
    'tb_nc' => [
        'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'om' => 'om', 'uge' => 'uge',
        'acao' => 'po_acao', 'po' => 'po_codigo', 'pi' => 'pi', 'emissao' => 'emissao',
        'nr' => 'nr', 'valor' => 'valor', 'obs' => 'obs', 'classe_secao' => 'classe_secao',
        'grupo' => 'grupo', 'nd' => 'nd'
    ],
    'tb_rpnp' => [
        'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'om' => 'om', 'ug' => 'ug',
        'acao' => 'acao', 'po' => 'po_codigo', 'pi' => 'pi', 'gestor_da_acao' => 'gestor_da_acao',
        'classe_secao' => 'classe_secao', 'grupo' => 'grupo', 'nd' => 'nd'
    ],
    'tb_rpp' => [
        'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'om' => 'om', 'ug' => 'ug',
        'acao' => 'acao', 'po' => 'po_codigo', 'pi' => 'pi', 'gestor_da_acao' => 'gestor_da_acao',
        'classe_secao' => 'classe_secao', 'grupo' => 'grupo', 'nd' => 'nd'
    ],
    'tb_saldos_liquidar' => [
        'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'ug' => 'ug', 'codug' => 'codug',
        'emissao_ne' => 'emissao_da_ne', 'nr_ne' => 'nr_ne', 'cpf_cnpj' => 'cpf_cnpj_favorecido', 'nome_favorecido' => 'nome_favorecido',
        'nd_subitem' => 'nd_subitem', 'acao' => 'po_acao', 'po' => 'po_codigo', 'pi' => 'pi', 
        'classe_secao' => 'classe_secao', 'grupo' => 'grupo'
    ],
    'tb_ne_itens' => [
        'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'ug' => 'ug', 'codug' => 'codug',
        'nd' => 'nd', 'acao_ne' => 'acao', 'po_ne' => 'codigo_do_po', 'pi' => 'pi',
        'classe_secao' => 'classe_secao', 'grupo' => 'grupo'
    ],
    'tb_ne_itens_flat' => [
        'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'ug' => 'ug', 'codug' => 'codug',
        'nr_ne' => 'nr_ne', 'nd' => 'nd', 'acao_ne' => 'acao', 'po_ne' => 'codigo_do_po', 'pi' => 'pi',
        'nome_favorecido' => 'nome_favorecido', 'operacao_item' => 'operacao_do_item',
        'classe_secao' => 'classe_secao', 'grupo' => 'grupo'
    ]
];

$filterCols = $tableColsMap[$table] ?? $tableColsMap['tb_creditos_ano'];

$results = [];

// Para cada Select (Filtro), calculamos os seus Distincts baseados nas escolhas de TODOS OS OUTROS SELECTS
foreach ($filterCols as $key => $column) {

    $whereArgs = [];
    $params = [];

    foreach ($filterCols as $otherKey => $otherColumn) {
        // Ignorar o próprio filtro para não travar suas outras opções
        if ($otherKey !== $key && !empty($filtros[$otherKey]) && is_array($filtros[$otherKey])) {
            $inMarks = str_repeat('?,', count($filtros[$otherKey]) - 1) . '?';
            $whereArgs[] = "`$otherColumn` IN ($inMarks)";
            $params = array_merge($params, $filtros[$otherKey]);
        }
    }

    $baseWhere = "WHERE 1=1";
    require_once 'auth.php';
    $baseWhere .= Auth::getSecurityFilter($pdo, $realTable);

    if (count($whereArgs) > 0) {
        $baseWhere .= " AND " . implode(' AND ', $whereArgs);
    }

    // Select distinto para a tabela passada como parâmetro (usando $realTable para aliases)
    $q = "SELECT DISTINCT `$column` FROM `$realTable` $baseWhere AND `$column` IS NOT NULL AND `$column` != '' ORDER BY `$column` ASC";
    
    try {
        $stmt = $pdo->prepare($q);
        $stmt->execute($params);
        $opts = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $opts[] = $row[$column];
        }
        
        // Business Rule: Truncate ND in API Response
        if ($realTable === 'tb_saldos_liquidar' && $column === 'nd_subitem') {
            $opts = array_map(function($v) { return substr((string)$v, 0, 6); }, $opts);
            $opts = array_values(array_unique($opts));
            sort($opts);
        }
        
        $results[$key] = $opts;
    } catch (Exception $e) {
        $results[$key] = []; // Falha silenciosa para nao quebrar JSON
    }
}

echo json_encode($results);
?>
