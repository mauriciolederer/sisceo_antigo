<?php
require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');

$req = json_decode(file_get_contents('php://input'), true);
if (!$req) $req = $_POST;

$view = $req['view'] ?? 'tb_creditos_ano';
$allowedViews = ['tb_creditos_ano', 'tb_rpnp', 'tb_rpp'];
if (!in_array($view, $allowedViews)) {
    echo json_encode(['error' => 'Acesso negado à visão solicitada.']);
    exit;
}

$group_raw = $req['group'] ?? 'gu';
$allowedGroups = ['gu', 'om', 'gestao', 'po_acao', 'pi', 'nome_da_meta', 'classe_secao', 'grupo'];
if (!in_array($group_raw, $allowedGroups)) {
    $group_raw = 'gu'; // fallback seguro
}

$order = $req['order'] ?? 'total DESC';
$filters = $req['filters'] ?? [];
$extraCols_raw = $req['extraCols'] ?? [];

require_once 'auth.php';
$security = Auth::getSecurityFilter($pdo, $view);

$whereArgs = [];
$params = [];

// Mapa de Colunas por Tabela (Para Agrupamento)
$groupMap = [
    'tb_creditos_ano' => [
        'gu' => 'gu', 'om' => 'om', 'gestao' => 'gestao', 
        'po_acao' => 'po_acao', 'pi' => 'Plano Interno', 'nome_da_meta' => 'nome_da_meta', 
        'classe_secao' => 'classe_secao'
    ],
    'tb_rpnp' => [
        'gu' => 'gu', 'om' => 'om', 'gestao' => 'gestao', 
        'po_acao' => 'acao', 'pi' => 'Plano Interno', 'nome_da_meta' => 'nome_da_meta', 
        'classe_secao' => 'classe_secao'
    ],
    'tb_rpp' => [
        'gu' => 'gu', 'om' => 'om', 'gestao' => 'gestao', 
        'po_acao' => 'acao', 'pi' => 'Plano Interno', 'nome_da_meta' => 'nome_da_meta', 
        'classe_secao' => 'classe_secao'
    ]
];

$group = $groupMap[$view][$group_raw] ?? $group_raw;

// De-para de Colunas (Filtros)
$filterColsMap = [
    'tb_creditos_ano' => [
        'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'om' => 'om', 'ug' => 'ug',
        'acao' => 'po_acao', 'po' => 'po_codigo', 'pi' => 'Plano Interno', 'gestor_da_acao' => 'gestor_da_acao',
        'classe_secao' => 'classe_secao', 'grupo' => 'grupo', 'nd' => 'nd'
    ],
    'tb_rpnp' => [
        'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'om' => 'om', 'ug' => 'ug',
        'acao' => 'acao', 'po' => 'Plano Orçamentário', 'pi' => 'Plano Interno', 'gestor_da_acao' => 'gestor_da_acao',
        'classe_secao' => 'classe_secao', 'grupo' => 'grupo', 'nd' => 'nd'
    ],
    'tb_rpp' => [
        'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'om' => 'om', 'ug' => 'ug',
        'acao' => 'acao', 'po' => 'Plano Orçamentário', 'pi' => 'Plano Interno', 'gestor_da_acao' => 'gestor_da_acao',
        'classe_secao' => 'classe_secao', 'grupo' => 'grupo', 'nd' => 'nd'
    ]
];

foreach ($filters as $key => $vals) {
    if (!empty($vals) && is_array($vals)) {
        $col = $filterColsMap[$view][$key] ?? $key;
        $inMarks = str_repeat('?,', count($vals) - 1) . '?';
        $whereArgs[] = "`$col` IN ($inMarks)";
        foreach($vals as $v) $params[] = $v;
    }
}

$whereSQL = (count($whereArgs) > 0 ? 'WHERE ' . implode(' AND ', $whereArgs) : 'WHERE 1=1') . $security;

// Processar Colunas Extras de Identificação
$identCols = [['key' => 'label', 'label' => strtoupper(str_replace('_', ' ', $group))]];
$groupParts = ["`$group`"];
$selectIdent = ["`$group` as label"];

// Mapa reverso para labels bonitos das colunas extras
$extraLabelsMap = [
    'meta' => 'Meta', 'gestao' => 'Gestão', 'gu' => 'GU', 'om' => 'OM', 'ug' => 'UG',
    'acao' => 'Ação', 'po' => 'Plano Orçamentário', 'pi' => 'Plano Interno', 'gestor_da_acao' => 'Gestor da Ação',
    'classe_secao' => 'Classe/Seção', 'grupo' => 'Grupo', 'nd' => 'ND'
];

foreach($extraCols_raw as $ec) {
    if($ec === $group_raw) continue; // Pular se for a mesma do agrupamento principal
    $colDb = $filterColsMap[$view][$ec] ?? $ec;
    $label = $extraLabelsMap[$ec] ?? strtoupper(str_replace('_', ' ', $ec));
    
    $identCols[] = ['key' => $ec, 'label' => $label];
    $groupParts[] = "`$colDb`";
    $selectIdent[] = "`$colDb` as `$ec`";
}

// Definir Colunas de Valor baseadas na View
$rawCols = [];
if ($view === 'tb_creditos_ano') {
    $rawCols = [
        'disponivel' => 'Disponível',
        'empenhado' => 'Empenhado',
        'a_liquidar' => 'A Liquidar',
        'liquidado' => 'Liquidado',
        'total' => 'Total Recebido'
    ];
} elseif ($view === 'tb_rpnp') {
    $rawCols = [
        'a_liquidar' => 'A Liquidar',
        'liquidado' => 'Liquidado',
        'cancelado' => 'Cancelado',
        'total' => 'Total Inscrito'
    ];
} elseif ($view === 'tb_rpp') {
    $rawCols = [
        'a_pagar' => 'A Pagar',
        'pago' => 'Pago',
        'cancelado' => 'Cancelado',
        'total' => 'Total Inscrito'
    ];
}

$measures = $req['measures'] ?? array_keys($rawCols);
$valCols = [];
foreach($measures as $m) {
    if(isset($rawCols[$m])) {
        $valCols[] = ['key' => $m, 'label' => $rawCols[$m]];
    }
}

// Fallback para Ordenação se a coluna 'total' não estiver presente
if (strpos($order, 'total') !== false && !in_array('total', $measures)) {
    if (!empty($measures)) {
        $firstMeasure = $measures[0];
        $order = str_replace('total', $firstMeasure, $order);
    } else {
        $order = 'label ASC';
    }
}

$selectParts = [];
foreach($valCols as $vc) {
    if(isset($vc['key'])) $selectParts[] = "SUM(`{$vc['key']}`) as `{$vc['key']}`";
}

$q = "SELECT " . implode(', ', $selectIdent) . ", " . implode(', ', $selectParts) . " FROM `$view` $whereSQL GROUP BY " . implode(', ', $groupParts) . " ORDER BY $order";

try {
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Totais Gerais
    $totals = [];
    foreach($valCols as $vc) $totals[$vc['key']] = 0;
    foreach($data as $row) {
        foreach($valCols as $vc) $totals[$vc['key']] += (float)$row[$vc['key']];
    }

    echo json_encode([
        'data' => $data,
        'identColumns' => $identCols, // Nova chave para colunas de identificação
        'columns' => $valCols,
        'totals' => $totals,
        'groupLabel' => strtoupper(str_replace('_', ' ', $group))
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
