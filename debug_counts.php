<?php
require_once 'config/database.php';
$tabs = ['tb_cad_om', 'tb_cad_gu', 'tb_cad_gestao', 'tb_cad_classe'];
foreach($tabs as $t) {
    try {
        $q = "SELECT count(*) FROM `$t`";
        $c = $pdo->query($q)->fetchColumn();
        echo "$t: $c\n";
    } catch(Exception $e) { echo "$t: error -> " . $e->getMessage() . "\n"; }
}
?>
