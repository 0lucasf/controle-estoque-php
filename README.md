# Controle de Estoque em PHP + MySQL

[![CI](https://github.com/0lucasf/controle-estoque-php/actions/workflows/ci.yml/badge.svg)](https://github.com/0lucasf/controle-estoque-php/actions/workflows/ci.yml)

Sistema simples de controle de estoque que fiz para estudar PHP com banco de
dados, pensando na rotina de uma loja pequena aqui da região — daquelas que
vendem material de construção e gás e ainda controlam tudo no caderno ou numa
planilha solta.

A ideia é resolver o básico bem feito: saber quanto tem de cada produto, o que
está acabando e quem mexeu no estoque.


## Telas

Capturas reais do sistema rodando localmente, com os dados fictícios de exemplo do `database.sql`:

![Dashboard com alertas de reposição](docs/screenshots/dashboard.png)
![Lista de produtos com saldo e estoque mínimo](docs/screenshots/produtos.png)

## O que ele faz

- Login com senha criptografada (`password_hash`)
- Cadastro de produtos com SKU, categoria, preço e estoque mínimo
- Entrada e saída de mercadoria, com histórico de quem fez e quando
- Não deixa registrar saída maior que o saldo — o erro aparece na tela
- Dashboard com total de produtos, itens, valor em estoque e alerta de reposição
- Busca de produto por nome ou SKU
- Relatório com movimentações dos últimos 30 dias e lista do que precisa repor

Uma decisão que tomei: o saldo de um produto só muda por movimentação. Na tela
de edição não dá para alterar a quantidade direto, senão o histórico perde o
sentido.

## Tecnologias

- PHP 8 (orientado a objetos, sem framework)
- MySQL com PDO e prepared statements em todas as consultas
- HTML e CSS puro, sem biblioteca de front-end

## Como rodar

Você precisa de PHP 8+ e MySQL (ou MariaDB). Com XAMPP também funciona.

1. Importe o banco:

   ```bash
   mysql -u root -p < database.sql
   ```

   Isso cria o banco `controle_estoque`, as tabelas e alguns produtos de
   exemplo (botijão de gás, cimento, tijolo etc.).

2. Configure a conexão:

   ```bash
   cp config.example.php config.php
   ```

   Edite o `config.php` com usuário e senha do seu MySQL. Esse arquivo está
   no `.gitignore`, então suas credenciais não vão para o GitHub.

3. Suba o servidor embutido do PHP apontando para a pasta `public`:

   ```bash
   php -S localhost:8000 -t public
   ```

4. Acesse <http://localhost:8000> e entre com o usuário de teste:

   - **E-mail:** `admin@exemplo.com`
   - **Senha:** `admin123`

   É só um usuário de exemplo criado pelo `database.sql` — troque a senha se
   for usar de verdade.

## Estrutura

```
controle-estoque-php/
├── config.example.php   # modelo de configuração do banco
├── database.sql         # criação das tabelas + dados de exemplo
├── public/              # páginas acessíveis pelo navegador
│   ├── index.php        # dashboard
│   ├── login.php
│   ├── produtos.php     # listagem e busca
│   ├── produto_form.php # cadastro e edição
│   ├── movimentar.php   # registrar entrada/saída
│   ├── movimentacoes.php
│   ├── relatorio.php
│   └── assets/css/
└── src/                 # lógica e acesso ao banco
    ├── Database.php
    ├── Auth.php
    ├── ProdutoRepository.php
    ├── MovimentacaoRepository.php
    └── helpers.php
```

## O que aprendi fazendo

- Prepared statements de verdade: nada de montar SQL concatenando variável.
- Transação no banco: a movimentação e a atualização do saldo acontecem
  juntas ou não acontecem. Sem isso, um erro no meio deixava o saldo errado.
- `password_hash`/`password_verify` em vez de guardar senha em texto puro.
- Token CSRF nos formulários e escape na exibição (`htmlspecialchars`) para
  não deixar brecha de XSS.
- Validar no servidor mesmo já tendo validação no formulário — o navegador
  não é garantia de nada.

## Limitações (por enquanto)

- Só existe um tipo de usuário, sem níveis de permissão.
- O relatório é simples, sem exportação para Excel/PDF.
- Não tem cadastro de fornecedor nem controle de validade de lote.

É um projeto de estudo e portfólio, não está rodando em nenhuma empresa.

## Modelagem do banco

![Diagrama entidade-relacionamento do controle de estoque: cada movimentação pertence a exatamente um produto e um usuário (ambas as FKs são NOT NULL); produtos e usuários podem ter zero ou muitas movimentações.](docs/diagrams/modelo-de-dados.svg)

[Ampliar diagrama](docs/diagrams/modelo-de-dados.svg)

Leitura do diagrama: a cardinalidade foi conferida no `database.sql` — FK marcada `NULL` é opcional (0..1) e campo sem marca é `NOT NULL`. O quadro inferior separa o que o **banco** garante (FK, `CHECK`, trigger, `ENUM`) do que a **aplicação** garante (regra no PHP). Fonte editável (Mermaid): [docs/diagrams/modelo-de-dados.mmd](docs/diagrams/modelo-de-dados.mmd).

## Regras de negócio e exemplo

- **Saldo só muda por movimentação**: editar o produto não altera a
  quantidade; entrada/saída grava a movimentação e atualiza o saldo na
  mesma transação (os dois ou nenhum).
- **Saída maior que o saldo é recusada** com o erro na tela. Exemplo: com
  10 botijões em estoque, uma saída de 11 não grava nada; saída de 4
  deixa saldo 6 e um registro no histórico com quem fez e quando.
- **Alerta de reposição**: produto com `quantidade <= estoque_minimo`
  aparece no dashboard e no relatório de reposição.
- SKU é único; preço e quantidades são validados no servidor (nada de
  preço negativo ou quantidade fracionada onde não cabe).

## Segurança e erros

- **Login com limite de tentativas:** 10 falhas em 15 minutos para o
  mesmo par conta + IP bloqueiam novas tentativas até a janela passar
  (HTTP 429 com `Retry-After`); acerto limpa o contador e o bloqueio
  não se estende sozinho. O contador fica num arquivo no diretório
  temporário do servidor — em hospedagem com vários servidores, o
  limite vale por servidor.
- **Headers de segurança** em todas as páginas: CSP (`script-src`
  só do próprio site), `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`, `Permissions-Policy` e HSTS quando a requisição
  já é HTTPS (o cookie de sessão também ganha `Secure` em HTTPS).
- **Credencial de demonstração só em localhost:** a conta de exemplo
  do `database.sql` e a senha de banco padrão (vazia ou `masterkey`)
  são recusadas fora de localhost. Para publicar, troque a senha do
  usuário no banco e a do banco no `config.php`; para uma demonstração
  pública consciente, declare `'permitir_credencial_demo' => true`
  no `config.php`.

- Login com `password_verify` sobre hash bcrypt; a senha de exemplo do
  `database.sql` é pública de propósito (dado fictício de estudo) e
  **precisa ser trocada** antes de qualquer uso real.
- Sessão com cookie `httponly`/`samesite=Lax`, regeneração do ID no login
  e token CSRF nos formulários que gravam dados.
- Consultas com prepared statements do PDO e saída escapada com
  `htmlspecialchars` (sem brecha de XSS pelos campos de texto).
- O `config.php` fica fora do Git pelo `.gitignore`. Para uso real, crie
  um usuário MySQL/MariaDB próprio, só com acesso a este banco, em vez de
  usar o `root` — em instalações Debian/Ubuntu o `root` do MariaDB usa
  autenticação pelo socket do sistema e a conexão do PHP com
  `root`/senha vazia é recusada (`Access denied for user 'root'@'localhost'`).
- Validação é feita no servidor; quando uma regra recusa a operação, a
  tela mostra o motivo e mantém o que foi digitado.

## Backup e atualização de um banco existente

O `database.sql` cria tabelas com `IF NOT EXISTS` e os exemplos só entram
se ainda não existirem, então importar de novo não duplica os dados de
exemplo — mas ele **não é ferramenta de migração**: mudança de estrutura
num banco com dados reais deve ser um script de `ALTER TABLE` separado,
testado antes numa cópia.

Backup e restauração com as ferramentas oficiais:

```bash
# usuário numa variável de ambiente temporária; a senha o próprio
# cliente pede no prompt (-p sem valor), sem eco e sem ir para o histórico
read -r -p 'Usuário do MySQL: ' DB_USER
export DB_USER
mysqldump -u "$DB_USER" -p controle_estoque > backup-AAAA-MM-DD.sql
mysql -u "$DB_USER" -p controle_estoque < backup-AAAA-MM-DD.sql   # restaura por cima: confira o banco alvo antes
unset DB_USER
```

Antes de qualquer atualização de estrutura: backup, teste do script numa
cópia restaurada, e só então aplicação no banco em uso.

## Testes

Suíte de integração em `tests/integracao.php` (18 casos), rodada no CI
contra um **MariaDB 10.11 real**: o workflow importa o `database.sql`
duas vezes (reimportar não duplica os exemplos), roda os testes
(funcional, permissões/login de exemplo, precisão monetária,
transação/rollback e concorrência com dois processos disputando o
mesmo registro) e faz backup com `mysqldump` restaurando num banco
novo e comparando as contagens. Também confere a sintaxe PHP
(`php -l`) em PHP 8.2 e 8.3.

Para rodar local, com um banco descartável criado pelo `database.sql`:

```bash
TEST_DSN='mysql:host=127.0.0.1;dbname=controle_estoque;charset=utf8mb4' \
TEST_USER=root TEST_PASS=... php tests/integracao.php
```

Os testes usam dados fictícios com prefixo `TESTE-` e apagam tudo no
fim. Roteiro manual rápido, com os exemplos recém-importados:

1. Entrar com o usuário de exemplo e conferir o dashboard.
2. Registrar uma saída menor que o saldo e ver saldo + histórico juntos.
3. Tentar saída maior que o saldo: recusada, saldo intacto.
4. Tentar excluir produto com movimentação: recusado, histórico fica.

Há ainda a suíte de segurança de login em `tests/seguranca.php`
(19 casos, sem banco): limite de tentativas por conta + IP,
credencial de demonstração só em localhost e senha de banco
padrão recusada fora de localhost e página genérica de erro interno sem vazar detalhe. Ela roda no CI em PHP 8.2 e
8.3 (`php tests/seguranca.php` para rodar local). Somando as
suítes, o projeto tem 37 casos de teste.

## Licença e autoria

Feito por Lucas França como projeto de estudo/portfólio. Licença MIT —
veja o arquivo [LICENSE](LICENSE).
