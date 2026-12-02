<?php

session_start();
require_once "VerificarLogin.php";
require_once "Conexao.php";

$comorbidades = pg_query(
    $conn,
    "SELECT comodidade FROM comorbidade ORDER BY comodidade"
);

// Verifica se o formulário foi enviado
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST["cadastrar"])) {

        // Recebe os dados do formulário
        $TipoAlerta = $_POST["TipoAlerta"] ?? "";
        $Mensagem = $_POST["Mensagem"] ?? "";
        $IdadeInicial = $_POST["IdadeInicial"] ?? "";
        $IdadeFinal = $_POST["IdadeFinal"] ?? "";
        $Tipopessoa = $_POST["Tipopessoa"] ?? "";
        $Comodidade = $_POST["Comodidade"] ?? "";
        $Modo = $_POST["modo"] ?? "novo";
        $TipoAlertaAntigo = $_POST["tipoalertaantigo"] ?? "";

        // Combina a idade inicial e final em uma única string
        $Idade = $IdadeInicial . " a " . $IdadeFinal . " anos";

        if (
            empty($TipoAlerta) ||
            empty($Mensagem) ||
            $IdadeInicial === "" ||
            $IdadeFinal === "" ||
            empty($Tipopessoa) ||
            empty($Comodidade)
        ) {

            $_SESSION["erro_alerta"] =
                "Campos vazios, preencha todos";

            header("Location: Alerta.php");
            exit();
        }

        // Valida se as idades são números e se a idade final é maior ou igual à idade inicial
        if (
            !is_numeric($IdadeInicial) ||
            !is_numeric($IdadeFinal) ||
            $IdadeInicial < 0 ||
            $IdadeFinal < $IdadeInicial
        ) {
            $_SESSION["erro_alerta"] = "Confira as idades informadas!";
            header("Location: Alerta.php");
            exit();
        }

        // Verifica se o modo é "editar" e se o tipo de alerta antigo não está vazio
        if ($Modo === "editar" && !empty($TipoAlertaAntigo)) {

            $sql = "
                UPDATE alertas
                SET tipoalerta = $1,
                    mensagem = $2,
                    tipopessoa = $3,
                    idade = $4,
                    comodidade = $5
                WHERE tipoalerta = $6
            ";

            $resultado = pg_query_params(
                $conn,
                $sql,
                [
                    $TipoAlerta,
                    $Mensagem,
                    $Tipopessoa,
                    $Idade,
                    $Comodidade,
                    $TipoAlertaAntigo
                ]
            );

            // Verifica se a atualização foi realizada com sucesso
            if ($resultado) {
                $_SESSION["cadastro_alerta"] = "Alerta editado";
                header("Location: Alerta.php");
                exit();
            } else {
                $_SESSION["erro_alerta"] = "Erro ao editar alerta" . pg_last_error($conn);
            }

        } else {

            // Insere um novo alerta no banco de dados
            $sql = "
                INSERT INTO alertas
                (tipoalerta, mensagem, tipopessoa, idade, comodidade)
                VALUES ($1, $2, $3, $4, $5)
            ";

            $resultado = pg_query_params(
                $conn,
                $sql,
                [
                    $TipoAlerta,
                    $Mensagem,
                    $Tipopessoa,
                    $Idade,
                    $Comodidade
                ]
            );

            // Verifica se a inserção foi realizada com sucesso
            if ($resultado) {
                $_SESSION["cadastro_alerta"] = "Alerta cadastrado";
            } else {
                $_SESSION["erro_alerta"] = "Erro ao cadastrar alerta" . pg_last_error($conn);
            }
        }

        header("Location: Alerta.php");
        exit();
    }

    // Verifica se o botão de exclusão foi clicado
    if (isset($_POST["excluir"])) {

        $TipoAlerta = $_POST["inputexcluir"] ?? "";

        if (empty($TipoAlerta)) {
            $_SESSION["erro_alerta"] = "Selecione um alerta";
            header("Location: Alerta.php");
            exit();
        }

        $sql = "
            DELETE FROM alertas
            WHERE tipoalerta = $1
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$TipoAlerta]
        );

        // Verifica se a exclusão foi realizada com sucesso
        if ($resultado) {
            $_SESSION["cadastro_alerta"] = "Alerta excluído";
        } else {
            $_SESSION["erro_alerta"] = "Erro ao excluir alerta";
        }

        header("Location: Alerta.php");
        exit();
    }
}

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>AquiVacina | Alertas</title>

    <link
        rel="stylesheet"
        href="AquiVacina2.css"
    >

    <script
        src="https://kit.fontawesome.com/cc9bf1d657.js"
        crossorigin="anonymous">
    </script>

</head>

