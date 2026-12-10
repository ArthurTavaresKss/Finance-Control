<p align="center">
  <img src="https://raw.githubusercontent.com/ArthurTavaresKss/Finance-Control/main/public/assets/img/logo.png" alt="Finance Control" width="160">
</p>

<p align="center">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue.svg" alt="License: MIT"></a>
</p>

<h1 align="center">Finance Control — Documentação Técnica</h1>

<p align="center"><a href="README.md">Voltar ao README</a> · <a href="INSTALL.md">Instalação</a></p>

---

## 1. Visão geral

O Finance Control é uma aplicação web de finanças pessoais construída em PHP puro, sem framework de backend. Utiliza PDO para acessar MySQL/MariaDB e sessões PHP para autenticação.

O sistema organiza os dados por usuário. Cada transação, recorrência ou modelo pertence ao usuário autenticado; as consultas dessas entidades são filtradas pelo identificador do usuário.

**Versão documentada:** 2.0.0 (`config/version.php`).

## 2. Funcionalidades e fluxo do sistema

### 2.1 Cadastro e autenticação

O usuário pode criar uma conta com nome de usuário, e-mail e senha. Após o cadastro, a sessão é iniciada e o usuário é direcionado à área autenticada.

No login, o sistema verifica o hash da senha, regenera o identificador de sessão e registra o momento do último acesso. Há limitação de tentativas consecutivas e expiração da sessão após uma hora de inatividade.

### 2.2 Transações

O usuário registra entradas e saídas com:

- tipo (Entrada ou Saída);
- descrição;
- valor;
- categoria;
- data da transação.

A listagem permite filtrar por intervalo de datas, tipo, texto da descrição, categoria e comparação de valor. Os resultados são paginados.

### 2.3 Transações recorrentes

Recorrências representam receitas ou despesas mensais, por exemplo salário, aluguel ou assinatura. Cada registro possui tipo, descrição, valor, categoria, dia de cobrança, mês de início e término opcional.

O dia de cobrança aceito é de **1 a 28**. O período de início e término é validado antes de salvar. As recorrências ativas no mês selecionado são consideradas nos indicadores e agrupamentos do painel; o código não cria automaticamente uma linha mensal em `transacoes` para cada ocorrência.

### 2.4 Modelos

A área chamada **Modelos** na interface corresponde à tabela `predefinicoes`. Cada modelo guarda tipo, descrição, valor e categoria. Ele pode preencher automaticamente os campos de um novo formulário de transação ou recorrência.

### 2.5 Painel

O painel permite escolher mês e ano e apresenta:

- saldo do mês (entradas menos saídas);
- totais de entradas e saídas;
- variação em relação ao mês anterior;
- distribuição de entradas e saídas por categoria, com valores e percentuais;
- maior entrada e maior saída do período;
- histórico anual e saldo acumulado.

Os indicadores do mês combinam transações datadas naquele mês com recorrências cujo período inclui o mês selecionado. O Chart.js é servido a partir dos arquivos locais do projeto, sem CDN.

### 2.6 Importação e exportação CSV

O sistema permite importar e exportar três conjuntos de dados: transações, recorrências e modelos.

**Importação:**
- aceita UTF-8 (com ou sem BOM) e Windows-1252;
- detecta `;` ou `,` como separador;
- limita o arquivo a 2 MB e a 5.000 linhas de dados;
- valida o cabeçalho e as linhas antes de inserir;
- grava todos os registros em uma única transação do banco: se uma linha for inválida, nada daquele arquivo é importado;
- informa a linha e o motivo do erro.

Os cabeçalhos e exemplos esperados aparecem na própria página de importação. O arquivo deve respeitar as colunas e a ordem exibidas para o tipo de dado selecionado.

**Exportação:** os arquivos são gerados em UTF-8 com BOM e separados por ponto e vírgula. Campos textuais que começam com caracteres capazes de iniciar fórmulas em planilhas recebem proteção para reduzir o risco de injeção de fórmulas.

### 2.7 Perfil e exclusão

A área Perfil permite alterar nome de usuário e e-mail, trocar a senha e encerrar a sessão. A exclusão de conta é definitiva e remove também os registros relacionados por meio das chaves estrangeiras com `ON DELETE CASCADE`.

