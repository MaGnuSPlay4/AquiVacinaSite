<?php

    // Configurações de conexão com o banco de dados
    $host = "200.18.128.54";
    $port = "5432";
    $dbname = "AquiVacina";
    $user = "aula";
    $password = "aula";
    
    // Conecta ao banco de dados
    $conn = pg_connect(
        "host=$host port=$port dbname=$dbname user=$user password=$password"
    );

    // Verifica se a conexão foi bem-sucedida
    if (!$conn) {
        die("Erro ao conectar ao banco de dados.");
    }

?>