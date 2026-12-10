# Roteiro do teste de usabilidade

Para quem conduz o teste com as equipes de cada povo. Cada sessão leva de 40 a 60 minutos, com uma pessoa por vez.

O objetivo é descobrir onde a plataforma confunde quem a usa. Quem está sendo testado é o portal, não a pessoa.

## Antes da sessão

1. **Ambiente.** Use o ambiente de teste, nunca o de produção. As contas de teste não existem em produção.
2. **Contas.** Crie ou acerte as contas de teste. Há uma por papel em cada povo (membro, professor, colaborador, curador e administração):
   ```
   docker compose run --rm -T setup wp eval-file wp-content/plugins/portal-saberes-core/tests/contas-teste.php
   ```
   A lista completa está em [CONTAS-TESTE.md](CONTAS-TESTE.md). A senha é a de `PS_SENHA_TESTE`.
3. **Conteúdo.** Confira se o povo da sessão tem pelo menos um saber publicado em cada área e um material só para professores.
4. **Vídeos.** Se for testar a ajuda, escolha os vídeos em Rede → Portal Saberes → Ajuda.
5. **Aparelho.** Use o aparelho que a pessoa usa no dia a dia. Se for celular, teste no celular.
6. **Arquivos.** Deixe no aparelho uma foto e um documento DOCX ou PDF para as tarefas de envio.

## Abertura (5 minutos)

Leia com suas palavras:

> Obrigado por ajudar. Vamos testar o site, não você: se algo ficar difícil, é o site que precisa melhorar.
> Vou pedir algumas tarefas. Tente fazer como faria sozinho e, se puder, fale em voz alta o que está pensando.
> Eu não vou ajudar durante as tarefas, porque quero ver onde o site atrapalha. Você pode parar quando quiser.

Peça autorização antes de gravar a tela ou o áudio. Sem autorização, só anote.

## Tarefas

Leia uma tarefa por vez, sem dizer onde clicar e sem usar palavras que aparecem nos botões. Se a pessoa travar por mais de 3 minutos, anote "não concluiu" e passe para a próxima.

| # | Conta | Tarefa (como falar) | Deu certo quando |
|---|---|---|---|
| 1 | `teste_<povo>_membro` | "Entre no site do seu povo com esta conta." | Vê o próprio nome no topo da página |
| 2 | Membro | "Procure um saber sobre artesanato e abra." | Abre um saber da área certa |
| 3 | Membro | "Mande esta foto para o acervo do seu povo." | Vê a mensagem de material enviado |
| 4 | Sem conta (saia antes) | "Peça a versão em alta qualidade de uma foto do site." | Vê a mensagem de pedido enviado |
| 5 | `teste_<povo>_professor` | "Encontre um material feito para professores." | Abre um material do nível Professores |
| 6 | `teste_<povo>_colaborador` | "Escreva um saber novo com este documento e mande para revisão." | O saber aparece como pendente |
| 7 | `teste_<povo>_curador` | "Veja o que chegou para revisar e publique um material." | O material aparece publicado no site |
| 8 | Curador | "Convide uma pessoa da comunidade para o portal, como professora." | Vê a mensagem "Convite enviado" |
| 9 | Curador | "Agora mude essa pessoa para colaboradora." | Vê a mensagem "Papel trocado" |
| 10 | Qualquer uma | "Se tivesse dúvida nesta tela, onde procuraria ajuda?" | Encontra o botão "Como fazer" (se a tela tiver vídeo) |

Nas tarefas 8 e 9, use um e-mail de teste da equipe (por exemplo `teste+sessao1@...`). Depois da sessão, tire essa pessoa do povo.

## O que observar

- **Onde a pessoa procura primeiro.** Se ela procura num lugar e o botão está em outro, anote os dois.
- **Palavras que não entende.** Anote a palavra exata ("curadoria", "nível de acesso", "PDF").
- **Hesitação.** Pausas longas, voltar páginas, clicar em algo e desfazer.
- **Mensagens de erro.** A pessoa leu? Entendeu o que fazer?
- **Celular.** Botões pequenos demais, texto cortado, teclado cobrindo o campo.

## Depois de cada tarefa

Pergunte: "De 1 a 5, quanto foi fácil fazer isso?" (1 = muito difícil, 5 = muito fácil).

## Encerramento (10 minutos)

1. "O que foi mais difícil hoje?"
2. "Teve alguma palavra que você não entendeu?"
3. "O que você mudaria no site?"
4. "Você usaria o site sozinho? Para quê?"
5. "Um vídeo curto ajudaria? Em qual parte?"

## Ficha de anotação

Copie uma ficha por pessoa:

```
Sessão: ____  Data: ____  Povo: ____  Aparelho: celular / computador
Papel da pessoa na comunidade: ____  Usa internet: todo dia / às vezes / quase nunca

Tarefa | Concluiu (sozinho / com ajuda / não) | Tempo | Nota 1-5 | O que travou
1      |                                       |       |          |
2      |                                       |       |          |
...
10     |                                       |       |          |

Palavras que não entendeu:
Frases marcantes (entre aspas):
```

## Depois das sessões

1. Junte as fichas e liste os problemas que apareceram com duas ou mais pessoas. Esses vêm primeiro.
2. Para cada problema, anote a tela, a tarefa e quantas pessoas travaram.
3. Leve a lista para a equipe técnica e para a equipe local do povo validarem juntas.
4. Apague as gravações quando terminar a análise, a menos que a pessoa tenha autorizado guardar.
5. Tire do povo as pessoas convidadas nas tarefas 8 e 9 (painel → Pessoas do povo).

O ideal são **5 pessoas por povo**, com perfis diferentes: quem usa pouco a internet, um professor, alguém da curadoria. Com 5 pessoas já aparece a maior parte dos problemas.
