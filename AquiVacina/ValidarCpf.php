<?php

// Cria uma função para verificar se o CPF é válido
function validarCPF($cpf) {

    // Remove pontos, traços e qualquer caractere que não seja número
    $cpf = preg_replace('/[^0-9]/', '', $cpf);

    // Verifica se o CPF possui exatamente 11 números
    if (strlen($cpf) != 11) {
        return false;
    }

    if (preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    // Calcula os dois dígitos verificadores do CPF
    for ($t = 9; $t < 11; $t++) {

        $soma = 0;

        for ($i = 0; $i < $t; $i++) {
            $soma += $cpf[$i] * (($t + 1) - $i);
        }

        $resto = ($soma * 10) % 11;

        if ($resto == 10) {
            $resto = 0;
        }

        if ($resto != $cpf[$t]) {
            return false;
        }
    }

    return true;
}

?>