<p align="center">
  <img src="https://raw.githubusercontent.com/ArthurTavaresKss/Finance-Control/main/public/assets/img/logo.png" alt="Finance Control" width="160">
</p>
<p align="center">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue.svg" alt="License: MIT"></a>
</p>

<h1 align="center">Finance Control — Instalação</h1>

<p align="center"><a href="README.md">Voltar ao README</a></p>

---

## Índice

- [Requisitos](#requisitos)
- [Instalação](#instalação)
  - [Opção 1: XAMPP (Desenvolvimento Local)](#opção-1-xampp-desenvolvimento-local)
  - [Opção 2: Docker (Recomendado para Produção)](#opção-2-docker-recomendado-para-produção)
    - [Onde fica tudo depois da instalação](#onde-fica-tudo-depois-da-instalação)
    - [Gerenciando o serviço](#gerenciando-o-serviço)
    - [Auto-Deploy](#auto-deploy)
    - [Migrations](#migrations)
    - [Backup e restauração](#backup-e-restauração)
    - [Comandos úteis](#comandos-úteis)
    - [Desinstalação](#desinstalação)
- [Segurança](#segurança)
- [Estrutura do projeto](#estrutura-do-projeto)

## Requisitos

**XAMPP (Desenvolvimento Local)**

- XAMPP (Apache + PHP + MySQL/MariaDB)
- PHP 8.0 ou superior
- Navegador moderno

**Docker (Produção)**

- Servidor Linux **baseado em Ubuntu** (Ubuntu Server 22.04/24.04, por exemplo)
- Docker + Docker Compose
- Git
- Acesso `sudo`

> ⚠️ **O `install.sh` foi desenvolvido e testado para distribuições baseadas em Ubuntu/Debian.** O script usa `apt` para instalar dependências e depende de convenções do `systemd` e do `useradd` do Ubuntu. Ele **não é compatível** com distribuições baseadas em RHEL (RHEL, CentOS, Fedora, Rocky Linux, AlmaLinux), que usam `dnf`/`yum` e podem ter políticas de SELinux diferentes. Um script equivalente para RHEL está nos planos, mas ainda não existe.

## Instalação

### Opção 1: XAMPP (Desenvolvimento Local)

1. Clone o repositório para a raiz do htdocs:

   ```bash
   git clone https://github.com/ArthurTavaresKss/Finance-Control.git /CAMINHO_PARA_O_SEU_HTDOCS/Finance-Control
   ```

2. Configure o XAMPP:

   - Acesse o painel de Admin do XAMPP e clique em **Config** no Apache.
   - Abra o `httpd.conf` e procure por:

     ```
     DocumentRoot "C:/xampp/htdocs"
     <Directory "C:/xampp/htdocs">
     ```

   - Altere para:

     ```
     DocumentRoot "C:/xampp/htdocs/Finance-Control"
     <Directory "C:/xampp/htdocs/Finance-Control">
     ```

   - Salve o arquivo. Essa alteração é necessária por conta dos arquivos `.htaccess`, que dependem dessa estrutura de pastas.

3. Importe o banco de dados:

   - Abra o phpMyAdmin (`http://localhost/phpmyadmin`)
   - Importe o arquivo `production/files/banco.sql` (ele cria o banco `financecontrol` e as tabelas)
   - Importe, em ordem, os arquivos de `migrations/` que ainda não foram aplicados

4. Conexão com o banco: o `config/db.php` lê as variáveis de ambiente `DB_HOST`, `DB_NAME`, `DB_USER` e `DB_PASSWORD`.
   Sem elas, usa `localhost`, `financecontrol`, `root` e senha vazia, que é o padrão do XAMPP. Não é preciso editar o arquivo.

5. (Opcional) Crie um usuário de teste com dados de exemplo:

   ```bash
   php tools/criar_usuario_teste.php
   ```

   Entra com `teste@financecontrol.local` e a senha `Teste@2026`.

6. Acesse o sistema em `http://localhost/`.

7. Rode os testes automatizados: `php tests/run.php`

### Opção 2: Docker (Recomendado para Produção)

Forma recomendada para executar o sistema de maneira isolada, reprodutível e seguindo boas práticas de implantação: usuário de sistema dedicado, sem privilégios de login, e gerenciamento via `systemd`.

1. Clone o repositório para uma pasta temporária:

   ```bash
   git clone https://github.com/ArthurTavaresKss/Finance-Control.git /tmp/finance-install
   ```


2. Entre na pasta de instalação:

   ```bash
   cd /tmp/finance-install/production
   ```

3. Execute o instalador:

   ```bash
   chmod +x install.sh
   ./install.sh -pt 3847
   ```

   Sem `-rp` e `-p`, o instalador gera senhas fortes e as grava em `/opt/financecontrol/.env` (permissão 600). Para ver: `sudo cat /opt/financecontrol/.env`.

   **Parâmetros disponíveis**

   | Parâmetro                    | Descrição                                             |
   |-------------------------------|--------------------------------------------------------|
   | `-rp`, `--root-password`     | Senha do usuário `root` do MariaDB                     |
   | `-p`, `--password`           | Senha do usuário `financeAdmin`                         |
   | `-pt`, `--port`              | Porta de acesso da aplicação (padrão: `3847`)           |
   | `--local`                    | Escuta só em 127.0.0.1, para usar atrás de um proxy HTTPS |

   Senhas informadas precisam ter 12 caracteres ou mais, sem aspas simples nem barra invertida. Numa reinstalação, as senhas do `.env` existente são mantidas, porque o banco já foi criado com elas.

   Exemplo completo:

   ```bash
   ./install.sh -rp "Root@Finance2026!x" -p "User@Finance2026!x" -pt 3847
   ```

4. Aguarde a instalação. O script executa 11 etapas:

   1. Cria o usuário de sistema `financecontrol` (sem shell de login, home em `/opt/financecontrol`)
   2. Verifica/instala Git e Docker, e adiciona o usuário `financecontrol` ao grupo `docker`
   3. Clona a aplicação para `/opt/financecontrol/app`
   4. Copia os arquivos de configuração do Docker
   5. Aplica a senha e a porta personalizadas
   6. Ajusta permissões e cria os arquivos de log
   7. Configura o Auto-Deploy e o backup diário no `cron` do usuário `financecontrol`
   8. Sobe os containers temporariamente, já como o usuário `financecontrol`
   9. Aguarda o MariaDB, cria o schema só se o banco estiver vazio (numa reinstalação os dados são preservados e um backup é feito) e aplica as migrations pendentes
   10. Para os containers (o `systemd` assume o controle a partir daqui)
   11. Cria, habilita e inicia o serviço `systemd`

5. Acesse o sistema em `http://SEU_IP_DO_SERVIDOR:3847` (ou a porta configurada).

6. Remova a pasta temporária:

   ```bash
   rm -rf /tmp/finance-install
   ```

## Onde fica tudo depois da instalação

| Item                          | Local                                          |
|--------------------------------|--------------------------------------------------|
| Aplicação e scripts            | `/opt/financecontrol`                            |
| Código da aplicação (git)      | `/opt/financecontrol/app`                        |
| Backups do banco               | `/opt/financecontrol/backups`                    |
| Usuário de sistema             | `financecontrol` (sem login, dono de todo o diretório acima) |
| Log do Auto-Deploy             | `/var/log/financecontrol/deploy.log`             |
| Log de backup/migrations/restore | `/var/log/financecontrol/database.log`         |
| Serviço systemd                | `financecontrol.service`                         |

Como `/opt/financecontrol` pertence ao usuário `financecontrol`, acessar ou editar arquivos ali como outro usuário exige `sudo`. Os exemplos deste documento já vêm com `sudo -u financecontrol` onde necessário.

## Gerenciando o serviço

Os containers são gerenciados pelo `systemd`, não precisam mais ser subidos manualmente com `docker compose up -d` após um reboot do servidor:

```bash
# Ver status do serviço
sudo systemctl status financecontrol

# Reiniciar os containers (equivalente a "docker compose restart")
sudo systemctl reload financecontrol

# Parar tudo e subir de novo (equivalente a "down" + "up -d")
sudo systemctl restart financecontrol

# Parar tudo
sudo systemctl stop financecontrol

# Subir novamente
sudo systemctl start financecontrol
```

O serviço já está habilitado (`systemctl enable`), então os containers sobem automaticamente se o servidor reiniciar.

## Auto-Deploy

O sistema possui Auto-Deploy configurado no `cron` do usuário `financecontrol`. A cada 5 minutos, o servidor verifica se há novas atualizações no GitHub (uma execução por vez, com trava). Caso exista uma atualização, o processo:

1. Faz backup do banco. Se o backup falhar, o deploy para.
2. Coloca a aplicação em modo manutenção (responde 503 por alguns segundos)
3. Atualiza o código com `git reset --hard` para a versão mais recente da branch
4. Roda os testes automatizados (`tests/run.php`). Se falharem, o código volta para a versão anterior e nada é aplicado ao banco. Essa versão não é tentada de novo; basta publicar uma correção.
5. Aplica migrations pendentes. Se falharem, o código volta para a versão anterior.
6. Sai do modo manutenção e reinicia o container da aplicação

Os deploys podem ser acompanhados em:

```bash
sudo -u financecontrol cat /var/log/financecontrol/deploy.log
```

## Migrations

O arquivo `banco.sql` é utilizado apenas na instalação inicial. Qualquer mudança de schema posterior — nova tabela, nova coluna, etc. — deve ser feita através de uma migration, e não editando o `banco.sql` diretamente.

**Como funciona**

- Cada mudança gera um novo arquivo em `migrations/`, por exemplo `migrations/0002_adiciona_campo_x.sql`.
- O script `run-migrations.sh` controla, em uma tabela `_migrations` no próprio banco, quais migrations já foram aplicadas, executando apenas as pendentes.
- O processo ocorre automaticamente a cada deploy via Auto-Deploy, sem apagar dados existentes.
- As execuções de `run-migrations.sh` (manuais ou automáticas) ficam registradas em `/var/log/financecontrol/database.log`.

Para aplicar manualmente, sem esperar o cron:

```bash
cd /opt/financecontrol/app && sudo -u financecontrol git pull
sudo -u financecontrol /opt/financecontrol/run-migrations.sh
```

## Backup e restauração

**Backup automático**

Todos os dias às 3h, e também antes de cada deploy que aplica migrations, o sistema gera um backup compactado do banco em:

```
/opt/financecontrol/backups/financecontrol_AAAA-MM-DD_HH-MM-SS.sql.gz
```

Backups com mais de 14 dias são apagados automaticamente, mas os 5 mais recentes são sempre mantidos. Um backup só é registrado como criado se o dump terminar por completo; se falhar, o erro vai para o log e nenhum backup antigo é apagado. Esses arquivos ficam fora da pasta `app/` e nunca são acessíveis pela web. Cada backup (manual ou automático) fica registrado em `/var/log/financecontrol/database.log`.

Para gerar um backup manualmente:

```bash
sudo -u financecontrol /opt/financecontrol/backup-db.sh
```

**Listar backups disponíveis**

```bash
sudo -u financecontrol /opt/financecontrol/restore-db.sh
```

Executar sem argumentos lista os arquivos disponíveis em `backups/`.

**Restaurar um backup**

```bash
sudo -u financecontrol /opt/financecontrol/restore-db.sh financecontrol_AAAA-MM-DD_HH-MM-SS.sql.gz
```

O script solicita confirmação (`SIM`) antes de continuar, já que a restauração sobrescreve o banco atual. Antes de restaurar, é gerado automaticamente um backup de segurança do estado atual. A restauração também é registrada em `database.log`.

> Atenção: restaurar um backup antigo não desfaz migrations aplicadas posteriormente. Caso o backup restaurado seja anterior a uma migration já aplicada, execute `run-migrations.sh` em seguida para atualizar o schema.

## Comandos úteis

```bash
# Ver status do serviço (recomendado)
sudo systemctl status financecontrol

# Ver status dos containers diretamente
sudo -u financecontrol bash -c "cd /opt/financecontrol && docker compose ps"

# Ver logs da aplicação
sudo -u financecontrol bash -c "cd /opt/financecontrol && docker compose logs -f app"

# Reiniciar apenas o container da aplicação
sudo -u financecontrol bash -c "cd /opt/financecontrol && docker compose restart app"
```

## Desinstalação

Para remover completamente o Finance Control do servidor — containers, volumes do banco, usuário de sistema, serviço `systemd` e `cron` — use o `uninstall.sh` incluído no repositório:

```bash
sudo /opt/financecontrol/uninstall.sh
```

O script pede confirmação (`SIM`) antes de prosseguir e, antes de apagar qualquer coisa, faz um backup final e preserva os backups, os logs e o `.env` em `~/financecontrol-uninstall-backup-AAAAMMDD_HHMMSS`, na home de quem executou o comando (mesmo usando `sudo`).

## Usuário de teste

Para criar um usuário de demonstração com transações, recorrências e modelos de exemplo:

```bash
sudo -u financecontrol docker exec finance-app php /var/www/html/tools/criar_usuario_teste.php
```

E-mail `teste@financecontrol.local`, senha `Teste@2026`. Rodar de novo recria o usuário do zero. Não use em produção com dados reais; passe outro e-mail e senha como argumentos se precisar.

## Segurança

- Use HTTPS. A aplicação marca o cookie de sessão como `Secure` quando a requisição chega por HTTPS (direto ou via `X-Forwarded-Proto`). A forma mais simples é instalar com `--local` e colocar o [Caddy](https://caddyserver.com) na frente:

  ```
  financas.seudominio.com.br {
      reverse_proxy 127.0.0.1:3847
  }
  ```

  Atrás de um proxy, o limite de tentativas de login por IP enxerga o IP do proxy. O limite por e-mail continua valendo.
- As senhas do banco ficam só em `/opt/financecontrol/.env` (permissão 600) e nunca aparecem na linha de comando dos scripts.
- Só a pasta `public/` é servida pela web. `config/`, `includes/`, `migrations/`, `production/`, `tests/`, `tools/` e `.git` ficam fora do alcance do navegador.
- Todas as ações que alteram dados exigem POST com token CSRF. O login bloqueia depois de 5 tentativas erradas por e-mail (ou 20 por IP) em 15 minutos.
- A aplicação roda sob um usuário de sistema dedicado (`financecontrol`), sem shell de login.
- Recuperação de senha por e-mail ainda não existe: exige um servidor SMTP. Enquanto isso, um administrador pode redefinir a senha pelo banco.

## Estrutura do projeto

```
Finance-Control/
├── config/               Configurações do sistema
├── includes/             Funções e autenticação
├── public/               Arquivos acessíveis via navegador (único DocumentRoot)
├── tests/                Testes automatizados (php tests/run.php)
├── tools/                Utilitários de linha de comando (usuário de teste)
├── migrations/           Mudanças de schema do banco, aplicadas incrementalmente
├── production/
│   ├── install.sh        Script de instalação (Ubuntu/Debian)
│   ├── uninstall.sh      Script de desinstalação completa
│   └── files/             Arquivos para instalação com Docker
│       ├── lib.sh                  Funções comuns dos scripts
│       ├── auto-deploy.sh          Atualização automática via git
│       ├── run-migrations.sh       Aplica migrations pendentes
│       ├── backup-db.sh            Gera backup do banco
│       ├── restore-db.sh           Restaura um backup
│       └── financecontrol.service  Unit file do systemd
└── .gitignore
```

Após a instalação, a aplicação roda inteiramente em `/opt/financecontrol`, sob o usuário de sistema `financecontrol`, gerenciada pelo serviço `financecontrol.service` do `systemd`.

---

Arthur Tavares — [GitHub](https://github.com/ArthurTavaresKss)
