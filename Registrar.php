<?php

require_once "VerificarLogin.php";
require_once "Conexao.php";
require_once "ValidarCPF.php";

// Verifica se o formulário foi enviado
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST["cadastrar"])) {

        // Recebe os dados do formulário
        $CpfPaciente = $_POST["CpfPaciente"] ?? "";
        $NomeVacina = $_POST["NomeVacina"] ?? "";

        if (!validarCPF($CpfPaciente)) {

            $_SESSION["erro_comorbidade"] = "CPF inválido. Digite um CPF válido.";

            header("Location: Registrar.php");
            exit();

        }   

        $Modo = $_POST["modo"] ?? "novo";
        $CpfPacienteAntigo = $_POST["cpfpacienteantigo"] ?? "";
        $NomeVacinaAntiga = $_POST["nomevacinaantiga"] ?? "";

        if (empty($CpfPaciente) || empty($NomeVacina)) {

            $_SESSION["erro_comorbidade"] = "Preencha todos os campos";
            header("Location: Registrar.php");
            exit();

        }

        // Inicia uma transação no banco de dados
        pg_query($conn, "BEGIN");

        // Verifica se a vacina existe no estoque
        $sql = "SELECT nomevacina, quantiaestoque
                FROM estoque
                WHERE LOWER(TRIM(nomevacina)) = LOWER(TRIM($1))
                FOR UPDATE";

        $consulta = pg_query_params($conn, $sql, [$NomeVacina]);

        if (!$consulta || pg_num_rows($consulta) != 1) {

            pg_query($conn, "ROLLBACK");

            $_SESSION["erro_comorbidade"] = "Vacina não encontrada ou cadastrada em mais de uma UBS";
            header("Location: Registrar.php");
            exit();

        }

        $Estoque = pg_fetch_assoc($consulta);

        // Usa o nome correto que está cadastrado
        $NomeVacina = $Estoque["nomevacina"];

        if ($Estoque["quantiaestoque"] <= 0) {

            pg_query($conn, "ROLLBACK");

            $_SESSION["erro_comorbidade"] = "Não há doses disponíveis dessa vacina";
            header("Location: Registrar.php");
            exit();

        }

        if ($Modo === "editar" && !empty($CpfPacienteAntigo) && !empty($NomeVacinaAntiga)) {

            // Verifica se a vacina foi alterada
            if (strtolower(trim($NomeVacinaAntiga)) != strtolower(trim($NomeVacina))) {

                // Procura a vacina antiga no estoque
                $sql = "SELECT nomevacina
                        FROM estoque
                        WHERE LOWER(TRIM(nomevacina)) = LOWER(TRIM($1))
                        FOR UPDATE";

                $consultaAntiga = pg_query_params($conn, $sql, [$NomeVacinaAntiga]);

                if (!$consultaAntiga || pg_num_rows($consultaAntiga) != 1) {

                    pg_query($conn, "ROLLBACK");

                    $_SESSION["erro_comorbidade"] = "Não foi possível localizar a vacina antiga no estoque";
                    header("Location: Registrar.php");
                    exit();

                }

                $VacinaAntiga = pg_fetch_assoc($consultaAntiga);

                // Devolve uma dose da vacina antiga
                $sql = "UPDATE estoque
                        SET quantiaestoque = quantiaestoque + 1
                        WHERE nomevacina = $1";

                $resultado = pg_query_params($conn, $sql, [$VacinaAntiga["nomevacina"]]);

                if (!$resultado) {

                    pg_query($conn, "ROLLBACK");

                    $_SESSION["erro_comorbidade"] = "Erro ao atualizar o estoque";
                    header("Location: Registrar.php");
                    exit();

                }

                // Desconta uma dose da nova vacina
                $sql = "UPDATE estoque
                        SET quantiaestoque = quantiaestoque - 1
                        WHERE nomevacina = $1 AND quantiaestoque > 0";

                $resultado = pg_query_params($conn, $sql, [$NomeVacina]);

                if (!$resultado || pg_affected_rows($resultado) != 1) {

                    pg_query($conn, "ROLLBACK");

                    $_SESSION["erro_comorbidade"] = "Não há doses disponíveis";
                    header("Location: Registrar.php");
                    exit();

                }

            }

            // Atualiza o registro
            $sql = "UPDATE registro
                    SET cpfpaciente = $1, nomevacina = $2
                    WHERE cpfpaciente = $3 AND nomevacina = $4";

            $resultado = pg_query_params(
                $conn,
                $sql,
                [$CpfPaciente, $NomeVacina, $CpfPacienteAntigo, $NomeVacinaAntiga]
            );

        } else {

            // Desconta uma dose do estoque
            $sql = "UPDATE estoque
                    SET quantiaestoque = quantiaestoque - 1
                    WHERE nomevacina = $1 AND quantiaestoque > 0";

            $resultadoEstoque = pg_query_params($conn, $sql, [$NomeVacina]);

            if (!$resultadoEstoque || pg_affected_rows($resultadoEstoque) != 1) {

                pg_query($conn, "ROLLBACK");

                $_SESSION["erro_comorbidade"] = "Não foi possível descontar a vacina do estoque";
                header("Location: Registrar.php");
                exit();

            }

            // Cadastra o registro
            $sql = "INSERT INTO registro (cpfpaciente, nomevacina)
                    VALUES ($1, $2)";

            $resultado = pg_query_params(
                $conn,
                $sql,
                [$CpfPaciente, $NomeVacina]
            );

        }

        if ($resultado) {

            pg_query($conn, "COMMIT");
            $_SESSION["comorbidade"] = "Registro cadastrado ou editado com sucesso";

        } else {

            pg_query($conn, "ROLLBACK");
            $_SESSION["erro_comorbidade"] = "Erro ao salvar registro";

        }

        header("Location: Registrar.php");
        exit();

    }

    if (isset($_POST["excluir"])) {

        $CpfPaciente = $_POST["inputcpfexcluir"] ?? "";
        $NomeVacina = $_POST["inputvacinaexcluir"] ?? "";

        if (empty($CpfPaciente) || empty($NomeVacina)) {

            $_SESSION["erro_comorbidade"] = "Selecione um registro";
            header("Location: Registrar.php");
            exit();

        }

        pg_query($conn, "BEGIN");

        // Procura a vacina no estoque
        $sql = "SELECT nomevacina
                FROM estoque
                WHERE LOWER(TRIM(nomevacina)) = LOWER(TRIM($1))
                FOR UPDATE";

        $consulta = pg_query_params($conn, $sql, [$NomeVacina]);

        if (!$consulta || pg_num_rows($consulta) != 1) {

            pg_query($conn, "ROLLBACK");

            $_SESSION["erro_comorbidade"] = "Não foi possível localizar a vacina no estoque";
            header("Location: Registrar.php");
            exit();

        }

        $Vacina = pg_fetch_assoc($consulta);

        // Devolve uma dose ao estoque
        $sql = "UPDATE estoque
                SET quantiaestoque = quantiaestoque + 1
                WHERE nomevacina = $1";

        $resultadoEstoque = pg_query_params($conn, $sql, [$Vacina["nomevacina"]]);

        // Exclui o registro
        $sql = "DELETE FROM registro
                WHERE cpfpaciente = $1 AND nomevacina = $2";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$CpfPaciente, $NomeVacina]
        );

        if ($resultadoEstoque && $resultado && pg_affected_rows($resultado) > 0) {

            pg_query($conn, "COMMIT");
            $_SESSION["comorbidade"] = "Registro excluído e dose devolvida ao estoque";

        } else {

            pg_query($conn, "ROLLBACK");
            $_SESSION["erro_comorbidade"] = "Erro ao excluir registro";

        }

        header("Location: Registrar.php");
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

    <title>AquiVacina | Cadastro de Vacinas</title>

    <link
        rel="stylesheet"
        href="AquiVacina3.css"
    >

    <script
        src="https://kit.fontawesome.com/cc9bf1d657.js"
        crossorigin="anonymous">
    </script>

