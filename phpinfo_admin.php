<?php
require_once 'auth.php';
Auth::requireAdmin();
// Página de phpinfo protegida por autenticação de administrador
phpinfo();
?>
