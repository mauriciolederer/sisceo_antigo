<?php
require_once 'auth.php';
Auth::requireAdmin();
require_once 'config/database.php';
require_once 'classes/SimpleXLSX.php';

// Funções movidas para fora para evitar erro de redeclaração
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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die('Erro de segurança: Token de transação (CSRF) inválido ou expirado.');
    }
    
    if (isset($_FILES['arquivo_excel']) && $_FILES['arquivo_excel']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['arquivo_excel']['tmp_name'];
        
        if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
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

                foreach($sheetNames as $index => $name) {
                    $sheetKey = strtolower(trim($name));
                    
                    if (array_key_exists($sheetKey, $tableMapping)) {
                        $tabela = $tableMapping[$sheetKey];
                        $pdo->exec("TRUNCATE TABLE `$tabela`");
                        
                        $rows = $xlsx->rows($index);
                        if (count($rows) <= 1) continue; 
                        
                        $columnsCount = count($rows[0]);
                        $metaIdx = -1;
                        foreach ($rows[0] as $cIdx => $cNome) {
                            if (stripos(trim($cNome), 'nome da meta') !== false || stripos(trim($cNome), 'meta') === 0) {
                                $metaIdx = $cIdx; break;
                            }
                        }
                        
                        $placeholders = rtrim(str_repeat('?,', $columnsCount), ',');
                        $stmt = $pdo->prepare("INSERT INTO `$tabela` VALUES (NULL, $placeholders)");

                        foreach($rows as $i => $r) {
                            if ($i == 0) continue; 
                            
                            $bindValues = [];
                            for($c=0; $c<$columnsCount; $c++) {
                                $val = isset($r[$c]) ? trim((string)$r[$c]) : null;
                                
                                if (stripos($val, 'Sem meta') !== false || $val === '-' || $val === '') {
                                    $val = ($c === $metaIdx && stripos($val, 'Sem meta') !== false) ? 'Sem meta' : null;
                                }
                                elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $val) || preg_match('/^\d{4}-\d{2}-\d{2}/', $val)) {
                                    $val = parseData($val);
                                }
                                elseif (preg_match('/^-?(R\$\s?)?(\d{1,3}(\.\d{3})+|\d+),\d{1,6}%?$/', $val)) {
                                    $val = parseMoeda($val);
                                } 
                                $bindValues[] = ($val === '') ? null : $val;
                            }
                            $stmt->execute($bindValues);
                        }
                    }
                }
                
                $pdo->commit();

                // Registrar data/hora do upload
                try {
                    $pdo->exec("INSERT INTO tb_configuracoes (chave, valor) VALUES ('ultimo_upload', NOW()) ON DUPLICATE KEY UPDATE valor = NOW(), atualizado_em = NOW()");
                } catch(Exception $e) { /* não crítico */ }

                echo "<script>alert('Sucesso: Dados atualizados.'); window.location.href='index.php';</script>";

            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                die("Erro fatal processando a planilha: " . $e->getMessage());
            } // <--- Chave que fecha o TRY e inicia o CATCH
        }
    }
}
?>
