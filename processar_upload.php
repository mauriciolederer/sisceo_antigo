<?php
require_once 'auth.php';
Auth::requireAdmin();
require_once 'config/database.php';

function parseMoeda($val) {
    if ($val === null || $val === '') return null;
    $v = str_replace(['R$', '%', ' '], '', (string)$val);
    
    // Identifica se é formato Brasileiro (tem vírgula)
    if (strpos($v, ',') !== false) {
        $v = str_replace('.', '', $v); // Remove pontos de milhar
        $v = str_replace(',', '.', $v); // Troca vírgula por ponto decimal
    }
    // Caso contrário, se tiver apenas ponto e for numérico, assume Americano (nativo do Excel)
    // Se tiver mais de um ponto e nenhuma vírgula, é Brasileiro mal formatado: 1.234.567
    elseif (substr_count($v, '.') > 1) {
        $v = str_replace('.', '', $v);
    }
    
    return is_numeric($v) ? (float)$v : null;
}

function parseData($val) {
    if(empty($val)) return null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $val)) return substr($val, 0, 10);
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $val, $m)) {
        return $m[3].'-'.$m[2].'-'.$m[1];
    }
    // Suporte a data numérica do Excel (Serial Date)
    if (is_numeric($val) && $val > 10000 && $val < 100000) {
        $unix = ($val - 25569) * 86400;
        return date('Y-m-d', $unix);
    }
    return null;
}

function normalizeHeader($str) {
    if (!$str) return '';
    $str = mb_strtolower((string)$str, 'UTF-8');
    $str = strtr($str, [
        'á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a',
        'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
        'ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o',
        'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u',
        'ç'=>'c'
    ]);
    return preg_replace('/[^a-z0-9]/', '', $str);
}

function getColumnLetter($index) {
    $letter = '';
    while ($index > 0) {
        $temp = ($index - 1) % 26;
        $letter = chr($temp + 65) . $letter;
        $index = ($index - $temp - 1) / 26;
    }
    return $letter;
}

