<?php
ob_start();
@ini_set('output_buffering', 0);
@ini_set('memory_limit', '2048M');
set_time_limit(1800);

require_once 'config/database.php';
require_once 'classes/SimpleXLSX.php';
use Shuchkin\SimpleXLSX;

function parseMoeda($val) {
    if ($val === null || $val === '') return null;
    $v = str_replace(['R$', '%', ' '], '', (string)$val);
    if (strpos($v, ',') !== false) {
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
    }
    $v = trim($v);
    return $v === '' ? null : (float)$v;
}

function parseData($val) {
    if (empty($val)) return null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $val)) return $val;
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $val, $m)) {
        return $m[3].'-'.$m[2].'-'.$m[1];
    }
    return null;
}

$FIELD_MAP = [
    'tb_nc' => [
        'UG aux'=>'ug_aux', 'GESTÃO MACRO'=>'gestao_macro', 'GESTÃO'=>'gestao', 'GU'=>'gu',
        'OM'=>'om', 'UGE'=>'uge', 'ND'=>'nd', 'PI'=>'pi', 'UO'=>'uo', 'PO FUNÇÃO'=>'po_funcao',
        'PO SUBFUNÇÃO'=>'po_subfuncao', 'PO PROGRAMA'=>'po_programa', 'PO AÇÃO'=>'po_acao',
        'PO CÓDIGO'=>'po_codigo', 'PO NOME'=>'po_nome', 'RP CÓDIGO'=>'rp_codigo', 'RP NOME'=>'rp_nome',
        'EMISSÃO'=>'emissao', 'NR'=>'nr', 'VALOR'=>'valor', 'OBS'=>'obs',
        'PROVISAO RECEBIDA'=>'provisao_recebida', 'CREDITO DISPONIVEL'=>'credito_disponivel',
        'MOVIMENTACAO LIQ. CREDITOS'=>'movimentacao_liq_creditos', 'NOME DA META'=>'nome_da_meta',
        'CLASSE/SEÇÃO'=>'classe_secao', 'GRUPO'=>'grupo', 'PRAZO PARA EMPENHO'=>'prazo_para_empenho',
        'PRAZO AUX'=>'prazo_aux', 'VALOR VISÍVEL'=>'valor_visivel'
    ],
    'tb_creditos_ano' => [
        'UG aux'=>'ug_aux', 'GESTÃO MACRO'=>'gestao_macro', 'GESTÃO'=>'gestao', 'GU'=>'gu', 'OM'=>'om',
        'UG'=>'ug', 'UG NOME'=>'ug_nome', 'PROGRAMA'=>'programa', 'AÇÃO'=>'acao', 'UO'=>'uo',
        'PO FUNÇÃO'=>'po_funcao', 'PO SUBFUNÇÃO'=>'po_subfuncao', 'PO PROGRAMA'=>'po_programa',
        'PO AÇÃO'=>'po_acao', 'PO CÓDIGO'=>'po_codigo', 'PO NOME'=>'po_nome', 'UGR'=>'ugr',
        'PTRES'=>'ptres', 'PI'=>'pi', 'RP CÓDIGO'=>'rp_codigo', 'RP NOME'=>'rp_nome',
        'ND'=>'nd', 'DISP'=>'disp', 'EM LIQ'=>'em_liq', 'A LIQ'=>'a_liq', 'LIQ A PAG'=>'liq_a_pag',
        'PAGO'=>'pago', 'TOTAL'=>'total', 'DISPONÍVEL'=>'disponivel', 'EMPENHADO'=>'empenhado',
        'LIQUIDADO'=>'liquidado', 'A LIQUIDAR'=>'a_liquidar', 'NOME DA META'=>'nome_da_meta',
        'GESTOR DA AÇÃO'=>'gestor_da_acao', 'META EMPENHO'=>'meta_empenho', 'META LIQUIDAÇÃO'=>'meta_liquidacao',
        'CLASSE/SEÇÃO'=>'classe_secao', 'GRUPO'=>'grupo', 'PRAZO PARA EMPENHO'=>'prazo_para_empenho',
        'PRAZO AUX'=>'prazo_aux', 'Auxiliar'=>'auxiliar', 'PDR Log'=>'pdr_log'
    ],
    'tb_rpnp' => [
        'UG aux'=>'ug_aux', 'GESTÃO MACRO'=>'gestao_macro', 'GESTÃO'=>'gestao', 'GU'=>'gu', 'OM'=>'om',
        'UG'=>'ug', 'UG NOME'=>'ug_nome', 'PROGRAMA'=>'programa', 'AÇÃO'=>'acao', 'UO'=>'uo',
        'PO FUNÇÃO'=>'po_funcao', 'PO SUBFUNÇÃO'=>'po_subfuncao', 'PO PROGRAMA'=>'po_programa',
        'PO AÇÃO'=>'po_acao', 'PO CÓDIGO'=>'po_codigo', 'PO NOME'=>'po_nome', 'UGR'=>'ugr',
        'PTRES'=>'ptres', 'PI'=>'pi', 'RP CÓDIGO'=>'rp_codigo', 'RP NOME'=>'rp_nome',
        'ND'=>'nd', 'A LIQ'=>'a_liq', 'EM LIQ'=>'em_liq', 'LIQ A PAG'=>'liq_a_pag',
        'PAGO'=>'pago', 'CANC'=>'canc', 'TOTAL'=>'total', 'A LIQUIDAR'=>'a_liquidar',
        'LIQUIDADO'=>'liquidado', 'CANCELADO'=>'cancelado', 'NOME DA META'=>'nome_da_meta',
        'GESTOR DA AÇÃO'=>'gestor_da_acao', 'META LIQUIDAÇÃO'=>'meta_liquidacao',
        'CLASSE/SEÇÃO'=>'classe_secao', 'GRUPO'=>'grupo'
    ],
    'tb_rpp' => [
        'UG aux'=>'ug_aux', 'GESTÃO MACRO'=>'gestao_macro', 'GESTÃO'=>'gestao', 'GU'=>'gu', 'OM'=>'om',
        'UG'=>'ug', 'UG NOME'=>'ug_nome', 'PROGRAMA'=>'programa', 'AÇÃO'=>'acao', 'UO'=>'uo',
        'PO FUNÇÃO'=>'po_funcao', 'PO SUBFUNÇÃO'=>'po_subfuncao', 'PO PROGRAMA'=>'po_programa',
        'PO AÇÃO'=>'po_acao', 'PO CÓDIGO'=>'po_codigo', 'PO NOME'=>'po_nome', 'UGR'=>'ugr',
        'PTRES'=>'ptres', 'PI'=>'pi', 'RP CÓDIGO'=>'rp_codigo', 'RP NOME'=>'rp_nome',
        'ND'=>'nd', 'A PAGAR'=>'a_pagar', 'PAGO'=>'pago', 'CANCELADO'=>'cancelado', 'TOTAL'=>'total',
        'NOME DA META'=>'nome_da_meta', 'GESTOR DA AÇÃO'=>'gestor_da_acao',
        'CLASSE/SEÇÃO'=>'classe_secao', 'GRUPO'=>'grupo'
    ],
    'tb_saldos_liquidar' => [
        'GESTÃO MACRO'=>'gestao_macro', 'GESTÃO'=>'gestao', 'GUNID'=>'gu_macro', 'UG'=>'ug',
        'EMISSÃO DA NE'=>'emissao_da_ne', 'DIAS ATÉ 25 FEV 26'=>'dias', 'GU'=>'gu', 'CODUG'=>'codug',
        'OM'=>'om', 'Nr NE'=>'nr_ne', 'DATA DA NE'=>'data_da_ne', 'CPF/CNPJ FAVORECIDO'=>'cpf_cnpj_favorecido',
        'NOME FAVORECIDO'=>'nome_favorecido', 'DESCRIÇÃO DA NE'=>'descricao_da_ne', 'ND/SUBITEM'=>'nd_subitem',
        'DESCRIÇÃO DA ND'=>'descricao_da_nd', 'PI'=>'pi', 'DESCRIÇÃO DO PI'=>'descricao_do_pi', 'UO'=>'uo',
        'PO FUNÇÃO'=>'po_funcao', 'PO SUBFUNÇÃO'=>'po_subfuncao', 'PO PROGRAMA'=>'po_programa',
        'PO AÇÃO'=>'po_acao', 'PO CÓDIGO'=>'po_codigo', 'PO NOME'=>'po_nome',
        'RP CÓDIGO'=>'rp_codigo', 'RP NOME'=>'rp_nome', 'SALDO A LIQUIDAR'=>'saldo_a_liquidar',
        '> 30 dias'=>'maior_que_30_dias', 'NOME DA META'=>'nome_da_meta', 'GRUPO'=>'grupo',
        'CLASSE/SEÇÃO'=>'classe_secao'
    ],
    'tb_ne_itens' => [
        'GESTÃO MACRO'=>'gestao_macro', 'GESTÃO'=>'gestao', 'GU'=>'gu', 'UG'=>'ug',
        'CODUG'=>'codug', 'UGR'=>'ugr', 'NR NE'=>'nr_ne', 'DESCRIÇÃO DA NE'=>'descricao_da_ne',
        'DATA DA NE'=>'data_da_ne', 'CPF/CNPJ FAVORECIDO'=>'cpf_cnpj_favorecido', 'NOME FAVORECIDO'=>'nome_favorecido',
        'ND'=>'nd', 'DESCRIÇÃO ND'=>'descricao_nd', 'PI'=>'pi', 'DESCRIÇÃO PI'=>'descricao_pi',
        'UO'=>'uo', 'FUNÇÃO'=>'funcao', 'SUBFUNÇÃO'=>'subfuncao', 'PROGRAMA'=>'programa',
        'AÇÃO'=>'acao', 'CÓDIGO DO PO'=>'codigo_do_po', 'NOME DO PO'=>'nome_do_po',
        'CÓDIGO DO RESULTADO PRIMÁRIO'=>'codigo_do_resultado_primario', 'NOME DO RESULTADO PRIMÁRIO'=>'nome_do_resultado_primario',
        'NR ITEM DA NE'=>'nr_item_da_ne', 'DESCRIÇÃO DO ITEM DA NE'=>'descricao_do_item_da_ne',
        'EXERCÍCIO DO ITEM DA NE'=>'exercicio_do_item_da_ne', 'OPERAÇÃO DO ITEM'=>'operacao_do_item',
        'QTE DO ITEM'=>'qte_do_item', 'VALOR DO ITEM'=>'valor_do_item', 'MÉTRICA'=>'metrica',
        'VALOR'=>'valor', 'NOME DA META'=>'nome_da_meta', 'CLASSE/SEÇÃO'=>'classe_secao',
        'GRUPO'=>'grupo', 'QTE DO ITEM FORMATADO'=>'qte_do_item_formatado', 'VALOR DO ITEM FORMATADO'=>'valor_do_item_formatado',
        'TOTAL DA NE'=>'total_da_ne', 'ITEM ANULADO'=>'item_anulado'
    ]
];

