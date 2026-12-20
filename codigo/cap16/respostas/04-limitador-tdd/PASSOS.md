# Exercício 4: o limitador escrito com TDD

Cada ciclo começou com um teste falhando (vermelho), seguiu com o mínimo de código
para ele passar (verde) e terminou com uma arrumação, rodando os testes de novo (refatorar).

| Ciclo | Teste novo (vermelho) | Código mínimo (verde) | Refatoração |
|---|---|---|---|
| 1 | `primeiroComentario` | `podeComentar()` devolve `true` | nenhuma |
| 2 | `bloqueiaNoMaximo` | lista de envios; `registrar()` guarda; `podeComentar()` compara com o máximo | máximo vira parâmetro do construtor |
| 3 | `contagemPorEmail` | lista separada por e-mail (`array<string, list<...>>`) | nenhuma |
| 4 | `emailNormalizado` | `mb_strtolower(trim())` antes de usar o e-mail | método privado `chave()` |
| 5 | `liberaDepoisDaJanela` | envios guardam a hora do relógio (PSR-20); filtra os antigos; `segundosParaLiberar()` | método privado `enviosRecentes()` usado por todos |
| 6 | `configuracaoInvalida` | validação no construtor | nenhuma |

Repare no ciclo 5: graças ao `RelogioFixo`, o teste "espera" sete minutos em microssegundos.
