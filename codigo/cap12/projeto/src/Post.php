<?php

declare(strict_types=1);

require_once __DIR__ . '/utilitarios.php'; // gerarSlug(), resumirTexto() e tempoDeLeitura(), do Capítulo 6

final class Post
{
    // No Capítulo 13, estas constantes viram um enum
    public const string RASCUNHO = 'rascunho';
    public const string PUBLICADO = 'publicado';

    public private(set) string $titulo {
        set(string $valor) {
            $valor = trim($valor);

            if ($valor === '' || mb_strlen($valor) > 200) {
                throw new InvalidArgumentException('O título deve ter de 1 a 200 caracteres.');
            }

            $this->titulo = $valor;
        }
    }

    public private(set) string $conteudo {
        set(string $valor) {
            if (trim($valor) === '') {
                throw new InvalidArgumentException('O post precisa de conteúdo.');
            }

            $this->conteudo = $valor;
        }
    }

    public private(set) string $slug;
    public private(set) string $status = self::RASCUNHO;
    public private(set) ?DateTimeImmutable $publicadoEm = null;
    public private(set) ?int $id = null;

    // Propriedades virtuais: calculadas a partir do conteúdo, a cada leitura
    public string $resumo {
        get => resumirTexto($this->conteudo, 120);
    }

    public int $minutosDeLeitura {
        get => tempoDeLeitura($this->conteudo);
    }

    public bool $estaPublicado {
        get => $this->status === self::PUBLICADO;
    }

    public function __construct(
        string $titulo,
        string $conteudo,
        public readonly int $autorId,
        ?string $slug = null,
    ) {
        $this->titulo = $titulo;
        $this->conteudo = $conteudo;
        $this->slug = $slug ?? gerarSlug($titulo);
    }

    /**
     * Recria um post que já existe, a partir de uma linha da tabela posts.
     */
    public static function reconstituir(array $linha): self
    {
        $post = new self($linha['titulo'], $linha['conteudo'], $linha['autor_id'], $linha['slug']);
        $post->status = $linha['status'];
        $post->publicadoEm = $linha['publicado_em'] !== null ? new DateTimeImmutable($linha['publicado_em']) : null;
        $post->id = $linha['id'];

        return $post;
    }

    public function editar(string $titulo, string $conteudo): void
    {
        $this->titulo = $titulo;
        $this->conteudo = $conteudo;

        // Enquanto é rascunho, o endereço acompanha o título.
        // Depois de publicado, o slug não muda, para não quebrar links.
        if (!$this->estaPublicado) {
            $this->slug = gerarSlug($titulo);
        }
    }

    public function publicar(DateTimeImmutable $agora): void
    {
        if ($this->estaPublicado) {
            return; // publicar duas vezes não muda a data original
        }

        $this->status = self::PUBLICADO;
        $this->publicadoEm = $agora;
    }

    public function voltarParaRascunho(): void
    {
        $this->status = self::RASCUNHO;
        $this->publicadoEm = null;
    }

    public function atribuirId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('Este post já tem id.');
        }

        $this->id = $id;
    }
}