$SHEET_MAP = [
    'tb_nc' => 'nc',
    'tb_creditos_ano' => 'creditos_ano',
    'tb_rpnp' => 'rpnp',
    'tb_rpp' => 'rpp',
    'tb_saldos_liquidar' => 'saldos_a_liquidar',
    'tb_ne_itens' => 'ne_com_itens'
];

echo "Iniciando upload...<br>\n";

$totalRegistros = 0;

if (isset($_FILES['arquivo_principal']) && $_FILES['arquivo_principal']['error'] === UPLOAD_ERR_OK) {
    $tmp = $_FILES['arquivo_principal']['tmp_name'] . '_' . time() . '.xlsx';
    move_uploaded_file($_FILES['arquivo_principal']['tmp_name'], $tmp);
    $arquivoPrincipal = $_FILES['arquivo_principal']['name'];
    
    foreach (['tb_nc', 'tb_creditos_ano', 'tb_rpnp', 'tb_rpp', 'tb_saldos_liquidar'] as $table) {
        $sheet = $SHEET_MAP[$table];
        echo "Processando $table (sheet: $sheet)...<br>\n";
        $pdo->exec("TRUNCATE TABLE `$table`");
        $totalRegistros += processTableSimpleXLSX($tmp, $sheet, $table);
    }
    @unlink($tmp);
}

