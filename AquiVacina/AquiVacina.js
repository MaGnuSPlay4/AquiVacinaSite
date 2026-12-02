 //  Função para abrir o menu lateral
 function clickMenu() {
            if (Itens.style.display == 'block') {
                Itens.style.display = 'none'
            }
            else {
                Itens.style.display = 'block'
            }
        }

let modoEditar = false;

// Adiciona um evento de clique ao botão "Editar"
const botaoEditar = document.getElementById("BEst3");

// Verifica se o botão existe antes de adicionar o evento
if (botaoEditar) {

botaoEditar.addEventListener("click", function() {

    modoEditar = true;

    alert("Clique na vacina que deseja editar para continuar!");

});

}

// Seleciona todas as linhas da tabela de estoque
const linhas = document.querySelectorAll(".linhaEstoque");

// Adiciona um evento de clique para cada linha da tabela
linhas.forEach(function(linha) {

    linha.addEventListener("click", function() {
        
    if (modoEditar === false) {
        return;
    }

    // Obtém os dados da linha clicada
    const vacina = linha.dataset.vacina;
    const quantidade = linha.dataset.quantidade;
    const ubs = linha.dataset.ubs;

    document.getElementById("inputnome").value = vacina;
    document.getElementById("inputestoque").value = quantidade;
    document.getElementById("inputubs").value = ubs;

    document.getElementById("nomeantigo").value = vacina;

    modoEditar = false;

    });

});