Lançamentos, recorrências e modelos individuais têm uma janela de **2 minutos** para desfazer uma exclusão. Essa opção não se aplica à exclusão da conta.

## 3. Arquitetura da aplicação

### 3.1 Entrada das requisições

O Apache publica a pasta `public/`. O `.htaccess` dessa pasta:
- remove `.php` das URLs digitadas;
- resolve rotas limpas, como `/transacoes` e `/dashboards`;
- encaminha rotas inexistentes para a página 404;
- desativa a listagem de diretórios.

No XAMPP, o `.htaccess` da raiz encaminha as requisições para `public/`. No Docker, o `DocumentRoot` do Apache já aponta diretamente para `/var/www/html/public`.

### 3.2 Componentes PHP

| Arquivo | Responsabilidade |
|---|---|
| `config/db.php` | Cria a conexão PDO usando variáveis de ambiente e valores padrão para XAMPP |
| `config/version.php` | Define `APP_VERSION` |
| `includes/bootstrap.php` | Carrega componentes comuns, define fuso horário, trata erros, verifica manutenção e inicia sessão/cabeçalhos |
| `includes/auth.php` | Exige autenticação, aplica expiração por inatividade e invalida sessões após exclusão de conta ou troca de senha |
| `includes/helpers.php` | Escape HTML, URLs, sessão, CSRF, mensagens, formatação e funções auxiliares |
| `includes/validation.php` | Validação e normalização compartilhadas por formulários e importação |
| `includes/functions.php` | Consultas e operações de persistência, filtros, paginação e cálculos do painel |
| `includes/layout.php` | Cabeçalho, navegação, campos, diálogos, avisos, paginação e estrutura comum |
| `includes/csv.php` | Leitura, validação, importação e início de exportação CSV |
| `includes/footer.php` | Rodapé e carregamento do JavaScript da aplicação |
| `includes/partials/filtros_comuns.php` | Campos compartilhados de filtro |

O fluxo normal de uma página autenticada é: incluir `includes/auth.php`, que carrega o `bootstrap.php`; validar os dados recebidos; executar as operações através das funções de `includes/functions.php`; e renderizar a página com os componentes de `includes/layout.php`.

### 3.3 Banco de dados e isolamento

O schema inicial está em `production/files/banco.sql`. As tabelas principais são:

| Tabela | Finalidade |
|---|---|
| `usuarios` | Conta, credenciais com hash e estado da conta |
| `transacoes` | Entradas e saídas pontuais |
| `transacoes_recorrentes` | Lançamentos mensais com período de validade |
| `predefinicoes` | Modelos reutilizáveis |
| `tentativas_login` | Falhas recentes de autenticação para limitação de tentativas |
| `_migrations` | Controle das migrations já aplicadas, criado pelo script de migrations |

As tabelas de transações, recorrências e modelos possuem `id_usuario` e chave estrangeira para `usuarios`. A exclusão de um usuário remove os registros dependentes em cascata.

As consultas usam prepared statements. As operações de listagem e edição recebem o identificador do usuário autenticado e o utilizam na condição da consulta; não basta conhecer o ID de um registro para acessá-lo.

### 3.4 Migrations

O schema de instalação inicial está em `production/files/banco.sql`. Alterações posteriores de estrutura devem ser adicionadas como novos arquivos SQL em `migrations/`, em vez de alterar o schema inicial para instalações já existentes.

Migrations presentes nesta versão:

| Arquivo | Alteração |
|---|---|
| `0001_CREATE_TABLE_PREDEFINICOES.sql` | Cria `predefinicoes`, caso ainda não exista |
| `0002_UTF8MB4_E_INDICES.sql` | Converte tabelas para `utf8mb4` e cria índices de consulta por usuário/data |
| `0003_CREATE_TABLE_TENTATIVAS_LOGIN.sql` | Cria `tentativas_login` |
| `0004_REMOVE_CONTAS_DESATIVADAS.sql` | Remove contas antigas marcadas como inativas (`ativo = 0`) |

A migration `0004` é destrutiva para as contas inativas herdadas da versão anterior: pelas chaves estrangeiras em cascata, os dados relacionados também são removidos. No fluxo Docker, o Auto-Deploy faz backup antes de executar migrations.

