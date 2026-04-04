<?php

$files = ['nc.php', 'creditos_ano.php', 'rpnp.php', 'rpp.php', 'saldos_a_liquidar.php', 'ne_com_itens.php'];

foreach ($files as $file) {
    if (!file_exists($file)) continue;
    $content = file_get_contents($file);
    
    // Change if(type === 'display') or if (type === 'display') to if (type === 'display' || type === 'export') for dates.
    // Notice that money render also has if(type === 'display').
    // Let's accurately target the date renders.
    // In files rpnp, rpp, saldos:
    $content = str_replace("if(type === 'display') { let p = data.split('-');", "if(type === 'display' || type === 'export' || type === 'filter') { let p = data.split('-');", $content);
    
    // In files nc, creditos:
    $content = str_replace("if (type === 'display') {\r\n                            let parts = data.split('-');", "if (type === 'display' || type === 'export' || type === 'filter') {\r\n                            let parts = data.split('-');", $content);
    $content = str_replace("if (type === 'display') {\n                            let parts = data.split('-');", "if (type === 'display' || type === 'export' || type === 'filter') {\n                            let parts = data.split('-');", $content);
    $content = str_replace("if(type === 'display') { let parts = data.split('-');", "if(type === 'display' || type === 'export' || type === 'filter') { let parts = data.split('-');", $content);

    // Also what about ne_com_itens.php?
    // It has "let p = data.split('-');" or "let parts"?
    
    file_put_contents($file, $content);
    echo "Updated dates in $file\n";
}

// Now relatorios.php for Money
$file = 'relatorios.php';
if (file_exists($file)) {
    $content = file_get_contents($file);
    $content = str_replace(
        "function renderMoney(v) { return 'R$ ' + parseFloat(v||0).toLocaleString('pt-BR', {minimumFractionDigits: 2}); }",
        "function renderMoney(v, type) { if(type === 'display') { return 'R$ ' + parseFloat(v||0).toLocaleString('pt-BR', {minimumFractionDigits: 2}); } return parseFloat(v||0); }",
        $content
    );
    $content = str_replace(
        "render: (v) => renderMoney(v)",
        "render: (v, type) => renderMoney(v, type)",
        $content
    );
    file_put_contents($file, $content);
    echo "Updated money in $file\n";
}

echo "Done.\n";
