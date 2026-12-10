<?php

declare(strict_types=1);

require_once __DIR__ . '/../utilitarios.php'; // gerarSlug(), resumirTexto() e tempoDeLeitura(), do Capítulo 6
require_once __DIR__ . '/PostStatus.php';

final class Post
{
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
    public private(set) PostStatus $status = PostStatus::Rascunho;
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
        get => $this->status === PostStatus::Publicado;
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
        $post->status = PostStatus::from($linha['status']); // ValueError se o banco tiver um valor desconhecido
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

        $this->mudarPara(PostStatus::Publicado);
        $this->publicadoEm = $agora;
    }

    public function voltarParaRascunho(): void
    {
        if (!$this->estaPublicado) {
            return;
        }

        $this->mudarPara(PostStatus::Rascunho);
        $this->publicadoEm = null;
    }

    private function mudarPara(PostStatus $novo): void
    {
        if (!$this->status->podeIrPara($novo)) {
            throw new LogicException("Um post {$this->status->rotulo()} não pode ir para {$novo->rotulo()}.");
        }

        $this->status = $novo;
    }

    public function atribuirId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('Este post já tem id.');
        }

        $this->id = $id;
    }
}
