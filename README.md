<p align="center">
  <img src="https://raw.githubusercontent.com/ArthurTavaresKss/Finance-Control/main/public/assets/img/logo.png" alt="Finance Control" width="220">
</p>

<p align="center">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue.svg" alt="License: MIT"></a>
  <img src="https://img.shields.io/badge/version-2.0.0-0d7d49" alt="Version 2.0.0">
</p>

<h1 align="center">Finance Control</h1>

<p align="center">
  Aplicação web de controle financeiro pessoal, desenvolvida em PHP puro.
</p>

<p align="center">
  <a href="INSTALL.md">Instalação e implantação</a> ·
  <a href="ABOUT.md">Documentação técnica</a> ·
  <a href="CHANGELOG.md">Histórico de alterações</a>
</p>

---

## Sobre o projeto

O Finance Control permite registrar receitas e despesas, organizar lançamentos recorrentes, guardar modelos reutilizáveis e acompanhar indicadores financeiros por mês e categoria. O projeto utiliza PHP com PDO, MySQL/MariaDB e uma interface responsiva sem framework de frontend.

A versão documentada neste conjunto de arquivos é a **2.0.0**, conforme `config/version.php`.

## Funcionalidades

- **Transações:** cadastro, edição, exclusão, filtros por período e campos, além de paginação.
- **Recorrências:** cadastro de receitas e despesas mensais com dia de cobrança, início e término opcionais.
- **Modelos:** predefinições reutilizáveis para preencher os formulários de transação ou recorrência.
- **Painel:** saldo mensal, entradas e saídas, comparação com o mês anterior, valores por categoria, maiores lançamentos e histórico anual.
- **CSV:** importação e exportação de transações, recorrências e modelos. A importação aceita UTF-8 ou Windows-1252, valida o arquivo inteiro antes de gravar e informa a linha com erro.
- **Conta:** cadastro, login, edição de perfil, alteração de senha e exclusão definitiva da conta.
- **Experiência de uso:** interface adaptável a desktop e celular, tema claro/escuro conforme o sistema, navegação móvel por abas, foco visível e estados vazios orientativos.
- **Exclusões reversíveis:** lançamentos, recorrências e modelos podem ser restaurados por até 2 minutos após a exclusão.

## Tecnologias

| Camada | Tecnologia |
|---|---|
| Backend | PHP 8+ puro |
| Acesso a dados | PDO e prepared statements nativos |
| Banco | MySQL ou MariaDB |
| Servidor web | Apache |
| Interface | HTML, CSS e JavaScript sem framework |
| Gráficos | Chart.js servido localmente |
| Produção | Docker, Docker Compose e systemd |
| Atualizações | Git + Auto-Deploy por cron |
| Testes | PHP CLI, sem framework externo de testes |

Na implantação Docker desta versão, o container da aplicação é baseado em **PHP 8.3 com Apache** e o banco utiliza **MariaDB 11.4**.

## Instalação

Há dois caminhos:

- **XAMPP:** recomendado para desenvolvimento local.
- **Docker:** recomendado para implantação em servidor Linux.

Consulte o guia completo em [INSTALL.md](INSTALL.md). Ele inclui requisitos, comandos de instalação, configuração de HTTPS, gerenciamento do serviço, Auto-Deploy, migrations, backup, restauração e desinstalação.

## Documentação

| Arquivo | Conteúdo |
|---|---|
| [INSTALL.md](INSTALL.md) | Instalação local e Docker, operação do servidor, deploy, migrations, backup e restauração |
| [ABOUT.md](ABOUT.md) | Funcionalidades, arquitetura, segurança, CSV, interface e estrutura do banco |
| [CHANGELOG.md](CHANGELOG.md) | Mudanças incluídas na versão 2.0.0 |

## Estrutura do projeto

```text
Finance-Control/
├── config/       # Versão e conexão com o banco
├── includes/     # Bootstrap, autenticação, validação, dados e componentes
│   └── partials/ # Partes reutilizáveis da interface
├── public/       # Única área destinada a ser servida pelo Apache
│   └── assets/   # CSS, JavaScript, imagens e Chart.js local
├── tests/        # Testes automatizados
├── tools/        # Ferramentas de linha de comando
├── migrations/   # Evolução incremental do schema
└── production/   # Instalador, desinstalador e arquivos Docker/produção
```

## Licença

Este projeto está licenciado sob a [MIT License](LICENSE).

## Autor

Arthur Tavares — [GitHub](https://github.com/ArthurTavaresKss)
