<?php

require_once __DIR__ . '/auth_check.php';    //garante que está logado primeiro

if (($_SESSION['tipo'] ?? '') !== 'admin') {

    header("Location: conta.php");
    exit();
}