$arquivoNE = '';
if (!empty($_FILES['arquivo_ne']) && $_FILES['arquivo_ne']['error'] === UPLOAD_ERR_OK && $_FILES['arquivo_ne']['size'] > 0) {
    $tmp2 = $_FILES['arquivo_ne']['tmp_name'] . '_' . time() . '.xlsx';
    move_uploaded_file($_FILES['arquivo_ne']['tmp_name'], $tmp2);
    $arquivoNE = $_FILES['arquivo_ne']['name'];
    
    echo "Processando tb_ne_itens...<br>\n";
    $pdo->exec("TRUNCATE TABLE `tb_ne_itens`");
    $totalRegistros += processTableSimpleXLSX($tmp2, 'ne_com_itens', 'tb_ne_itens');
    @unlink($tmp2);
}

$pdo->exec("INSERT INTO tb_configuracoes (chave, valor) VALUES ('ultimo_upload', NOW()) ON DUPLICATE KEY UPDATE valor = NOW()");

$stmtHist = $pdo->prepare("INSERT INTO tb_upload_historico (data_hora, arquivo_principal, arquivo_ne, status, registros) VALUES (NOW(), ?, ?, 'concluido', ?)");
$stmtHist->execute([$arquivoPrincipal ?? '', $arquivoNE ?? '', $totalRegistros]);

