# Contas de teste

Uma conta para cada perfil de acesso, em cada povo, e mais três que atravessam povos.
Servem só para ambiente local e de homologação. O script recusa rodar com `PS_AMBIENTE=production`.

- **Senha de todas:** o valor de `PS_SENHA_TESTE` no `.env` (padrão `Teste-Acesso-2026`).
- **Entrar:** `http://<PS_DOMINIO>/<povo>/entrar/`. Por exemplo, `http://192.168.3.202/xokleng/entrar/`.
- **Painel:** `http://<PS_DOMINIO>/<povo>/wp-admin/`.
- **Login:** pode ser o usuário (`teste_xokleng_membro`) ou o e-mail (`teste_xokleng_membro@exemplo.org`).

## Lembrete: uma sessão, permissão por povo

O login vale para a rede inteira. Quem entra no Xokleng já está logado no Kaingang e no Guarani.
O que muda de um povo para outro é **o que a conta vê e edita**, e isso depende de ela ser membro daquele povo.
Quem entra num povo do qual não faz parte vê a tela "Você entrou, mas ainda não faz parte deste povo".

## Contas por povo

Existem as mesmas cinco contas para `xokleng`, `kaingang` e `guarani`. Troque o nome do povo no login.

| Conta | Papel no povo | Conteúdo público | Só o povo | Professores indígenas | No painel |
|---|---|:-:|:-:|:-:|---|
| `teste_<povo>_membro` | Assinante | ✅ | ✅ | ❌ | Só o próprio perfil |
| `teste_<povo>_professor` | Professor Indígena | ✅ | ✅ | ✅ | Só o próprio perfil |
| `teste_<povo>_colaborador` | Colaborador da Aldeia | ✅ | ✅ | ❌ | Cria rascunhos e envia mídia; não publica |
| `teste_<povo>_curador` | Curador da Comunidade | ✅ | ✅ | ✅ | Publica e edita o conteúdo de todos do povo |
| `teste_<povo>_admin` | Administrador do site | ✅ | ✅ | ✅ | Tudo no site do povo (usuários, aparência, ajustes) |

Fora do próprio povo, todas essas contas viram "fora do povo": veem só o conteúdo público.

## Contas que atravessam povos

| Conta | Vínculos | O que testar |
|---|---|---|
| `teste_dois_povos` | Assinante no Xokleng e no Kaingang | Uma pessoa em mais de um povo: vê o conteúdo "só o povo" nos dois, sem entrar de novo |
| `teste_sem_povo` | Nenhum povo | Conta que existe na rede mas não tem povo: em qualquer aldeia, vê o aviso "fora do povo" |
| `teste_superadmin` | Super admin da rede | Vê tudo em todos os povos e administra a rede (`/wp-admin/network/`) |

## Conferido em 9 de dezembro de 2026

Login de cada conta no Xokleng, abrindo os conteúdos de teste de cada nível (`/xokleng/acervo/teste-acesso-<nível>/`):

| Conta | Público | Só o povo | Professores | `/entrar/` depois do login |
|---|:-:|:-:|:-:|---|
| `teste_xokleng_membro` | 200 | 200 | 403 | volta ao destino |
| `teste_xokleng_professor` | 200 | 200 | 200 | volta ao destino |
| `teste_xokleng_colaborador` | 200 | 200 | 403 | volta ao destino |
| `teste_xokleng_curador` | 200 | 200 | 200 | volta ao destino |
| `teste_xokleng_admin` | 200 | 200 | 200 | volta ao destino |
| `teste_kaingang_membro` | 200 | 403 | 403 | aviso "fora do povo" |
| `teste_kaingang_professor` | 200 | 403 | 403 | aviso "fora do povo" |
| `teste_kaingang_curador` | 200 | 403 | 403 | aviso "fora do povo" |
| `teste_dois_povos` | 200 | 200 | 403 | volta ao destino |
| `teste_sem_povo` | 200 | 403 | 403 | aviso "fora do povo" |
| `teste_superadmin` | 200 | 200 | 200 | volta ao destino |

Os conteúdos `teste-acesso-*` são criados por `tests/fixtures-acesso.php`.

## Criar, acertar e apagar

Rodar da raiz do projeto, com o Docker de pé:

```bash
# Cria as contas, ou devolve cada uma ao papel e aos vínculos da tabela (pode rodar de novo)
docker compose run --rm -T --entrypoint wp setup --url=<PS_DOMINIO> \
  eval-file wp-content/plugins/portal-saberes-core/tests/contas-teste.php

# Apaga todas
docker compose run --rm -T --entrypoint wp setup --url=<PS_DOMINIO> \
  eval-file wp-content/plugins/portal-saberes-core/tests/contas-teste.php remover
```

Rodar de novo também desfaz mudanças feitas à mão: se alguém trocar o papel de uma conta de teste ou adicioná-la a outro povo, o script volta ao que está nesta tabela.

**Antes de ir para produção**, apague as contas e remova `PS_SENHA_TESTE` do `.env`. Esse item já está na lista de conferência do `.env.example`.