function getTableMapping($table) {
    $mappings = [
        'tb_nc' => [
            'ugaux'=>'ug_aux', 'gestaomacro'=>'gestao_macro', 'gestao'=>'gestao', 'gu'=>'gu', 'om'=>'om', 'uge'=>'uge', 'nd'=>'nd', 'pi'=>'pi', 'uo'=>'uo', 
            'pofuncao'=>'po_funcao', 'posubfuncao'=>'po_subfuncao', 'poprograma'=>'po_programa', 'poacao'=>'po_acao', 'acao'=>'po_acao', 'pocodigo'=>'po_codigo', 'ponome'=>'po_nome',
            'rpcodigo'=>'rp_codigo', 'rpnome'=>'rp_nome', 'emissao'=>'emissao', 'nr'=>'nr', 'valor'=>'valor', 'obs'=>'obs', 
            'provisaorecebida'=>'provisao_recebida', 'creditodisponivel'=>'credito_disponivel', 'movimentacaoliqcreditos'=>'movimentacao_liq_creditos',
            'nomedameta'=>'nome_da_meta', 'meta'=>'nome_da_meta', 'projeto'=>'nome_da_meta',
            'classesecao'=>'classe_secao', 'grupo'=>'grupo', 'prazoparaempenho'=>'prazo_para_empenho', 'prazoaux'=>'prazo_aux', 'valorvisivel'=>'valor_visivel'
        ],
        'tb_creditos_ano' => [
            'meta'=>'nome_da_meta', 'nomedameta'=>'nome_da_meta', 'projeto'=>'nome_da_meta',
            'gestao'=>'gestao', 'gestaomacro'=>'gestao_macro', 'gu'=>'gu', 'om'=>'om', 'uge'=>'nd', 'ug'=>'ug', 'nd'=>'nd', 'pi'=>'pi',
            'classesecao'=>'classe_secao', 'grupo'=>'grupo', 'acao'=>'acao', 'po'=>'po_codigo', 'pocodigo'=>'po_codigo', 'ponome'=>'po_nome',
            'valor'=>'total', 'total'=>'total', 'ugaux'=>'ug_aux', 'ugr'=>'ugr', 'ptres'=>'ptres',
            'rpcodigo'=>'rp_codigo', 'rpnome'=>'rp_nome', 'disp'=>'disp', 'emliq'=>'em_liq', 'aliq'=>'a_liq', 'liqapag'=>'liq_a_pag', 'pago'=>'pago',
            'disponivel'=>'disponivel', 'empenhado'=>'empenhado', 'liquidado'=>'liquidado', 'aliquidar'=>'a_liquidar',
            'gestordaacao'=>'gestor_da_acao', 'metaliquidacao'=>'meta_liquidacao'
        ],
        'tb_rpnp' => [
            'ugaux'=>'ug_aux', 'gestaomacro'=>'gestao_macro', 'gestao'=>'gestao', 'gu'=>'gu', 'om'=>'om', 'ug'=>'ug', 'ugnome'=>'ug_nome', 
            'programa'=>'programa', 'acao'=>'acao', 'uo'=>'uo', 'pofuncao'=>'po_funcao', 'posubfuncao'=>'po_subfuncao', 'poprograma'=>'po_programa', 'poacao'=>'po_acao',
            'pocodigo'=>'po_codigo', 'ponome'=>'po_nome', 'ugr'=>'ugr', 'ptres'=>'ptres', 'pi'=>'pi', 'rpcodigo'=>'rp_codigo', 'rpnome'=>'rp_nome', 'nd'=>'nd',
            'aliquidar'=>'a_liquidar', 'emliquidacao'=>'em_liq', 'liquidadopagar'=>'liq_a_pag', 'pago'=>'pago', 'cancelado'=>'cancelado', 'total'=>'total',
            'liquidado'=>'liquidado', 'nomedameta'=>'nome_da_meta', 'meta'=>'nome_da_meta', 'gestordaacao'=>'gestor_da_acao',
            'metaliquidacao'=>'meta_liquidacao', 'classesecao'=>'classe_secao', 'grupo'=>'grupo'
        ],
        'tb_rpp' => [
            'ugaux'=>'ug_aux', 'gestaomacro'=>'gestao_macro', 'gestao'=>'gestao', 'gu'=>'gu', 'om'=>'om', 'ug'=>'ug', 'ugnome'=>'ug_nome', 
            'programa'=>'programa', 'acao'=>'acao', 'uo'=>'uo', 'pofuncao'=>'po_funcao', 'posubfuncao'=>'po_subfuncao', 'poprograma'=>'po_programa', 'poacao'=>'po_acao',
            'pocodigo'=>'po_codigo', 'ponome'=>'po_nome', 'ugr'=>'ugr', 'ptres'=>'ptres', 'pi'=>'pi', 'rpcodigo'=>'rp_codigo', 'rpnome'=>'rp_nome', 'nd'=>'nd',
            'apagar'=>'a_pagar', 'pago'=>'pago', 'cancelado'=>'cancelado', 'total'=>'total', 'nomedameta'=>'nome_da_meta', 'meta'=>'nome_da_meta',
            'gestordaacao'=>'gestor_da_acao', 'metaliquidacao'=>'meta_liquidacao', 'classesecao'=>'classe_secao', 'grupo'=>'grupo'
        ],
        'tb_saldos_liquidar' => [
            'gestaomacro'=>'gestao_macro', 'gestao'=>'gestao', 'gu'=>'gu', 'ug'=>'ug', 'emissaodane'=>'emissao_da_ne', 'diasate25fev26'=>'dias',
            'codug'=>'codug', 'om'=>'om', 'nrne'=>'nr_ne', 'datadane'=>'data_da_ne', 'cpfcnpjfavorecido'=>'cpf_cnpj_favorecido',
            'nomefavorecido'=>'nome_favorecido', 'descricaodane'=>'descricao_da_ne', 'ndsubitem'=>'nd_subitem', 'descricaodand'=>'descricao_da_nd', 'pi'=>'pi',
            'descricaodopi'=>'descricao_do_pi', 'uo'=>'uo', 'pofuncao'=>'po_funcao', 'posubfuncao'=>'po_subfuncao', 'poprograma'=>'po_programa', 'poacao'=>'po_acao',
            'pocodigo'=>'po_codigo', 'ponome'=>'po_nome', 'rpcodigo'=>'rp_codigo', 'rpnome'=>'rp_nome', 'saldoaliquidar'=>'saldo_a_liquidar',
            '30dias'=>'maior_que_30_dias', 'nomedameta'=>'nome_da_meta', 'meta'=>'nome_da_meta', 'grupo'=>'grupo', 'classesecao'=>'classe_secao'
        ],
        'tb_ne_itens' => [
            'gestaomacro'=>'gestao_macro', 'gestao'=>'gestao', 'gu'=>'gu', 'ug'=>'ug', 'codug'=>'codug', 'ugr'=>'ugr', 'nrne'=>'nr_ne', 
            'descricaodane'=>'descricao_da_ne', 'descricaone'=>'descricao_da_ne', 'datadane'=>'data_da_ne', 'datane'=>'data_da_ne', 'cpfcnpjfavorecido'=>'cpf_cnpj_favorecido', 'nomefavorecido'=>'nome_favorecido',
            'nd'=>'nd', 'descricaond'=>'descricao_nd', 'pi'=>'pi', 'descricaopi'=>'descricao_pi', 'uo'=>'uo', 'funcao'=>'funcao', 'subfuncao'=>'subfuncao',
            'programa'=>'programa', 'acao'=>'acao', 'codigodopo'=>'codigo_do_po', 'nomedopo'=>'nome_do_po', 'codigodoresultadoprimario'=>'codigo_do_resultado_primario',
            'nomedoresultadoprimario'=>'nome_do_resultado_primario', 'nritemdane'=>'nr_item_da_ne', 'itemdane'=>'nr_item_da_ne', 'nritemne'=>'nr_item_da_ne', 'nritem'=>'nr_item_da_ne',
            'descricaodoitemdane'=>'descricao_do_item_da_ne', 'descricaodoitem'=>'descricao_do_item_da_ne', 'descricaodoitemdaneformatado'=>'descricao_do_item_da_ne',
            'exerciciodoitemdane'=>'exercicio_do_item_da_ne', 'exerciciodoitem'=>'exercicio_do_item_da_ne', 'operacaodoitem'=>'operacao_do_item', 'qtedoitem'=>'qte_do_item', 
            'qtedoitemformatado'=>'qte_do_item_formatado', 'valordoitem'=>'valor_do_item', 'valordoitemformatado'=>'valor_do_item_formatado',
            'metrica'=>'metrica', 'valor'=>'valor', 'nomedameta'=>'nome_da_meta', 'meta'=>'nome_da_meta', 'grupo'=>'grupo', 'classesecao'=>'classe_secao',
            'totaldane'=>'total_da_ne', 'totalne'=>'total_da_ne', 'itemanulado'=>'item_anulado'
        ]
    ];
    return $mappings[$table] ?? [];
}

