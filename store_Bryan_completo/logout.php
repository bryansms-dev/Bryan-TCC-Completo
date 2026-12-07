<?php
require_once __DIR__ . '/seguranca.php';
encerrar_sessao();


header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Location: login.html');
exit;
