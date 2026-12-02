<?php
session_start();
require_once "VerificarLogin.php";
require_once "Conexao.php";

$NumeroCorem = $_SESSION["NumeroCorem"];

$sql = "SELECT NumeroCorem, Email, Telefone, Senha
        FROM cadastro
        WHERE NumeroCorem = $1";

$resultado = pg_query_params($conn, $sql, [$NumeroCorem]);

$usuario = pg_fetch_assoc($resultado);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="AquiVacina2.css">

    <title>AquiVacina | Meu Perfil</title>
</head>

<body class="Perfil">

    <link rel="stylesheet" href="AquiVacina2.css">
    
    <script
        src="https://kit.fontawesome.com/cc9bf1d657.js"
        crossorigin="anonymous">
    </script>

        <div class="IconEstUbs">

        

        <a href="Menu.html">
            <button id="Home">
                <i class="fa-regular fa-house"></i>
            </button>
        </a>

        <i
            id="Burger"
            class="fa-solid fa-bars"
            onclick="clickMenu()"
        >
            Menu
        </i>

        <menu id="Itens">

            <ul>
                <a href="Informacao.html"> Informações </a>
                <a href="ComoUsar.html"> Como Usar</a>
                <a href="Comorbidade.php"> Cadastrar Comorbidades</a></li>
                <a href="Alerta.php"> Alertas</a>
                <a href="Estoque.php"> Estoque da UBS</a>
                <a href="Registrar.php"> Registrar aplicações</a>
                <a href="CadastroUBS.php"> Cadastrar UBS</a>
            </ul>

        </menu>

    </div>
    
    <script src="AquiVacina.js"></script>

<!-- Formulário para exibir e editar os dados do perfil -->
<form id="formPerfil" action="Perfil.php" method="POST">

    <label for="NumeroCorem">Número COREN</label>
    <input type="text" name="NumeroCorem" id="NumeroCorem"
    value="<?php echo htmlspecialchars($usuario["numerocorem"]); ?>"
    readonly>

    <label for="Email">E-mail</label>
    <input type="email" name="Email" id="Email"
    value="<?php echo htmlspecialchars($usuario["email"]); ?>"
    required>

    <label for="Telefone">Telefone</label>
    <input type="text" name="Telefone" id="Telefone"
    value="<?php echo htmlspecialchars($usuario["telefone"]); ?>"
    required>

    <label for="Senha">Senha</label>
    <input type="password" name="Senha" id="Senha"
    value="<?php echo htmlspecialchars($usuario["senha"]); ?>"
    required>

    <button type="submit" name="editar" id="SalvarPerfil">
        Salvar alterações
    </button>

</form>

<?php
    // Verifica se o formulário foi enviado
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        // Recebe os dados
        $Email = $_POST["Email"];
        $Telefone = $_POST["Telefone"];
        $Senha = $_POST["Senha"];

        // Atualiza os dados do perfil no banco de dados
        $sql = "UPDATE cadastro
                SET Email = $1, Telefone = $2, Senha = $3
                WHERE NumeroCorem = $4";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$Email, $Telefone, $Senha, $NumeroCorem]
        );

        // Verifica se a atualização foi realizada
        if ($resultado) {
            $_SESSION["perfil"] = "Dados atualizados com sucesso!";
        } else {
            $_SESSION["erro_perfil"] = pg_last_error($conn);
        }

        header("Location: Perfil.php");
        exit();
    }
?>