function isDecimalColumn($col) {
    return preg_match('/(valor|meta_|saldo|pago|pagar|credito|provisao|liq|disp|canc|total|qte|quantidade|qtd)/i', $col);
}

function processSheetXML($xmlContent, $pdo, $tabela, &$sharedStrings) {
    if (empty($xmlContent)) {
        throw new Exception("Erro interno: Conteúdo da planilha $tabela está vazio.");
    }
    
    $xml = new XMLReader();
    if (!$xml->xml($xmlContent)) {
        throw new Exception("Erro interno: Não foi possível processar a estrutura XML da tabela $tabela.");
    }
    
    $pdo->exec("TRUNCATE TABLE `$tabela`");
    
    $colMap = []; 
    $tableMapping = getTableMapping($tabela);
    $metaIdx = -1;
    $dateCols = [];
    
    $buffer = [];
    $scanned = 0;
    $maxScan = 60;
    
    // Função local para ler células de uma linha no XMLReader
    $readCells = function($xml) use (&$sharedStrings) {
        $cells = [];
        while ($xml->read()) {
            if ($xml->nodeType === XMLReader::ELEMENT && $xml->name === 'c') {
                $cellRef = $xml->getAttribute('r');
                $cellType = $xml->getAttribute('t');
                $value = '';
                while ($xml->read()) {
                    if ($xml->nodeType === XMLReader::ELEMENT && $xml->name === 'v') {
                        $value = $xml->readString();
                        break;
                    } elseif ($xml->nodeType === XMLReader::ELEMENT && $xml->name === 'is') {
                        while ($xml->read()) {
                            if ($xml->nodeType === XMLReader::ELEMENT && $xml->name === 't') {
                                $value = $xml->readString();
                                break;
                            }
                        }
                        break;
                    } elseif ($xml->nodeType === XMLReader::END_ELEMENT && $xml->name === 'c') {
                        break;
                    }
                }
                if ($cellType === 's' && isset($sharedStrings[(int)$value])) {
                    $value = $sharedStrings[(int)$value];
                }
                preg_match('/([A-Z]+)(\d+)/', $cellRef, $matches);
                if (isset($matches[1])) {
                    $colIdx = columnLetterToIndex($matches[1]);
                    $cells[$colIdx] = $value;
                }
            } elseif ($xml->nodeType === XMLReader::END_ELEMENT && $xml->name === 'row') {
                break;
            }
        }
        return $cells;
    };

    // Scouting Phase: Lê as primeiras linhas para achar o melhor cabeçalho
    while ($scanned < $maxScan && $xml->read()) {
        if ($xml->nodeType === XMLReader::ELEMENT && $xml->name === 'row') {
            $buffer[] = $readCells($xml);
            $scanned++;
        }
    }

    $bestScore = 0;
    $bestIdx = -1;
    $criticalTerms = ['valor', 'nr', 'emissao', 'datadane', 'nrne', 'nr_ne', 'meta', 'pi', 'nd'];
    
    foreach ($buffer as $idx => $row) {
        $score = 0;
        foreach ($row as $val) {
            $norm = normalizeHeader($val);
            if (isset($tableMapping[$norm])) {
                // Termos críticos valem mais para evitar falsos positivos nos cabeçalhos
                $weight = 1;
                foreach($criticalTerms as $term) {
                    if (stripos($norm, $term) !== false) {
                        $weight = 3;
                        break;
                    }
                }
                $score += $weight;
            }
        }
        if ($score > $bestScore) {
            $bestScore = $score;
            $bestIdx = $idx;
        }
    }

    if ($bestIdx === -1 || $bestScore < 3) {
        throw new Exception("Cabeçalho da tabela $tabela não encontrado com pontuação suficiente ($bestScore/3).");
    }

    // Configura o mapeamento a partir da linha vencedora
    $headerRow = $buffer[$bestIdx];
    $GLOBALS['lastHeaders'] = $headerRow;
    $GLOBALS['headerIdx'] = $bestIdx + 1; // 1-based para o usuário
    $mappedCols = []; // Para evitar duplicados na mesma linha
    foreach ($headerRow as $cIdx => $cNome) {
        $norm = normalizeHeader($cNome);
        if (isset($tableMapping[$norm])) {
            $dbCol = $tableMapping[$norm];
            // Se já mapeamos este campo do DB nesta linha, ignore as ocorrências seguintes
            // para evitar colisões no INSERT (comum em planilhas horizontais)
            if (in_array($dbCol, $mappedCols)) continue; 
            
            $colMap[$cIdx] = $dbCol;
            $mappedCols[] = $dbCol;
            
            if ($dbCol === 'nome_da_meta') $metaIdx = $cIdx;
            if (preg_match('/(data|emissao|vencimento)/i', $norm)) $dateCols[] = $cIdx;
        }
    }

    if (empty($colMap)) {
        throw new Exception("Não foi possível detectar colunas válidas. Melhor linha (#$bestIdx) teve $bestScore acertos, mas nenhum mapeável.");
    }

    $colsSql = implode('`, `', $colMap);
    $placeholders = rtrim(str_repeat('?,', count($colMap)), ',');
    $stmt = $pdo->prepare("INSERT INTO `$tabela` (`$colsSql`) VALUES ($placeholders)");

    // Processa o restante do buffer (após o cabeçalho)
    for ($i = $bestIdx + 1; $i < count($buffer); $i++) {
        processSingleRow($buffer[$i], $stmt, $colMap, $metaIdx, $dateCols);
    }

    // Continua processando o restante da planilha
    while ($xml->read()) {
        if ($xml->nodeType === XMLReader::ELEMENT && $xml->name === 'row') {
            processSingleRow($readCells($xml), $stmt, $colMap, $metaIdx, $dateCols);
        }
    }
    
    $xml->close();
}

