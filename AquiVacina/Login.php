<?php

session_start(); 

require_once "Conexao.php";

// Verifica se o formulário foi enviado
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $NumeroCorem = $_POST["NumeroCorem"] ?? "";
    $Senha = $_POST["Senha"] ?? "";

    $sql = "SELECT * FROM cadastro
            WHERE NumeroCorem = $1 AND Senha = $2";

    $resultado = pg_query_params(
        $conn,
        $sql,
        [$NumeroCorem, $Senha]
    );
    
    // Verifica se a consulta retornou algum resultado
    if ($resultado && pg_num_rows($resultado) > 0) {

        session_regenerate_id(true);

        $_SESSION["NumeroCorem"] = $NumeroCorem;

        header("Location: Menu.php");
        exit();

    } else {
        // Se não houver correspondência, define uma mensagem de erro e redireciona para a página de login
        $_SESSION["erro_login"] = "Campos vazios ou informações incorretas";

        header("Location: Login.php");
        exit();

    }

    pg_close($conn);

}

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AquiVacina | Site Para Funcionários</title>
    <link rel="stylesheet" href="AquiVacina.css">
</head>
<body class="Login">

    <div class="LocLogin">
    <div class="FundoLog">
                                        
        <br>

    <form action="Login.php" method="POST">
            <label id="Logcorem"> Número Corem </label>

            <input placeholder="Número corem" type="text" name="NumeroCorem" class="LoginInput" required>
        
            <label id="Logsenha"> Senha </label>
            <input placeholder="Digite a senha" type="password" name="Senha" class="LoginInput" required>
    
        <div style="text-align: center;">
            <br>
        
                <a class="LetraLogin" href="EsqueciSenha.html">Esqueci a senha</a>
           
            <br>

            <?php
                // Exibe a mensagem de erro de login, se houver

                if(isset($_SESSION['erro_login'])) {
                    echo "<p class='text-danger'>" . $_SESSION['erro_login'] . "</p>";
                    unset($_SESSION['erro_login']);
                }
            ?>

            <button type="submit">Login</button>
            
        </div>
    </form>
        
        <div style="text-align: center;"></div>
            <a href="Cadastro.html">
                <button type="button">Cadastro</button>
            </a>
        </div>
        
    </div>
    </div>

</body>
</html>

