# Controle de Estoque em PHP + MySQL

Sistema simples de controle de estoque que fiz para estudar PHP com banco de
dados, pensando na rotina de uma loja pequena aqui da região — daquelas que
vendem material de construção e gás e ainda controlam tudo no caderno ou numa
planilha solta.

A ideia é resolver o básico bem feito: saber quanto tem de cada produto, o que
está acabando e quem mexeu no estoque.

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
