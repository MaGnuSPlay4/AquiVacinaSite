<?php

// Inicia a sessão do usuário
session_start();

session_unset();    // Remove todas as variáveis de sessão
session_destroy(); // Encerra a sessão do usuário

header("Location: Login.html");
exit();

?>