function processSingleRow($cells, $stmt, $colMap, $metaIdx, $dateCols) {
    if (empty($cells) || empty($colMap)) return;
    $bindValues = [];
    foreach ($colMap as $cIdx => $dbCol) {
        $val = isset($cells[$cIdx]) ? trim((string)$cells[$cIdx]) : null;
        if ($val === '-' || $val === '' || stripos($val, 'Sem meta') !== false) {
            if ($cIdx !== $metaIdx) $val = null;
        }
        if ($val !== null) {
            if (in_array($cIdx, $dateCols) || strpos($dbCol, 'data') !== false || strpos($dbCol, 'emissao') !== false) {
                $val = parseData($val);
            } elseif (isDecimalColumn($dbCol)) {
                $val = parseMoeda($val);
                if ($val !== null) {
                    $cleaned = preg_replace('/[^0-9\.\-]/', '', (string)$val);
                    if (substr_count($cleaned, '.') > 1) {
                        $parts = explode('.', $cleaned);
                        $cleaned = array_shift($parts) . '.' . implode('', $parts);
                    }
                    $val = $cleaned === '' ? null : $cleaned;
                }
            } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $val) || preg_match('/^\d{4}-\d{2}-\d{2}/', $val)) {
                $val = parseData($val);
            }
        }
        $bindValues[] = $val;
    }

    try {
        $colsArr = array_values($colMap);
        $isDataRow = false; // Precisamos de pelo menos algum indício de que é uma linha de dados
        
        foreach ($bindValues as $idx => &$v) {
            $colName = $colsArr[$idx];
            
            // Proteção contra campos de texto muito longos
            if ($v !== null && !isDecimalColumn($colName) && strpos($colName, 'obs') === false && mb_strlen((string)$v, 'UTF-8') > 255) {
                $v = mb_substr((string)$v, 0, 255, 'UTF-8');
            }
            
            // Validação de Decimais
            if ($v !== null && isDecimalColumn($colName)) {
                $cleanV = preg_replace('/[^0-9\.\-]/', '', (string)$v);
                
                // Se o valor contiver o padrão de uma NC (ex: 2026NC000) e cair em coluna decimal, é metadado
                if (preg_match('/\d{4}[A-Z]{2}\d+/', (string)$v)) {
                    return; // Pula a linha silenciosamente
                }

                if (strlen($cleanV) > 15) {
                    return; // Pula a linha silenciosamente (provavelmente CNPJ ou NC deslocado)
                }
                
                // Se encontrarmos um número válido em uma coluna de valor/quantidade, é um forte indício de linha de dados
                if (is_numeric($cleanV) && (float)$cleanV != 0) {
                    $isDataRow = true; 
                }
            }
            
            // Outras checagens de "Não é dado"
            if ($v !== null && (strpos($colName, 'meta') !== false || strpos($colName, 'nr') !== false)) {
                 // Se o valor contiver palavras de cabeçalho (ex: "TOTAL", "SUBTOTAL"), pula
                 if (preg_match('/(TOTAL|SUBTOTAL|FILTRO|UG:|GESTAO:|GESTAO MACRO:|RELATORIO)/i', (string)$v)) {
                     return;
                 }
            }
        }
        
        // Se a tabela exige valores numéricos (NE Itens, Créditos) e não achamos nenhum valor não-zero
        // podemos estar numa linha de cabeçalho vazio ou separador.
        // Exceto se for uma linha com observação/descrição importante.
        
        $stmt->execute($bindValues);
    } catch (Exception $e) {
        $msg = $e->getMessage();
        // Se for erro de valor fora de range (1264) ou decimal incorreto (1366)
        // apenas ignoramos a linha, pois provavelmente é um metadado/cabeçalho interno da planilha SIAFI
        if (strpos($msg, '1264') !== false || strpos($msg, '1366') !== false) {
            return; 
        }

        $rowStr = implode(' | ', $bindValues);
        $mapStr = "";
        $headerRowIdx = ($GLOBALS['headerIdx'] ?? -1);
        foreach($colMap as $idx => $dbCol) {
            $letter = getColumnLetter($idx);
            $orig = $GLOBALS['lastHeaders'][$idx] ?? 'Col '.$idx; 
            $mapStr .= " [$letter: $orig -> $dbCol]";
        }
        throw new Exception($msg . " (Linha Cabeçalho: $headerRowIdx) | DADOS DA LINHA: $rowStr | MAPA DE COLUNAS: $mapStr");
    }
}

