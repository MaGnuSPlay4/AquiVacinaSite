<?php

// Verifica se já existe uma sessão iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Inicia uma nova sessão caso ainda não exista
}

// Verifica se o usuário está logado, procurando o número do COREN na sessão
if (!isset($_SESSION["NumeroCorem"])) {
    header("Location: Login.php");
    exit();
}

?>