<?php

declare(strict_types=1);

namespace Blog;

// Funções e constantes também pertencem ao namespace
const VERSAO = '1.0';

function saudacao(string $nome): string
{
    return "Olá, $nome! Bem-vindo ao blog " . VERSAO . '.';
}

// Uma função com o mesmo nome de uma função do PHP: dentro de Blog, ela "ganha"
function strtoupper(string $texto): string
{
    return \strtoupper($texto) . '!!!';
}
