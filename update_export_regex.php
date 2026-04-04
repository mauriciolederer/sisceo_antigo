<?php

$files = ['nc.php', 'creditos_ano.php', 'rpnp.php', 'rpp.php', 'saldos_a_liquidar.php', 'ne_com_itens.php', 'relatorios.php'];

foreach ($files as $file) {
    if (!file_exists($file)) continue;
    $content = file_get_contents($file);
    
    $content = str_replace(
        "if(d.indexOf('R$')===-1) return '\\u200C'+d;",
        "if(d.match(/^\d{2}\/\d{2}\/\d{4}$/)) return d; if(d.indexOf('R$')===-1) return '\\u200C'+d;",
        $content
    );

    file_put_contents($file, $content);
    echo "Fixed export logic in $file\n";
}

echo "Done.\n";