O script `production/files/run-migrations.sh` cria `_migrations`, valida o padrão de nome `NNNN_DESCRICAO.sql` e executa apenas arquivos ainda não registrados. Migrations já aplicadas não devem ser editadas; uma alteração nova deve receber um novo número/arquivo.

## 4. Segurança

A versão 2.0.0 introduz controles em diferentes camadas:

### 4.1 Sessões

- nome de sessão `fc_session`;
- `session.use_strict_mode` e `session.use_only_cookies`;
- cookie `HttpOnly` e `SameSite=Lax`;
- atributo `Secure` quando a requisição chega por HTTPS ou contém `X-Forwarded-Proto: https`;
- regeneração do identificador ao autenticar;
- encerramento após uma hora sem atividade;
- encerramento da sessão quando a conta deixa de existir ou o hash da senha muda.

### 4.2 CSRF e métodos HTTP

As operações que alteram dados utilizam POST e token CSRF validado no servidor. O logout também é POST; exclusões não são disparadas por links GET. O token é incluído nos formulários pelo helper `csrf_field()`.

### 4.3 Cabeçalhos HTTP

O bootstrap envia, entre outros, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: same-origin` e uma Content Security Policy que restringe scripts, estilos, imagens, fontes, conexões e formulários à própria origem (com `data:` permitido para imagens).

Por causa da CSP, a aplicação evita JavaScript inline; o comportamento da interface fica em arquivos locais.

### 4.4 Autenticação e credenciais

- limite de 5 tentativas por e-mail e 20 por IP em uma janela de 15 minutos;
- hash de senha com `password_hash()` e verificação com `password_verify()`;
- senha de 8 a 72 caracteres;
- `password_needs_rehash()` permite atualizar o hash no login;
- mudança de senha invalida as outras sessões quando elas voltam a fazer uma requisição.

O endereço IP utilizado pelo limitador é `REMOTE_ADDR`. Atrás de um proxy reverso, esse endereço pode ser o do próprio proxy; nesse cenário, o limite por IP pode ser compartilhado entre usuários. O limite por e-mail continua ativo.

### 4.5 Erros, consultas e arquivos

- a página 500 exibe uma mensagem genérica; detalhes técnicos são registrados no log;
- queries de dados usam PDO com prepared statements nativos;
- os valores de saída HTML passam por escape;
- as consultas de dados financeiros são limitadas ao usuário autenticado;
- o Docker configura o Apache para servir apenas `public/`;
- `config/` e `includes/` também possuem regras `.htaccess` de bloqueio;
- o CSV exportado protege campos que poderiam ser interpretados como fórmulas por planilhas.

**Limitação conhecida:** recuperação de senha por e-mail não está implementada, pois o projeto não possui fluxo SMTP de recuperação.

## 5. Interface e acessibilidade

A interface usa tipografia do sistema e CSS local. O tema claro/escuro acompanha `prefers-color-scheme`; a folha de estilos também considera preferência por contraste aumentado. O layout muda conforme a largura da tela: navegação superior no desktop e barra de abas no celular; tabelas/listas adaptam sua apresentação para telas menores.

Há foco visível, link para pular ao conteúdo, rótulos associados a campos, atributos ARIA em componentes relevantes, diálogos para formulários e alvos de toque dimensionados para uso móvel. A animação considera a preferência de movimento reduzido do sistema.

## 6. Testes automatizados

Execute:

```bash
php tests/run.php
```

A suíte não exige framework externo de testes. Ela cobre validação de tipo, valores e datas, períodos recorrentes, usuário/senha, escape HTML, formatação monetária, cálculo de variação e leitura de CSV. No Auto-Deploy, os testes são executados dentro do container da aplicação antes das migrations.

## 7. Diretórios

```text
Finance-Control/
├── config/
├── includes/
│   └── partials/
├── public/
│   └── assets/
│       ├── css/
│       ├── img/
│       └── js/
├── tests/
├── tools/
├── migrations/
└── production/
    ├── files/
    ├── install.sh
    └── uninstall.sh
```

Na instalação Docker, `production/files/` fornece Dockerfile, Compose, schema inicial, scripts operacionais e unit file do systemd. O instalador copia esses arquivos para `/opt/financecontrol`; o código da aplicação fica em `/opt/financecontrol/app`.

---

Arthur Tavares — [GitHub](https://github.com/ArthurTavaresKss)
