<?php

declare(strict_types=1);

// preg_match(): o texto segue o padrão?
$cep = '29101-010';

if (preg_match('/^\d{5}-?\d{3}$/', $cep) === 1) {
    echo "$cep é um CEP válido.\n";
}

// Grupos entre parênteses capturam pedaços do texto
preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', '05/12/2026', $partes);
print_r($partes);

// Grupos com nome deixam o resultado mais legível
preg_match('/^(?<dia>\d{2})\/(?<mes>\d{2})\/(?<ano>\d{4})$/', '05/12/2026', $data);
echo "Dia {$data['dia']}, mês {$data['mes']}, ano {$data['ano']}\n";

// preg_match_all(): todas as ocorrências
$texto = 'Fale com ana@exemplo.com ou com suporte@blog.dev.';
preg_match_all('/[\w.+-]+@[\w-]+\.[\w.]+\w/', $texto, $encontrados);
print_r($encontrados[0]);

// preg_replace(): troca o que combina com o padrão
echo preg_replace('/\D/', '', '(27) 99999-8888') . "\n";      // só os algarismos
echo preg_replace('/\s+/', ' ', "muitos    espaços\n\naqui") . "\n";

// preg_split(): quebra o texto onde o padrão aparece
print_r(preg_split('/[\s,;]+/', 'php, docker;postgres  nginx'));
