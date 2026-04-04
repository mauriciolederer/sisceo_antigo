<?php
require_once 'auth.php';
Auth::requireAdmin();
require_once 'config/database.php';
require_once 'classes/SimpleXLSX.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die('Erro de segurança: Token de transação (CSRF) inválido ou expirado. Tente recarregar a página.');
    }
    
    if (isset($_FILES['arquivo_excel'])) {
    
    $file = $_FILES['arquivo_excel']['tmp_name'];
    
    if ( $xlsx = \Shuchkin\SimpleXLSX::parse($file) ) {
        
        $pdo->beginTransaction();
        
        try {
            $sheetNames = $xlsx->sheetNames();
            $tableMapping = [
                'nc' => 'tb_nc',
                'creditos_ano' => 'tb_creditos_ano',
                'rpnp' => 'tb_rpnp',
                'rpp' => 'tb_rpp',
                'saldos_a_liquidar' => 'tb_saldos_liquidar',
                'ne_com_itens' => 'tb_ne_itens'
            ];

            // Helper de Formatação Heurística
            function parseMoeda($val) {
                $v = str_replace(['R$', '%', ' '], '', $val);
                $v = str_replace('.', '', $v);
                $v = str_replace(',', '.', $v);
                return is_numeric($v) ? (float)$v : null;
            }

            function parseData($val) {
                if(empty($val)) return null;
                if (preg_match('/^\d{4}-\d{2}-\d{2}/', $val)) return substr($val, 0, 10);
                if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $val, $m)) {
                    return $m[3].'-'.$m[2].'-'.$m[1];
                }
                return null;
            }

            foreach($sheetNames as $index => $name) {
                $sheetKey = strtolower(trim($name));
                
                if (array_key_exists($sheetKey, $tableMapping)) {
                    $tabela = $tableMapping[$sheetKey];
                    
                    // Conforme combinado: Apagar os dados anteriores
                    $pdo->exec("TRUNCATE TABLE `$tabela`");
                    
                    $rows = $xlsx->rows($index);
                    if (count($rows) <= 1) continue; // Pula vazias
                    
                    $columnsCount = count($rows[0]);
                    
                    // Identificando o indice da Coluna META (para preservar o texto "Sem meta")
                    $metaIdx = -1;
                    foreach ($rows[0] as $cIdx => $cNome) {
                        if (stripos(trim($cNome), 'nome da meta') !== false || stripos(trim($cNome), 'meta') === 0) {
                            $metaIdx = $cIdx; break;
                        }
                    }
                    
                    // Preparar a Query Generica de INSERT PDO
                    $placeholders = rtrim(str_repeat('?,', $columnsCount), ',');
                    $stmt = $pdo->prepare("INSERT INTO `$tabela` VALUES (NULL, $placeholders)");

                    foreach($rows as $i => $r) {
                        if ($i == 0) continue; // Pula cabeçalho
                        
                        // Sanitize row columns based on count (padding if row is shorter)
                        $bindValues = [];
                        for($c=0; $c<$columnsCount; $c++) {
                            $val = isset($r[$c]) ? trim($r[$c]) : null;
                            
                            // Ignorar placeholders nulos mascarados do Excel
                            if (stripos((string)$val, 'Sem meta') !== false || trim((string)$val) === '-' || trim((string)$val) === '') {
                                if ($c === $metaIdx && stripos((string)$val, 'Sem meta') !== false) {
                                    $val = 'Sem meta'; // Preserva apenas para a string da META
                                } else {
                                    $val = null;
                                }
                            }
                            // Heurística Básica de Date
                            elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', (string)$val) || preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$val) || preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', (string)$val)) {
                                $val = parseData($val);
                            }
                            // Formatos Numéricos BRL ("1.234,56", "123,45", "R$ 10,00", "15,5%")
                            elseif (preg_match('/^-?(R\$\s?)?(\d{1,3}(\.\d{3})+|\d+),\d{1,6}%?$/', (string)$val)) {
                                $val = parseMoeda($val);
                            } 
                            // O MySQL fará coerção natural ou o PDO injetará adequadamente
                            $bindValues[] = $val == '' ? null : (string)$val;
                        }
                        
                        $stmt->execute($bindValues);
                    }
                }
            }
            
        }
        
        $pdo->commit();
        echo "<script>alert('Sucesso: Os dados do painel orçamentário foram devidamente substituídos pela nova carga.'); window.location.href='index.php';</script>";

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("Erro fatal processando a planilha: " . $e->getMessage());
    }
}
?>
