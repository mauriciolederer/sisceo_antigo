<?php
require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');

$filtros = json_decode(file_get_contents('php://input'), true);
if (!$filtros) $filtros = $_POST;

$whereArgs = [];
$params = [];

$filterCols = [
    'meta' => 'nome_da_meta', 'gestao' => 'gestao', 'gu' => 'gu', 'om' => 'om', 'ug' => 'ug',
    'acao' => 'po_acao', 'po' => 'po_codigo', 'pi' => 'pi', 'gestor_da_acao' => 'gestor_da_acao',
    'classe_secao' => 'classe_secao', 'grupo' => 'grupo', 'nd' => 'nd'
];

foreach ($filterCols as $key => $column) {
    if (!empty($filtros[$key]) && is_array($filtros[$key])) {
        $inMarks = str_repeat('?,', count($filtros[$key]) - 1) . '?';
        $whereArgs[] = "`$column` IN ($inMarks)";
        foreach($filtros[$key] as $val) $params[] = $val;
    }
}

$whereSQL = count($whereArgs) > 0 ? 'WHERE ' . implode(' AND ', $whereArgs) : 'WHERE 1=1';
require_once 'auth.php';
$whereSQL .= Auth::getSecurityFilter($pdo);

// Consultas
$qCreditos = "SELECT SUM(disponivel + empenhado) as receb, SUM(disponivel) as disp, SUM(empenhado) as emp, SUM(a_liquidar) as aliq, SUM(liquidado) as liq FROM tb_creditos_ano $whereSQL";
$sCred = $pdo->prepare($qCreditos); $sCred->execute($params); $rCred = $sCred->fetch(PDO::FETCH_ASSOC);

$qRPNP = "SELECT SUM(total) as insc, SUM(a_liquidar) as aliq, SUM(liquidado) as liq, SUM(cancelado) as canc FROM tb_rpnp $whereSQL";
$sRPNP = $pdo->prepare($qRPNP); $sRPNP->execute($params); $rRPNP = $sRPNP->fetch(PDO::FETCH_ASSOC);

$qRPP = "SELECT SUM(total) as insc, SUM(a_pagar) as apag, SUM(pago) as pago, SUM(cancelado) as canc FROM tb_rpp $whereSQL";
$sRPP = $pdo->prepare($qRPP); $sRPP->execute($params); $rRPP = $sRPP->fetch(PDO::FETCH_ASSOC);

// Helpers
function moeda($v) { return number_format((float)$v, 2, ',', '.'); }
function pct($part, $total) { return $total > 0 ? number_format(($part / $total) * 100, 2, ',', '.') . '%' : '0,00%'; }

$res = [
    'kpis' => [
        'cred_receb' => moeda($rCred['receb']),
        'cred_disp' => moeda($rCred['disp']),
        'cred_disp_pct' => pct($rCred['disp'], $rCred['receb']) . ' do total',
        'cred_emp' => moeda($rCred['emp']),
        'cred_emp_pct' => pct($rCred['emp'], $rCred['receb']) . ' do total',
        'cred_aliq' => moeda($rCred['aliq']),
        'cred_aliq_pct' => pct($rCred['aliq'], $rCred['receb']) . ' do total',
        'cred_liq' => moeda($rCred['liq']),
        'cred_liq_pct' => pct($rCred['liq'], $rCred['receb']) . ' do total',
        
        'rpnp_insc' => moeda($rRPNP['insc']),
        'rpnp_aliq' => moeda($rRPNP['aliq']),
        'rpnp_aliq_pct' => pct($rRPNP['aliq'], $rRPNP['insc']) . ' do total',
        'rpnp_liq' => moeda($rRPNP['liq']),
        'rpnp_liq_pct' => pct($rRPNP['liq'], $rRPNP['insc']) . ' do total',
        'rpnp_canc' => moeda($rRPNP['canc']),
        'rpnp_canc_pct' => pct($rRPNP['canc'], $rRPNP['insc']) . ' do total',
        
        'rpp_insc' => moeda($rRPP['insc']),
        'rpp_apag' => moeda($rRPP['apag']),
        'rpp_apag_pct' => pct($rRPP['apag'], $rRPP['insc']) . ' do total',
        'rpp_pago' => moeda($rRPP['pago']),
        'rpp_pago_pct' => pct($rRPP['pago'], $rRPP['insc']) . ' do total',
        'rpp_canc' => moeda($rRPP['canc']),
        'rpp_canc_pct' => pct($rRPP['canc'], $rRPP['insc']) . ' do total'
    ],
    'charts' => [
        'pCred1' => [ ['name' => 'Disponível', 'y' => (float)$rCred['disp']], ['name' => 'Empenhado', 'y' => (float)$rCred['emp']] ],
        'pCred2' => [ ['name' => 'A Liquidar', 'y' => (float)$rCred['aliq']], ['name' => 'Liquidado', 'y' => (float)$rCred['liq']] ],
        'pRPNP' => [ ['name' => 'A Liquidar', 'y' => (float)$rRPNP['aliq']], ['name' => 'Liquidado', 'y' => (float)$rRPNP['liq']] ],
        'pRPP' => [ ['name' => 'A Pagar', 'y' => (float)$rRPP['apag']], ['name' => 'Pago', 'y' => (float)$rRPP['pago']] ]
    ]
];

echo json_encode($res);
?>
