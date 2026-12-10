<?php

declare(strict_types=1);

// Um trait é um pacote de código "copiado" para dentro das classes que o usam
trait TemDatas
{
    public private(set) ?DateTimeImmutable $criadoEm = null;
    public private(set) ?DateTimeImmutable $atualizadoEm = null;

    public function registrarCriacao(DateTimeImmutable $agora): void
    {
        $this->criadoEm = $agora;
        $this->atualizadoEm = $agora;
    }

    public function tocar(DateTimeImmutable $agora): void
    {
        $this->atualizadoEm = $agora;
    }
}

trait TemSlug
{
    // Constantes em traits: PHP 8.2
    public const int TAMANHO_MAXIMO_DO_SLUG = 60;

    // O trait exige que a classe saiba dizer de onde vem o slug
    abstract protected function textoDoSlug(): string;

    public function slug(): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $this->textoDoSlug())), '-'));

        return substr($slug, 0, self::TAMANHO_MAXIMO_DO_SLUG);
    }
}

trait FormataParaLog
{
    public function descricao(): string
    {
        return static::class . ' #' . spl_object_id($this);
    }
}

trait FormataParaTela
{
    abstract public function rotulo(): string;

    public function descricao(): string
    {
        return "«{$this->rotulo()}»";
    }
}

final class Categoria
{
    use TemDatas, TemSlug;

    public function __construct(
        public string $nome,
    ) {
    }

    protected function textoDoSlug(): string
    {
        return $this->nome;
    }
}

final class Comentario
{
    // Dois traits com um método descricao(): escolhemos qual vale
    // e damos outro nome ao que ficou de fora
    use TemDatas, FormataParaLog, FormataParaTela {
        FormataParaTela::descricao insteadof FormataParaLog;
        FormataParaLog::descricao as descricaoTecnica;
    }

    public function __construct(
        public string $texto,
    ) {
    }

    public function rotulo(): string
    {
        return "Comentário: {$this->texto}";
    }
}

$agora = new DateTimeImmutable('2026-12-10 09:00');

$categoria = new Categoria('Orientação a Objetos');
$categoria->registrarCriacao($agora);
$categoria->tocar($agora->modify('+2 hours'));
echo "{$categoria->nome} → /{$categoria->slug()} | criada {$categoria->criadoEm->format('H:i')}, atualizada {$categoria->atualizadoEm->format('H:i')}\n";

$comentario = new Comentario('Ótimo post');
$comentario->registrarCriacao($agora);
echo $comentario->descricao() . ' | ' . $comentario->descricaoTecnica() . "\n";

echo 'Traits da Categoria: ' . implode(', ', class_uses($categoria)) . "\n";
var_dump($categoria instanceof TemDatas); // trait não é tipo: sempre false
