<p align="center">
  <img src="https://raw.githubusercontent.com/ArthurTavaresKss/Finance-Control/main/public/assets/img/logo.png" alt="Finance Control" width="160">
</p>
<p align="center">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue.svg" alt="License: MIT"></a>
</p>

<h1 align="center">Finance Control — Documentação Técnica</h1>

<p align="center"><a href="README.md">Voltar ao README</a></p>

---

## Índice

- [Visão geral](#visão-geral)
- [Fluxo do sistema](#fluxo-do-sistema)
- [Arquitetura](#arquitetura)
- [Estrutura de diretórios](#estrutura-de-diretórios)
- [Banco de dados](#banco-de-dados)

## Visão geral

O Finance Control é um gerenciador de finanças pessoais construído em PHP puro, com banco de dados MySQL/MariaDB e autenticação por sessão. O objetivo do sistema é oferecer um fluxo simples e direto para registro de receitas e despesas, sem dependências de frameworks externos.

## Fluxo do sistema

1. **Cadastro e login do usuário**
   O acesso ao sistema é feito pela área pública em `public/login.php`. Após o login, uma sessão é criada e o usuário passa a ter acesso às páginas internas.

2. **Gerenciamento de transações**
   O usuário pode cadastrar, editar, visualizar e excluir transações de entrada e saída. Cada transação é vinculada ao usuário autenticado, o que garante isolamento dos dados.

3. **Transações recorrentes**
   O sistema suporta despesas ou receitas recorrentes, como assinaturas, salários e contas fixas. Essas transações têm um dia de ocorrência e podem ter início e término definidos.

4. **Predefinições de transações**
   O usuário pode salvar modelos de transação — tipo, descrição, valor e categoria — para reutilização posterior. Na interface elas se chamam **Modelos**. Ao cadastrar uma nova transação ou recorrência, é possível escolher um modelo no topo do formulário, que preenche os campos automaticamente. Isso agiliza lançamentos repetitivos, como salário ou aluguel.

5. **Painel e indicadores**
   O dashboard apresenta indicadores mensais — entradas, saídas e total movimentado — além de gráficos e agrupamentos por categoria.

6. **Importação e exportação de dados**
   O sistema permite exportar transações, recorrentes e predefinições em CSV, além de importar dados de planilhas manuais no mesmo formato.

## Arquitetura

- **PHP 8 puro com PDO**, prepared statements nativos e erros como exceções. A conexão lê as credenciais de variáveis de ambiente em `config/db.php`.
- **`includes/bootstrap.php`** é o ponto de entrada de toda página: sessão com cookie `HttpOnly`/`SameSite`, cabeçalhos de segurança (CSP sem scripts inline), tratamento central de erros (página 500 genérica, detalhes só no log) e modo manutenção.
- **`includes/auth.php`** protege as páginas internas: exige login, encerra a sessão após 1 hora sem uso, quando a conta é excluída ou quando a senha é trocada em outro dispositivo.
- **`includes/validation.php`** concentra as regras de entrada (tipo, valor no formato brasileiro, datas, dia da recorrência, usuário, senha). Formulários e importação CSV usam as mesmas funções.
- **`includes/functions.php`** concentra o acesso a dados. Toda consulta de lançamentos filtra por `id_usuario`; listas usam `COUNT(*)` + `LIMIT` em vez de carregar tudo.
- **`includes/layout.php`** reúne cabeçalho, navegação (abas no topo no computador e barra de abas no celular), avisos, paginação, diálogos e campos repetidos.
- **`includes/csv.php`** lê CSV em UTF-8 ou Windows-1252, separado por `;` ou `,`, e importa tudo ou nada, apontando a linha com erro.
- Ações que alteram dados são sempre **POST com token CSRF**. Exclusões podem ser desfeitas por 2 minutos.
- A interface usa a fonte do sistema, segue o modo claro/escuro do aparelho, tem foco visível, alvos de toque de 44 px e contraste AA. Não há dependências externas no navegador (o Chart.js é servido localmente).

## Estrutura de diretórios

| Diretório       | Descrição                                                          |
|------------------|---------------------------------------------------------------------|
| `public/`        | Páginas acessíveis pelo navegador: login, dashboard, transações, recorrentes, predefinições e perfil |
| `includes/`      | Funções reutilizáveis, autenticação e lógica de negócio             |
| `config/`        | Versão e conexão com o banco de dados                               |
| `tests/`         | Testes automatizados, rodados também a cada deploy                  |
| `tools/`         | Utilitários de linha de comando                                     |
| `production/`    | Arquivos de instalação e configuração para ambiente Docker/produção |
| `migrations/`    | Alterações, mudanças e atualizazções realizadas no banco de dados   |

## Banco de dados

O sistema utiliza as seguintes tabelas principais:

| Tabela                     | Descrição                                        |
|------------------------------|---------------------------------------------------|
| `usuarios`                  | Dados de perfil e autenticação                     |
| `transacoes`                | Movimentações financeiras (entrada/saída)          |
| `transacoes_recorrentes`    | Transações recorrentes, com dia e período de ocorrência |
| `predefinicoes`             | Modelos reutilizáveis de transação                 |
| `tentativas_login`          | Falhas de login recentes, para limitar força bruta  |


---

Arthur Tavares — [GitHub](https://github.com/ArthurTavaresKss)
