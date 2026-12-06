<?php

declare(strict_types=1);

class Contador
{
    public int $valor = 0;

    public function somar(): void
    {
        $this->valor++;
    }
}

// Com arrays, atribuir faz uma cópia
$a = ['valor' => 0];
$b = $a;
$b['valor']++;
echo "Arrays:  a = {$a['valor']}, b = {$b['valor']}\n";

// Com objetos, atribuir faz as duas variáveis apontarem para o MESMO objeto
$c = new Contador();
$d = $c;
$d->somar();
echo "Objetos: c = {$c->valor}, d = {$d->valor}\n";

// O mesmo vale para parâmetros: a função recebe o mesmo objeto, sem &
function somarTres(Contador $contador): void
{
    $contador->somar();
    $contador->somar();
    $contador->somar();
}

somarTres($c);
echo "Depois de somarTres(): c = {$c->valor}\n";

// Para ter um objeto independente, use clone
$e = clone $c;
$e->somar();
echo "Clone:   c = {$c->valor}, e = {$e->valor}\n";