</head>

<body class="CadUbs">

    <div class="IconCadUbs">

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


    <div class="cadastro-ubs-container">

        <div class="cadastro-ubs-quadro">

            <div class="FundoComorbidade">

                <form
                    action="Registrar.php"
                    method="POST"
                    id="formCadastroPublico"
                >

                    <label id="comolabel" for="CpfPaciente">
                        CPF do paciente
                    </label>

                    <input
                        placeholder="Digite o CPF do paciente"
                        type="text"
                        name="CpfPaciente"
                        id="CpfPaciente"
                        maxlength="14"
                        required
                    >

                    <label id="vacinalabel" for="NomeVacina">
                        Nome da vacina
                    </label>

                    <input
                        placeholder="Digite o nome da vacina"
                        type="text"
                        name="NomeVacina"
                        id="NomeVacina"
                        list="listaVacinas"
                        required
                    >

                     <!-- Mostra as vacinas disponíveis no estoque -->
                    <datalist id="listaVacinas">

                        <?php

                        $sqlVacinas = "SELECT DISTINCT nomevacina
                                    FROM estoque
                                    ORDER BY nomevacina";

                        $consultaVacinas = pg_query($conn, $sqlVacinas);

                        if ($consultaVacinas) {

                            while ($vacina = pg_fetch_assoc($consultaVacinas)) {

                                echo "<option value='" .
                                    htmlspecialchars($vacina["nomevacina"], ENT_QUOTES, "UTF-8") .
                                    "'>";

                            }

                        }

                        ?>

                    </datalist>

                    <!-- Guarda os dados antigos para identificar uma edição -->
                    <input
                        type="hidden"
                        name="modo"
                        id="modo"
                        value="novo"
                    >

                    <input
                        type="hidden"
                        name="cpfpacienteantigo"
                        id="cpfpacienteantigo"
                    >

                    <input
                        type="hidden"
                        name="nomevacinaantiga"
                        id="nomevacinaantiga"
                    >

                    <!-- Exibe mensagens de erro e sucesso -->
                    <?php

                    if (isset($_SESSION["erro_comorbidade"])) {

                        echo
                            "<p class='text-danger'>"
                            .
                            htmlspecialchars(
                                $_SESSION["erro_comorbidade"],
                                ENT_QUOTES,
                                "UTF-8"
                            )
                            .
                            "</p>";

                        unset($_SESSION["erro_comorbidade"]);

                    }

                    ?>


                    <?php

                    if (isset($_SESSION["comorbidade"])) {

                        echo
                            "<p class='text-sucess'>"
                            .
                            htmlspecialchars(
                                $_SESSION["comorbidade"],
                                ENT_QUOTES,
                                "UTF-8"
                            )
                            .
                            "</p>";

                        unset($_SESSION["comorbidade"]);

                    }

                    ?>


                    <button
                        type="submit"
                        name="cadastrar"
                        id="BEnviar"
                    >
                        Enviar
                    </button>

                </form>

            </div>

        </div>

        <!-- Formulário oculto utilizado para excluir um registro -->
        <form
            action="Registrar.php"
            method="POST"
            id="formExcluirPublico"
            style="display: none;"
        >

            <input
                type="hidden"
                name="inputcpfexcluir"
                id="inputcpfexcluir"
            >

            <input
                type="hidden"
                name="inputvacinaexcluir"
                id="inputvacinaexcluir"
            >

            <button
                type="submit"
                name="excluir"
                id="BEst2"
                style="display: none;"
            >
                Excluir
            </button>

        </form>

        <!-- Tabela que apresenta os registros cadastrados -->
        <div class="cadastro-ubs-quadro quadro-tabela-ubs">

            <div class="TabelaCadastroUBS">

                <table>

                    <thead>

                        <tr>

                            <th>
                                CPF do paciente
                            </th>

                            <th>
                                Nome da vacina
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php

                        // Busca os registros no banco de dados
                        $sql = "
                            SELECT cpfpaciente, nomevacina
                            FROM registro
                            ORDER BY cpfpaciente
                        ";

                        $query = pg_query($conn, $sql);

                        if ($query) {

                            while ($resultado = pg_fetch_array($query)) {

                                $CpfPaciente = $resultado["cpfpaciente"] ?? "";
                                $NomeVacina = $resultado["nomevacina"] ?? "";

                                $Cpf_HTML = htmlspecialchars(
                                    $CpfPaciente,
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                $Vacina_HTML = htmlspecialchars(
                                    $NomeVacina,
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                echo "

                                    <tr
                                        class='linhaPublico'
                                        data-cpfpaciente='" . $Cpf_HTML . "'
                                        data-nomevacina='" . $Vacina_HTML . "'
                                    >

                                        <td>
                                            " . $Cpf_HTML . "
                                        </td>

                                        <td>
                                            " . $Vacina_HTML . "

                                            <button
                                                type='button'
                                                class='BotaoExcluirEstoque'
                                                onclick='excluirRegistro(this, event)'
                                            >
                                                X
                                            </button>

                                        </td>

                                    </tr>

                                ";

                            }

                        }

                        ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    <script src="AquiVacina.js"></script>

    <script>

        // Confirma a exclusão e envia os dados do registro
        function excluirRegistro(botao, event) {

            event.stopPropagation();

            const linha = botao.closest(".linhaPublico");

            const cpf = linha.getAttribute("data-cpfpaciente");
            const vacina = linha.getAttribute("data-nomevacina");

            const confirmar = confirm(
                "Tem certeza que deseja excluir este registro?"
            );

            if (confirmar) {

                document.getElementById("inputcpfexcluir").value = cpf;

                document.getElementById("inputvacinaexcluir").value = vacina;

                document.getElementById("BEst2").click();

            }

        }

        // Permite selecionar uma linha da tabela para editar o registro
        document.addEventListener("DOMContentLoaded", function () {

            const linhas = document.querySelectorAll(".linhaPublico");

            const inputCpf = document.getElementById("CpfPaciente");

            const inputVacina = document.getElementById("NomeVacina");

            const inputCpfAntigo = document.getElementById("cpfpacienteantigo");

            const inputVacinaAntiga = document.getElementById("nomevacinaantiga");

            const inputModo = document.getElementById("modo");

            const botaoEnviar = document.getElementById("BEnviar");


            linhas.forEach(function (linha) {

                linha.addEventListener("click", function () {

                    linhas.forEach(function (item) {

                        item.classList.remove("selecionada");

                    });

                    // Destaca a linha selecionada
                    linha.classList.add("selecionada");

                    const cpf = linha.getAttribute("data-cpfpaciente");

                    const vacina = linha.getAttribute("data-nomevacina");

                    // Preenche os campos com os dados selecionados
                    inputCpf.value = cpf;

                    inputVacina.value = vacina;

                    inputCpfAntigo.value = cpf;

                    inputVacinaAntiga.value = vacina;

                    // Altera o formulário para o modo de edição
                    inputModo.value = "editar";

                    botaoEnviar.textContent = "Salvar alteração";

                });

            });

        });

    </script>

</body>

</html>