function columnLetterToIndex($letter) {
    $index = 0;
    $len = strlen($letter);
    for ($i = 0; $i < $len; $i++) {
        $index = $index * 26 + (ord($letter[$i]) - ord('A') + 1);
    }
    return $index;
}

function processXLSXStreaming($filePath, $pdo, $requestedTables, $chunkSize = 100) {
    // Normalizar caminho
    $filePath = str_replace('\\', '/', realpath($filePath));
    
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        throw new Exception("Não foi possível abrir o arquivo XLSX: $filePath");
    }
    
    // 1. Shared Strings (Streaming para evitar Out of Memory)
    $sharedStrings = [];
    $ssPath = 'zip://' . $filePath . '#xl/sharedStrings.xml';
    $reader = new XMLReader();
    if ($reader->open($ssPath)) {
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->name === 'si') {
                $text = '';
                $node = $reader->expand();
                if ($node) {
                    // Percorre filhos para capturar texto simples (t) ou formatado (r > t)
                    foreach ($node->childNodes as $child) {
                        if ($child->nodeName === 't') {
                            $text .= $child->nodeValue;
                        } elseif ($child->nodeName === 'r') {
                            foreach ($child->childNodes as $rChild) {
                                if ($rChild->nodeName === 't') {
                                    $text .= $rChild->nodeValue;
                                }
                            }
                        }
                    }
                }
                $sharedStrings[] = $text;
                $reader->next(); // Pula para o próximo si para economizar iterações
            }
        }
        $reader->close();
    }
    
    // 2. Mapeamento de Abas
    $workbookXml = $zip->getFromName('xl/workbook.xml');
    if (!$workbookXml) throw new Exception('Arquivo xl/workbook.xml não localizado.');
    
    $sheetInfo = [];
    if (preg_match_all('/<sheet [^>]*name="([^"]+)"[^>]*r:id="([^"]+)"/i', $workbookXml, $matches)) {
        foreach ($matches[1] as $i => $name) {
            $sheetInfo[strtolower(trim($name))] = $matches[2][$i];
        }
    }
    
    $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if (!$relsXml) throw new Exception('Relacionamentos da planilha não localizados.');
    
    $relPaths = [];
    if (preg_match_all('/<Relationship [^>]*Id="([^"]+)"[^>]*Target="([^"]+)"/i', $relsXml, $matches)) {
        foreach ($matches[1] as $i => $rId) {
            $target = $matches[2][$i];
            if (strpos($target, 'worksheets/') === 0) { $target = 'xl/' . $target; }
            $relPaths[$rId] = $target;
        }
    }
    
    $mapping = [
        'nc' => 'tb_nc',
        'creditos_ano' => 'tb_creditos_ano',
        'rpnp' => 'tb_rpnp',
        'rpp' => 'tb_rpp',
        'saldos_a_liquidar' => 'tb_saldos_liquidar',
        'ne_com_itens' => 'tb_ne_itens'
    ];
    
    $processedCount = 0;
    foreach ($sheetInfo as $name => $rId) {
        if (!isset($relPaths[$rId])) continue;
        
        $sheetFile = $relPaths[$rId];
        $targetTable = null;

        if (isset($mapping[$name])) {
            $targetTable = $mapping[$name];
        } elseif (stripos($name, 'ne') !== false && stripos($name, 'itens') !== false) {
            $targetTable = 'tb_ne_itens';
        }

        if ($targetTable) {
            $isRequested = false;
            foreach ($requestedTables as $req) {
                if ($mapping[$req] === $targetTable) { $isRequested = true; break; }
            }

            if ($isRequested) {
                // EXTRAÇÃO DIRETA PARA MEMÓRIA (Ignora zip:// wrapper)
                $xmlContent = $zip->getFromName($sheetFile);
                processSheetXML($xmlContent, $pdo, $targetTable, $sharedStrings);
                $processedCount++;
            }
        }
    }

    // Fallback NE
    if ($processedCount === 0 && count($requestedTables) === 1 && $requestedTables[0] === 'ne_com_itens') {
        foreach ($relPaths as $path) {
            if (strpos($path, 'xl/worksheets/sheet') !== false) {
                $xmlContent = $zip->getFromName($path);
                processSheetXML($xmlContent, $pdo, 'tb_ne_itens', $sharedStrings);
                $processedCount++;
                break;
            }
        }
    }

    if ($processedCount === 0) {
        $available = implode(', ', array_keys($sheetInfo));
        throw new Exception("Planilha não processada. Abas encontradas: [$available].");
    }
    
    $zip->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Aumentar limites para lidar com arquivos grandes (ex: 40MB NE)
    set_time_limit(600); // 10 minutos
    ini_set('memory_limit', '2048M'); // Aumentado para lidar com bases grandes (NE)

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die('Erro de segurança: Token de transação (CSRF) inválido ou expirado.');
    }
    
    $erros = [];
    
    if (!isset($_FILES['arquivo_principal']) || $_FILES['arquivo_principal']['error'] !== UPLOAD_ERR_OK) {
        $erros[] = 'Arquivo principal não enviado ou com erro.';
    }
    
    if (!isset($_FILES['arquivo_ne']) || $_FILES['arquivo_ne']['error'] !== UPLOAD_ERR_OK) {
        $erros[] = 'Arquivo NE não enviado ou com erro.';
    }
    
    if (!empty($erros)) {
        header('Location: upload_erro.php?msg=' . urlencode(implode(' ', $erros)));
        exit;
    }
    
    $pdo->beginTransaction();
    
    try {
        $filePrincipal = $_FILES['arquivo_principal']['tmp_name'];
        // Criar cópia com extensão .xlsx para garantir compatibilidade com wrapper zip:// no Windows
        $tempPrincipal = $filePrincipal . '_' . time() . '.xlsx';
        if (!move_uploaded_file($filePrincipal, $tempPrincipal)) {
            throw new Exception("Falha ao preparar arquivo principal para processamento.");
        }

        processXLSXStreaming($tempPrincipal, $pdo, ['nc', 'creditos_ano', 'rpnp', 'rpp', 'saldos_a_liquidar']);
        @unlink($tempPrincipal);
        
        $fileNE = $_FILES['arquivo_ne']['tmp_name'];
        $tempNE = $fileNE . '_' . time() . '.xlsx';
        if (!move_uploaded_file($fileNE, $tempNE)) {
            throw new Exception("Falha ao preparar arquivo NE para processamento.");
        }

        processXLSXStreaming($tempNE, $pdo, ['ne_com_itens']);
        @unlink($tempNE);
        
        $pdo->commit();

        try {
            $pdo->exec("INSERT INTO tb_configuracoes (chave, valor) VALUES ('ultimo_upload', NOW()) ON DUPLICATE KEY UPDATE valor = NOW(), atualizado_em = NOW()");
        } catch(Exception $e) { }

        header('Location: upload_sucesso.php');
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        // Limpeza em caso de erro
        if (isset($tempPrincipal)) @unlink($tempPrincipal);
        if (isset($tempNE)) @unlink($tempNE);
        
        header('Location: upload_erro.php?msg=' . urlencode($e->getMessage()));
        exit;
    }
}
?>