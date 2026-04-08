<?php
require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');

$req = json_decode(file_get_contents('php://input'), true);
if (!$req && !empty($_POST)) $req = $_POST;

$aba = isset($req['aba']) ? $req['aba'] : 'creditos_ano';
$table = $aba === 'rpnp' ? 'tb_rpnp' : 'tb_creditos_ano';
$filters = isset($req['filters']) ? $req['filters'] : [];

$colMap = [
    'gestao' => 'gestao', 'gu' => 'gu', 'om' => 'om', 'ug' => 'ug',
    'acao' => 'po_acao', 'po' => 'po_codigo', 'pi' => 'Plano Interno', 'gestor_da_acao' => 'gestor_da_acao',
    'classe_secao' => 'classe_secao', 'grupo' => 'grupo'
];

$whereArgs = [];
$params = [];
$whereSQL = "";

foreach ($filters as $k => $v) {
    if (isset($colMap[$k]) && is_array($v) && count($v) > 0) {
        $column = $colMap[$k];
        $qmarks = str_repeat('?,', count($v) - 1) . '?';
        $whereSQL .= ($whereSQL === "" ? "" : " AND ") . "`$column` IN ($qmarks)";
        foreach($v as $val) { $params[] = $val; }
    }
}
$whereSQL = ($whereSQL !== "") ? 'WHERE ' . $whereSQL : 'WHERE 1=1';
require_once 'auth.php';
$whereSQL .= Auth::getSecurityFilter($pdo, $table);

$caseSQL = "
CASE
  WHEN po_codigo = '0006' AND po_acao = '212B' AND pi LIKE 'E6SU%' THEN 'Alimentação'
  WHEN po_acao = '2865' THEN 'Suprimento de Fardamento'
  WHEN po_acao = '2919' THEN 'Fiscalização de Produtos Controlados'
  WHEN po_acao = '212O' THEN 'Movimentação'
  WHEN po_acao = '2004' THEN 'Saúde'
  WHEN po_acao IN ('219D', '20XH', '15F1', '21DO') THEN 'Engenharia'
  WHEN po_acao IN ('14T4', '14T5', '3138', '14LW', '13DB', '21D1') THEN 'PEE'
  WHEN rp_codigo IN ('6', '7', '8', '9') THEN 'Emenda Parlamentar'
  WHEN rp_codigo = '2' THEN 'Discricionária'
  ELSE 'Sem meta'
END
";

if ($aba === 'creditos_ano') {
    $q = "SELECT $caseSQL AS meta_grupo, om, SUM(empenhado) as s_emp, SUM(liquidado) as s_liq, SUM(total) as s_total FROM `$table` $whereSQL GROUP BY meta_grupo, om";
} else {
    $q = "SELECT $caseSQL AS meta_grupo, om, SUM(liquidado) as s_liq, SUM(total) as s_total FROM `$table` $whereSQL GROUP BY meta_grupo, om";
}

try {
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $dataRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]); exit;
}

// -------------------------------------------------------------
// Dicionário de Metas (Cronograma) - Via DB
// -------------------------------------------------------------
$targetsRaw = [];
$arrDatesMap = [];

try {
    $stmtMetas = $pdo->query("SELECT meta_grupo, data_limite, emp_cred, liq_cred, liq_rpnp FROM tb_metas_config ORDER BY meta_grupo, data_limite ASC");
    $metasDB = $stmtMetas->fetchAll(PDO::FETCH_ASSOC);
    foreach ($metasDB as $m) {
        $grupo = $m['meta_grupo'];
        if (!isset($targetsRaw[$grupo])) {
            $targetsRaw[$grupo] = [];
        }
        $targetsRaw[$grupo][] = [
            'date' => $m['data_limite'],
            'emp_cred' => (float)$m['emp_cred'],
            'liq_cred' => (float)$m['liq_cred'],
            'liq_rpnp' => (float)$m['liq_rpnp']
        ];
        $arrDatesMap[$m['data_limite']] = $m['data_limite'];
    }
} catch (Exception $e) {
    // Fallback vazio
}

$arrDates = array_values($arrDatesMap);
sort($arrDates);

$months_pt = ['01'=>'JAN', '02'=>'FEV', '03'=>'MAR', '04'=>'ABR', '05'=>'MAI', '06'=>'JUN', '07'=>'JUL', '08'=>'AGO', '09'=>'SET', '10'=>'OUT', '11'=>'NOV', '12'=>'DEZ'];
$dates_labels = [];
foreach ($arrDates as $d) {
    $parts = explode('-', $d);
    $mes = $parts[0] ?? '01';
    $dia = $parts[1] ?? '01';
    $dates_labels[] = $dia . '_' . ($months_pt[$mes] ?? 'MÊS');
}

$time_now = strtotime(date('Y-m-d'));
$past_idx = -1;
$next_idx = 0;
$c = count($arrDates);

if ($c > 0) {
    for ($i=0; $i<$c; $i++) {
        $t_time = strtotime(date('Y').'-'.$arrDates[$i]);
        if ($time_now > $t_time) {
            $past_idx = $i;
            $next_idx = ($i + 1 < $c) ? $i + 1 : $c - 1;
        } else {
            $next_idx = $i;
            break;
        }
    }
}

// Emenda Parlamentar e Sem Meta não têm meta definida na mesma tabela explícita, pode-se tratar como vazio ou sumir o chart
// Agrupar dados
$result = [];

foreach ($dataRaw as $d) {
    if (!isset($result[$d['meta_grupo']])) {
        $result[$d['meta_grupo']] = [];
    }
    
    $s_tot = (float)$d['s_total'];
    $s_emp = isset($d['s_emp']) ? (float)$d['s_emp'] : 0;
    $s_liq = isset($d['s_liq']) ? (float)$d['s_liq'] : 0;
    
    $p_emp = $s_tot > 0 ? ($s_emp / $s_tot) * 100 : 0;
    $p_liq = $s_tot > 0 ? ($s_liq / $s_tot) * 100 : 0;
    
    $result[$d['meta_grupo']][] = [
        'om' => $d['om'] ?: 'Sem OM',
        'pct_emp' => round($p_emp, 2),
        'pct_liq' => round($p_liq, 2)
    ];
}

// Ordenar grupos pela ordem desejada
$groupOrder = [
    'Discricionária' => 1,
    'Alimentação' => 2,
    'Suprimento de Fardamento' => 3,
    'Fiscalização de Produtos Controlados' => 4,
    'Movimentação' => 5,
    'Saúde' => 6,
    'Engenharia' => 7,
    'PEE' => 8,
    'Emenda Parlamentar' => 9,
    'Sem meta' => 10,
];
$sortedResult = [];
foreach (array_keys($groupOrder) as $g) {
    if (isset($result[$g])) {
        $sortedResult[$g] = $result[$g];
    }
}
// Adicionar eventuais grupos não mapeados no final
foreach ($result as $g => $data) {
    if (!isset($sortedResult[$g])) {
        $sortedResult[$g] = $data;
    }
}

// Ordenar OMs (Decrescente pelo percentual baseado na Aba)
foreach($sortedResult as $g => &$oms) {
    usort($oms, function($a, $b) use($aba) {
        return $b['pct_emp'] <=> $a['pct_emp'];
    });
}
unset($oms);

echo json_encode([
    'data' => $sortedResult,
    'timeline' => [
        'past_idx' => $past_idx,
        'next_idx' => $next_idx,
        'labels'   => $dates_labels,
        'dates'    => $arrDates
    ],
    'targets' => $targetsRaw
]);
?>
