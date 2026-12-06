<?php

declare(strict_types=1);

final class Usuario
{
    public function __construct(
        public readonly int $id,
        public string $nome,
    ) {
    }
}

/**
 * Garante um único objeto por id enquanto ele estiver em uso (Identity Map).
 * O WeakMap (PHP 8.0) guarda dados "presos" a um objeto sem impedir que o
 * PHP o libere: quando ninguém mais usa o objeto, a entrada some sozinha.
 */
final class MapaDeUsuarios
{
    /** @var array<int, WeakReference<Usuario>> */
    private array $porId = [];

    /** @var WeakMap<Usuario, int> quantas vezes cada objeto foi pedido */
    private WeakMap $acessos;

    public private(set) int $consultasAoBanco = 0;

    public function __construct(
        private readonly Closure $carregarDoBanco,
    ) {
        $this->acessos = new WeakMap();
    }

    public function buscar(int $id): Usuario
    {
        $usuario = ($this->porId[$id] ?? null)?->get();

        if ($usuario === null) {
            $this->consultasAoBanco++;
            $usuario = ($this->carregarDoBanco)($id);
            $this->porId[$id] = WeakReference::create($usuario);
        }

        $this->acessos[$usuario] = ($this->acessos[$usuario] ?? 0) + 1;

        return $usuario;
    }

    public function objetosVivos(): int
    {
        return count($this->acessos);
    }
}

$mapa = new MapaDeUsuarios(fn (int $id): Usuario => new Usuario($id, "Usuário $id"));

$a = $mapa->buscar(1);
$b = $mapa->buscar(1);
$c = $mapa->buscar(2);

var_dump($a === $b); // o mesmo objeto, não uma cópia
$a->nome = 'Maria';
echo "Pelo \$b: {$b->nome}\n";
echo "Consultas ao banco: {$mapa->consultasAoBanco}, objetos vivos: {$mapa->objetosVivos()}\n";

unset($c); // ninguém mais usa o usuário 2...
echo "Depois do unset: objetos vivos: {$mapa->objetosVivos()}\n"; // ...e ele saiu do mapa

$mapa->buscar(2); // precisa ir ao banco de novo
echo "Consultas ao banco: {$mapa->consultasAoBanco}\n";