while (ob_get_level()) ob_end_clean();
header('Location: upload_sucesso.php');
exit;

function processTableSimpleXLSX($file, $sheetName, $table) {
    global $pdo, $FIELD_MAP;
    
    $xlsx = SimpleXLSX::parse($file);
    
    $sheetIdx = null;
    for ($i = 0; $i < $xlsx->sheetsCount(); $i++) {
        if ($xlsx->sheetName($i) === $sheetName) {
            $sheetIdx = $i;
            break;
        }
    }
    
    if ($sheetIdx === null) {
        echo "Sheet $sheetName não encontrado<br>\n";
        return 0;
    }
    
    $fieldMap = $FIELD_MAP[$table] ?? [];
    $headerNames = array_values($fieldMap);
    
    $colIndexMap = null;
    $rowNum = 0;
    $count = 0;
    $errCount = 0;
    $numCols = count($headerNames);
    $batchSize = ($numCols > 35) ? 20 : 50;
    $batch = [];
    
    $rows = $xlsx->rows($sheetIdx);
    
    if (empty($rows)) {
        echo "Sheet $sheetName vazio<br>\n";
        return 0;
    }
    
    $totalRows = count($rows);
    echo "Total de linhas no sheet: $totalRows<br>\n";
    
    $rowNum = 0;
    $maxRows = 600000;
    $processed = 0;
    foreach ($rows as $rowData) {
        if ($rowNum === 0) {
            foreach ($rowData as $idx => $excelHeader) {
                if (isset($fieldMap[$excelHeader])) {
                    $colIndexMap[$fieldMap[$excelHeader]] = $idx;
                }
            }
            if (empty($colIndexMap)) {
                echo "ERRO: Nenhum mapeamento para $table!<br>\n";
                return 0;
            }
            echo "($table: " . count($rowData) . " cols, " . count($colIndexMap) . " mapeadas)<br>\n";
            $rowNum++;
            continue;
        }
        
        if (count(array_filter($rowData, function($v) { return $v !== null && $v !== ''; })) < 3) {
            $rowNum++;
            continue;
        }
        
        $row = [];
        foreach ($headerNames as $fname) {
            $v = $rowData[$colIndexMap[$fname]] ?? null;
            if ($v && $v !== '') {
                if (stripos($fname, 'data') !== false || stripos($fname, 'emissao') !== false) {
                    $v = parseData($v);
                } elseif (preg_match('/(valor|meta_|saldo|pago|pagar|credito|provisao|liq|disp|canc|total|qte)/i', $fname)) {
                    $v = parseMoeda($v);
                }
            } else {
                $v = null;
            }
            $row[] = $v;
        }
        
        $batch[] = $row;
        
        if (count($batch) >= $batchSize) {
            try {
                $cols = implode(', ', $headerNames);
                $placeholders = rtrim(str_repeat('?,', $numCols), ',');
                $sql = "INSERT INTO `$table` ($cols) VALUES ($placeholders)";
                $stmt = $pdo->prepare($sql);
                $pdo->beginTransaction();
                foreach ($batch as $r) {
                    try {
                        $stmt->execute($r);
                        $count++;
                    } catch (Exception $e2) {
                    }
                }
                $pdo->commit();
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($errCount < 5) {
                    echo "ERRO batch $table: " . $e->getMessage() . "<br>\n";
                    $errCount++;
                }
            }
            $batch = [];
            echo "[$count] ";
            
            if ($processed % 1000 === 0) {
                echo "*";
            }
            
            if ($errCount >= 5) {
                echo "<b> Muitos erros.Abortando...</b><br>\n";
                return $count;
            }
        }
        
        $rowNum++;
        $processed++;
        
        if ($processed >= $maxRows) {
            echo "<br>LIMITE DE $maxRows linhas atingido!<br>\n";
            break;
        }
    }
    
    if (!empty($batch)) {
        try {
            $cols = implode(', ', $headerNames);
            $placeholders = rtrim(str_repeat('?,', $numCols), ',');
            $sql = "INSERT INTO `$table` ($cols) VALUES ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $pdo->beginTransaction();
            foreach ($batch as $r) {
                try {
                    $stmt->execute($r);
                    $count++;
                } catch (Exception $e2) {
                }
            }
            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($count < 3) echo "ERRO final $table: " . $e->getMessage() . "<br>\n";
        }
    }
    
    echo "<b>$table: $count linhas</b><br>\n";
    return $count;
}