<body class="EstoqueUbs">

    <header class="CabecalhoEstoque">

        <img
            src="Imagens/LogoAquiVacina.png"
            alt="AquiVacina"
            class="LogoEstoque"
        >

    </header>

    <div class="IconEstUbs">

        <a href="Perfil.php">
        <i id="Perfil" class="fa-solid fa-user"></i>
        </a>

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

    <div class="estoque-container">

        <div class="estoque-quadro quadro-cadastro">

            <div class="LocEstUbs">

                <div class="FundoAlerta">

                    <form
                        action="Alerta.php"
                        method="POST"
                        id="formCadastroAlerta"
                    >

                        <div id="titulo1">Tipo de alerta</div>

                        <select
                            name="TipoAlerta"
                            id="TipoAlerta"
                            required
                        >

                            <option value="">
                                Selecione o tipo de alerta
                            </option>

                            <option value="Campanha de vacinação">
                                Campanha de vacinação
                            </option>

                            <option value="Informação">
                                Informação 
                            </option>

                            <option value="Urgente">
                                Urgente
                            </option>

                        </select>
                        
                        <div id="titulo2">Mensagem</div>

                        <textarea
                            placeholder="Digite a mensagem do alerta"
                            name="Mensagem"
                            id="Mensagem"
                            required
                        ></textarea>

                        <div id="titulo3">Gênero</div>

                        <select
                            name="Tipopessoa"
                            id="Tipopessoa"
                            required
                        >

                            <option value="">
                                Selecione qual o gênero do público alvo
                            </option>

                            <option value="Masculino">
                                Masculino
                            </option>

                            <option value="Feminino">
                                Feminino
                            </option>

                            <option value="Geral">
                                Geral
                            </option>

                        </select>

                        <div id="titulo5">Idade inicial</div>

                        <input
                            placeholder="Digite"
                            type="text"
                            name="IdadeInicial"
                            id="Idadei"
                            required
                        >

                        <div id="titulo6">Idade Final</div>

                        <input
                            placeholder="Digite"
                            type="text"
                            name="IdadeFinal"
                            id="Idadef"
                            required
                        >

                        <div id="titulo4">Comorbidade</div>

                        <select
                            name="Comodidade"
                            id="Comodidade"
                            required
                        >

                            <option value="">
                                Selecione a comorbidade
                            </option>

                            <?php

                            if ($comorbidades) {

                                while (
                                    $comorbidade = pg_fetch_assoc($comorbidades)
                                ) {

                                    $nomeComorbidade = htmlspecialchars(
                                        $comorbidade["comodidade"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );

                                    echo "
                                        <option value='$nomeComorbidade'>
                                            $nomeComorbidade
                                        </option>
                                    ";
                                }
                            }

                            ?>

                        </select>

                        <input
                            type="hidden"
                            name="modo"
                            id="modo"
                            value="novo"
                        >

                        <input
                            type="hidden"
                            name="tipoalertaantigo"
                            id="tipoalertaantigo"
                        >

                        <?php

                        if (isset($_SESSION["cadastro_alerta"])) {

                            echo
                                "<p class='text-sucess'>" .
                                htmlspecialchars(
                                    $_SESSION["cadastro_alerta"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) .
                                "</p>";

                            unset($_SESSION["cadastro_alerta"]);
                        }

                        if (isset($_SESSION["erro_alerta"])) {

                            echo
                                "<p class='text-danger'>" .
                                htmlspecialchars(
                                    $_SESSION["erro_alerta"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) .
                                "</p>";

                            unset($_SESSION["erro_alerta"]);
                        }

                        ?>

                        <button
                            type="submit"
                            name="cadastrar"
                            id="BEnviarA"
                        >
                            Enviar
                        </button>

                    </form>

                </div>

            </div>

        </div>

        <div class="estoque-quadro quadro-tabela">

            <div class="TabelaAlerta">

                <table>

                    <thead>

                        <tr>

                            <th class="LetraCad1">
                                Tipo de alerta
                            </th>

                            <th class="LetraCad2">
                                Mensagem
                            </th>

                            <th class="LetraCad3">
                                Público
                            </th>                     

                        </tr>

                    </thead>

                    <tbody>

                        <?php

                        $sql = "
                            SELECT tipoalerta, mensagem, idade, tipopessoa, comodidade
                            FROM alertas
                            ORDER BY tipoalerta
                        ";

                        $query = pg_query($conn, $sql);

                        if ($query) {

                            // Loop para exibir os alertas na tabela
                            while ($resultado = pg_fetch_assoc($query)) {

                                // Escapa os valores para evitar problemas de segurança e exibição
                                $TipoAlerta_HTML = htmlspecialchars(
                                    $resultado["tipoalerta"] ?? "",
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                $Mensagem_HTML = htmlspecialchars(
                                    $resultado["mensagem"] ?? "",
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                $Tipopessoa_HTML = htmlspecialchars(
                                    $resultado["tipopessoa"] ?? "",
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                $Idade_HTML = htmlspecialchars(
                                    $resultado["idade"] ?? "",
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                $Comodidade_HTML = htmlspecialchars(
                                    $resultado["comodidade"] ?? "",
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                // Combina os valores de público, idade e comorbidade em uma única string
                                $Publico_HTML = $Tipopessoa_HTML .
                                    " - " . $Idade_HTML .
                                    " - " . $Comodidade_HTML;

                                // Exibe os dados na tabela
                                echo "

                                    <tr
                                        class='linhaEstoque'
                                        data-tipoalerta='$TipoAlerta_HTML'
                                        data-mensagem='$Mensagem_HTML'
                                        data-tipopessoa='$Tipopessoa_HTML'
                                        data-idade='$Idade_HTML'
                                        data-comodidade='$Comodidade_HTML'
                                    >
                                ";

                                echo "<td>" . $TipoAlerta_HTML . "</td>";

                                echo "<td>" . $Mensagem_HTML . "</td>";

                                echo "
                                    <td>
                                        <div class='ConteudoAlerta'>
                                            <span>$Publico_HTML</span>

                                            <button
                                                type='button'
                                                class='BotaoExcluirEstoque'
                                                onclick='excluirAlerta(this, event)'
                                            >
                                                X
                                            </button>
                                        </div>
                                    </td>
                                ";
                            
                                echo "</tr>";

                            }
                        
                        // Fecha a conexão com o banco de dados
                        } else {

                            echo "<tr><td colspan='3'>Erro ao consultar os alertas.</td></tr>";
                        }

                        ?>

                    </tbody>

                </table>

            </div>

            <form action="Alerta.php" method="POST">

                <input
                    type="hidden"
                    name="inputexcluir"
                    id="inputexcluir"
                >

                <button
                    type="submit"
                    id="BEst2"
                    name="excluir"
                    style="display: none;"
                >
                    Excluir
                </button>

            </form>

        </div>

    </div>

    <?php
    pg_close($conn);
    ?>

    <script src="AquiVacina.js"></script>

    <script>
        // Função para excluir um alerta
        function excluirAlerta(botao, event) {

            event.stopPropagation();

            const linha = botao.closest(".linhaEstoque");

            const tipoAlerta = linha.getAttribute("data-tipoalerta");

            const confirmar = confirm(
                "Tem certeza que deseja excluir o alerta " +
                tipoAlerta + "?"
            );

            if (confirmar) {

                document.getElementById("inputexcluir").value = tipoAlerta;

                document.getElementById("BEst2").click();
            }
        }

        // Função para preencher o formulário com os dados do alerta selecionado
        document.addEventListener("DOMContentLoaded", function () {

            const linhas = document.querySelectorAll(".linhaEstoque");

            const inputTipoAlerta = document.getElementById("TipoAlerta");
            const inputMensagem = document.getElementById("Mensagem");
            const inputTipopessoa = document.getElementById("Tipopessoa");
            const inputIdadeInicial = document.getElementById("Idadei");
            const inputIdadeFinal = document.getElementById("Idadef");
            const inputComodidade = document.getElementById("Comodidade");
            const inputTipoAntigo = document.getElementById("tipoalertaantigo");
            const inputModo = document.getElementById("modo");
            const botaoEnviar = document.getElementById("BEnviarA");

            // Adiciona um evento de clique a cada linha da tabela
            linhas.forEach(function (linha) {

                linha.addEventListener("click", function () {

                    linhas.forEach(function (item) {
                        item.classList.remove("selecionada");
                    });

                    linha.classList.add("selecionada");

                    const tipoAlerta =
                        linha.getAttribute("data-tipoalerta");

                    const mensagem =
                        linha.getAttribute("data-mensagem");
                    
                    const tipopessoa = 
                        linha.getAttribute("data-tipopessoa");

                    const idade =  
                        linha.getAttribute("data-idade");

                    inputTipopessoa.value = tipopessoa || "";

                    // Separa a idade inicial e final, caso a idade esteja no formato "X a Y anos"
                    if (idade && idade.includes(" a ")) {
                        const idades = idade.split(" a ");

                        inputIdadeInicial.value = idades[0];
                        inputIdadeFinal.value = idades[1].replace(" anos", "");
                    }

                    // Preenche o campo de comorbidade com o valor correspondente
                    const comodidade =
                        linha.getAttribute("data-comodidade");

                    inputTipoAlerta.value = tipoAlerta || "";
                    inputMensagem.value = mensagem || "";
                    inputComodidade.value = comodidade || "";

                    inputTipoAntigo.value = tipoAlerta || "";
                    inputModo.value = "editar";

                    botaoEnviar.textContent = "Salvar alteração";
                });
            });
        });

    </script>

</body>
</html>
