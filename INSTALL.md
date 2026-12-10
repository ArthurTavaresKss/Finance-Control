<p align="center">
  <img src="https://raw.githubusercontent.com/ArthurTavaresKss/Finance-Control/main/public/assets/img/logo.png" alt="Finance Control" width="160">
</p>
<p align="center">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue.svg" alt="License: MIT"></a>
</p>

<h1 align="center">Finance Control — Instalação e Implantação</h1>

<p align="center"><a href="README.md">Voltar ao README</a> · <a href="ABOUT.md">Documentação técnica</a></p>

---

## Índice

- [Requisitos](#requisitos)
- [Instalação local com XAMPP](#1-instalação-local-com-xampp)
- [Implantação com Docker](#2-implantação-com-docker)
- [Arquivos e diretórios da instalação](#arquivos-e-diretórios-da-instalação)
- [Gerenciamento do serviço](#gerenciamento-do-serviço)
- [Auto-Deploy](#auto-deploy)
- [Migrations](#migrations)
- [Backup e restauração](#backup-e-restauração)
- [Usuário de demonstração](#usuário-de-demonstração)
- [HTTPS e segurança operacional](#https-e-segurança-operacional)
- [Diagnóstico](#diagnóstico)
- [Desinstalação](#desinstalação)

## Requisitos

### XAMPP — desenvolvimento local

- XAMPP com Apache, PHP 8.0 ou superior e MySQL/MariaDB;
- extensões PHP `pdo_mysql` e `mbstring`;
- Apache com `mod_rewrite` habilitado e permissão para ler `.htaccess` (`AllowOverride`);
- navegador moderno.

### Docker — servidor Linux

- Ubuntu Server 22.04/24.04 ou distribuição baseada em Debian/Ubuntu com `apt`;
- Git instalado para clonar o repositório;
- `sudo` e permissão para instalar pacotes e criar usuários/serviços;
- OpenSSL (`openssl`) disponível para gerar senhas;
- acesso à internet durante a instalação para instalar dependências, clonar o repositório e baixar imagens.

O instalador verifica/instala Docker e Docker Compose v2 usando pacotes `apt`. Ele não é um instalador para RHEL, CentOS, Fedora, Rocky Linux ou AlmaLinux.

Na implantação desta versão, a imagem da aplicação parte de `php:8.3-apache` e o banco usa `mariadb:11.4`.

---

## 1. Instalação local com XAMPP

Esta opção é voltada a desenvolvimento e testes locais, não substitui a implantação Docker recomendada para um servidor público.

### 1.1 Clonar o repositório

No terminal:

```bash
git clone https://github.com/ArthurTavaresKss/Finance-Control.git C:/xampp/htdocs/Finance-Control
```

Ajuste o caminho caso o XAMPP esteja instalado em outro diretório.

### 1.2 Configurar o Apache

No painel do XAMPP, abra a configuração do Apache e edite `httpd.conf`.

Aponte o `DocumentRoot` para a **raiz do projeto**, e não diretamente para `public/`:

```apache
DocumentRoot "C:/xampp/htdocs/Finance-Control"

<Directory "C:/xampp/htdocs/Finance-Control">
    AllowOverride All
    Require all granted
</Directory>
```

Confirme que o módulo `rewrite_module` está habilitado. O `.htaccess` da raiz encaminha as requisições para `public/`; o `.htaccess` de `public/` resolve as URLs limpas, como `/login` e `/transacoes`.

Reinicie o Apache após alterar a configuração.

### 1.3 Criar o banco

1. Inicie Apache e MySQL pelo painel do XAMPP.
2. Abra o phpMyAdmin em `http://localhost/phpmyadmin`.
3. Use a opção **Importar** e selecione `production/files/banco.sql`.

O arquivo `banco.sql` cria o banco `financecontrol` e as tabelas principais já no formato desta versão, incluindo `usuarios`, `transacoes`, `transacoes_recorrentes`, `predefinicoes` e `tentativas_login`.

**Instalação nova:** não é necessário importar novamente as migrations depois do `banco.sql`; o schema inicial já contém essas estruturas.

**Banco antigo já existente:** faça backup antes de atualizar. Aplique somente as migrations ainda pendentes, na ordem numérica em `migrations/`, uma única vez. No XAMPP, essa aplicação manual não é controlada automaticamente pela tabela `_migrations` do script Docker; mantenha um registro das migrations aplicadas. Atenção especial à `0004_REMOVE_CONTAS_DESATIVADAS.sql`, que apaga definitivamente usuários com `ativo = 0` e seus dados relacionados.

### 1.4 Conexão com o banco

`config/db.php` lê estas variáveis de ambiente:

| Variável | Padrão local |
|---|---|
| `DB_HOST` | `localhost` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `financecontrol` |
| `DB_USER` | `root` |
| `DB_PASSWORD` | vazio |

Esses valores correspondem à configuração comum do XAMPP. Se seu MySQL/MariaDB usa outro usuário, senha ou porta, configure as variáveis no ambiente do Apache/PHP. Não coloque credenciais reais diretamente no código versionado.

### 1.5 Acessar e testar

Abra:

```text
http://localhost/
```

A raiz redireciona para `/login` quando ainda não há sessão autenticada.

Execute a suíte de testes a partir da raiz do repositório:

```bash
php tests/run.php
```

---

## 2. Implantação com Docker

O instalador configura a aplicação em `/opt/financecontrol`, cria um usuário de sistema dedicado, instala/verifica Docker e Compose, prepara o banco, instala tarefas cron e registra um serviço `systemd`.

### 2.1 Clonar o repositório

O instalador precisa ser executado a partir de um clone Git, pois identifica a URL remota e a branch atual desse clone.

```bash
git clone https://github.com/ArthurTavaresKss/Finance-Control.git /tmp/finance-install
cd /tmp/finance-install/production
```

Se você quiser instalar outra branch, faça checkout dela no clone antes de executar o instalador. A branch atual será usada para a primeira instalação e configurada no Auto-Deploy.

### 2.2 Executar o instalador

Instalação padrão:

```bash
chmod +x install.sh
./install.sh
```

A porta padrão é `3847`, com publicação em todas as interfaces de rede (`0.0.0.0`). Para escolher outra porta:

```bash
./install.sh -pt 3847
```

Para publicar somente em `127.0.0.1`, normalmente atrás de um proxy HTTPS:

```bash
./install.sh --local -pt 3847
```

O script utiliza `sudo` internamente; execute-o com uma conta que tenha permissão de `sudo`.

### 2.3 Parâmetros disponíveis

| Parâmetro | Efeito |
|---|---|
| `-pt`, `--port` | Define a porta publicada no host. Padrão: `3847`. |
| `--local` | Faz o Docker publicar a porta somente em `127.0.0.1`. |
| `-rp`, `--root-password` | Fornece a senha do usuário `root` do MariaDB. |
| `-p`, `--password` | Fornece a senha do usuário `financeAdmin` do MariaDB. |

**Recomendação para senhas:** não passe `-rp` nem `-p` na linha de comando em um ambiente real. Argumentos informados dessa forma podem ficar no histórico do shell e visíveis temporariamente na lista de processos. Sem esses parâmetros, o instalador gera senhas fortes e as grava em `/opt/financecontrol/.env`.

As senhas fornecidas manualmente precisam ter pelo menos 12 caracteres e não podem conter aspas simples, barra invertida ou quebra de linha.

Em uma reinstalação com `.env` já existente, as senhas existentes são mantidas. Nesse caso, `-rp` e `-p` são ignorados; o instalador atualiza a porta e o endereço de bind.

### 2.4 Etapas realizadas pelo instalador

O `production/install.sh` executa onze etapas:

1. cria o usuário de sistema `financecontrol`, com shell `/usr/sbin/nologin` e diretório `/opt/financecontrol`;
2. verifica/instala Git, Docker e Docker Compose v2, e adiciona o usuário ao grupo `docker`;
3. identifica o repositório remoto e a branch do clone, clona o código em `/opt/financecontrol/app`;
4. copia Dockerfile, Compose, schema, scripts operacionais e unit file para `/opt/financecontrol`;
5. cria ou atualiza `/opt/financecontrol/.env`;
6. ajusta proprietário e permissões, cria a pasta de backups e os logs;
7. configura Auto-Deploy a cada 5 minutos e backup diário às 03:00 no cron de `financecontrol`;
8. sobe os containers para preparar a aplicação e o banco;
9. aguarda o MariaDB, cria o schema inicial apenas se a tabela `usuarios` ainda não existir e executa migrations pendentes;
10. derruba os containers temporários;
11. instala e habilita `financecontrol.service` no systemd.

O banco utiliza um volume Docker nomeado (`db_data`). Em uma reinstalação normal, o instalador não executa `down -v`: se encontra um banco existente, preserva os dados e tenta gerar um backup antes de aplicar migrations.

### 2.5 Acessar a aplicação

Com a configuração padrão:

```text
http://IP_DO_SERVIDOR:3847
```

Use a porta que foi escolhida em `-pt`, caso diferente.

O instalador **não configura regras de firewall do host ou do provedor**. Se a aplicação estiver publicada em `0.0.0.0`, libere a porta TCP escolhida no firewall aplicável. Para um ambiente exposto à internet, prefira `--local` com um proxy reverso HTTPS.

Depois de validar a instalação, remova o clone temporário:

```bash
rm -rf /tmp/finance-install
```

---

## Arquivos e diretórios da instalação

| Item | Caminho |
|---|---|
| Diretório de instalação | `/opt/financecontrol` |
| Código Git da aplicação | `/opt/financecontrol/app` |
| `.env` com segredos e configuração da porta | `/opt/financecontrol/.env` |
| Dockerfile e Compose | `/opt/financecontrol/Dockerfile` e `/opt/financecontrol/docker-compose.yml` |
| Scripts operacionais | `/opt/financecontrol/*.sh` |
| Backups do banco | `/opt/financecontrol/backups` |
| Log do Auto-Deploy | `/var/log/financecontrol/deploy.log` |
| Log de banco, migrations e restauração | `/var/log/financecontrol/database.log` |
| Unit file instalado | `/etc/systemd/system/financecontrol.service` |
| Usuário de serviço | `financecontrol` |

O usuário `financecontrol` é dono do diretório de instalação e dos logs. O `.env` recebe permissão `600`; a pasta `backups/`, `700`. O serviço utiliza esse usuário para executar o Docker Compose.

O Compose define dois serviços:
- `app`: Apache/PHP 8.3, com o `DocumentRoot` em `/var/www/html/public`;
- `db`: MariaDB 11.4, com dados persistidos em `db_data`.

O código é montado em `/var/www/html`, mas apenas `public/` é publicado pelo Apache.

---

## Gerenciamento do serviço

O systemd gerencia a subida e a parada dos containers e inicia o serviço durante a inicialização do servidor.

```bash
# Estado do serviço
sudo systemctl status financecontrol

# Reiniciar os containers via ExecReload do unit file
sudo systemctl reload financecontrol

# Parar e iniciar novamente
sudo systemctl restart financecontrol

# Parar
sudo systemctl stop financecontrol

# Iniciar
sudo systemctl start financecontrol
```

Para inspecionar os containers:

```bash
sudo -u financecontrol bash -c "cd /opt/financecontrol && docker compose ps"
```

Para acompanhar os logs dos containers:

```bash
sudo -u financecontrol bash -c "cd /opt/financecontrol && docker compose logs -f app"
sudo -u financecontrol bash -c "cd /opt/financecontrol && docker compose logs -f db"
```

---

## Auto-Deploy

O instalador cria uma tarefa cron no usuário `financecontrol`:

```cron
*/5 * * * * /opt/financecontrol/auto-deploy.sh
```

A cada cinco minutos, o script consulta a branch configurada no momento da instalação. Se não houver commit novo, encerra sem alterar o ambiente.

Quando encontra uma versão nova, o fluxo é:

1. gera um backup do banco; se falhar, interrompe o deploy;
2. ativa o arquivo `.maintenance`, fazendo a aplicação responder HTTP 503 durante a atualização;
3. atualiza o checkout para o commit remoto da branch configurada;
4. executa `tests/run.php` dentro do container da aplicação;
5. executa as migrations pendentes;
6. remove o modo de manutenção e reinicia o container `app`.

Uma trava com `flock` impede deploys simultâneos. Se uma versão falhar, o commit é registrado em `.deploy-falhou` para não ser tentado repetidamente a cada cinco minutos; publique uma correção em um novo commit para iniciar uma nova tentativa.

**Como acompanhar:**

```bash
sudo -u financecontrol cat /var/log/financecontrol/deploy.log
sudo -u financecontrol tail -f /var/log/financecontrol/database.log
```

**Como solicitar uma verificação imediata:**

```bash
sudo -u financecontrol /opt/financecontrol/auto-deploy.sh
```

Não use `git pull` manual como procedimento normal de atualização. O Auto-Deploy faz o fetch/reset, backup, modo de manutenção, testes e migrations no fluxo previsto. Além disso, o `git reset --hard` pode descartar alterações locais feitas diretamente em `/opt/financecontrol/app`; faça mudanças no repositório e publique commits.

**Limite da reversão automática:** quando os testes falham, nenhuma migration é iniciada e o código é revertido. Quando uma migration falha, o script também reverte o código, mas isso não garante que alterações SQL parciais tenham sido desfeitas. Migrations DDL podem não ser transacionais. Consulte os logs e avalie a restauração do backup anterior antes de tentar novamente.

---

## Migrations

`production/files/banco.sql` é o schema base para a instalação inicial. Não use esse arquivo como mecanismo de atualização de um banco em produção.

Para qualquer alteração posterior de schema:

1. crie um novo arquivo em `migrations/`, com nome no padrão `NNNN_DESCRICAO.sql` (quatro dígitos, sublinhado e caracteres alfanuméricos);
2. não edite migrations já aplicadas;
3. teste a migration em um banco de desenvolvimento;
4. publique o commit. No Docker, o Auto-Deploy executa as migrations pendentes depois do backup e dos testes.

O script `run-migrations.sh` cria a tabela `_migrations` e registra o nome de cada arquivo executado. Ele aplica os arquivos em ordem de nome e ignora os que já estão registrados.

Para executar manualmente, faça backup primeiro:

```bash
sudo -u financecontrol /opt/financecontrol/backup-db.sh
sudo -u financecontrol /opt/financecontrol/run-migrations.sh
```

A migration `0004_REMOVE_CONTAS_DESATIVADAS.sql` remove definitivamente registros de usuários com `ativo = 0` e os respectivos dados relacionados. Revise o conteúdo de qualquer migration antes de aplicá-la em dados reais.

---

## Backup e restauração

### Backup automático

O cron executa um backup diário às **03:00**. O Auto-Deploy também solicita um backup antes de cada atualização.

Os arquivos ficam em:

```text
/opt/financecontrol/backups/financecontrol_AAAA-MM-DD_HH-MM-SS.sql.gz
```

O script:
- gera um dump compactado do banco;
- verifica a integridade gzip e o marcador de conclusão do dump antes de registrar o arquivo;
- não sobrescreve um backup já existente;
- remove backups com mais de 14 dias, preservando sempre os cinco mais recentes;
- mantém os backups fora de `app/`, portanto fora do diretório servido pelo Apache.

Os resultados são registrados em `/var/log/financecontrol/database.log`.

### Gerar backup manual

```bash
sudo -u financecontrol /opt/financecontrol/backup-db.sh
```

### Listar backups

```bash
sudo -u financecontrol /opt/financecontrol/restore-db.sh
```

Sem o nome de um arquivo, o script lista os backups disponíveis e mostra a sintaxe de restauração.

### Restaurar

```bash
sudo -u financecontrol /opt/financecontrol/restore-db.sh financecontrol_AAAA-MM-DD_HH-MM-SS.sql.gz
```

O script valida a integridade do arquivo, solicita que o operador digite `SIM` e gera um backup do estado atual antes de importar o backup escolhido. A restauração substitui os dados atuais.

Um backup anterior a uma migration pode restaurar também um schema anterior. Nesse caso, após a restauração, revise o histórico de migrations e execute as pendentes com cuidado.

---

## Usuário de demonstração

O utilitário `tools/criar_usuario_teste.php` cria uma conta com transações, recorrências e modelos de exemplo. Ele só funciona pela linha de comando.

**XAMPP/local:**

```bash
php tools/criar_usuario_teste.php
```

**Docker:**

```bash
sudo -u financecontrol docker exec finance-app php /var/www/html/tools/criar_usuario_teste.php
```

Por padrão, o script usa `teste@financecontrol.local` e `Teste@2026`. É possível passar outro e-mail e senha:

```bash
php tools/criar_usuario_teste.php outro-email@exemplo.com "UmaSenhaDeTeste"
```

**Atenção:** se já existir um usuário com o e-mail informado, o utilitário exclui essa conta e cria outra do zero. Pela relação de chaves estrangeiras, os dados associados à conta anterior também são apagados. Use apenas em desenvolvimento/demonstração; nunca execute com o e-mail de uma conta real.

---

## HTTPS e segurança operacional

### Proxy reverso

Para um servidor acessível pela internet, prefira executar o instalador com `--local` e publicar a aplicação por meio de um proxy reverso com HTTPS. Exemplo mínimo de Caddy:

```caddyfile
financas.seudominio.com.br {
    reverse_proxy 127.0.0.1:3847
}
```

O domínio precisa apontar para o servidor e o proxy deve conseguir atender nas portas HTTP/HTTPS exigidas pela configuração TLS.

O PHP reconhece HTTPS diretamente ou por `X-Forwarded-Proto: https` para marcar o cookie de sessão como `Secure`.

### Limitação do limite por IP atrás de proxy

A função de IP utiliza `REMOTE_ADDR`; ela não interpreta `X-Forwarded-For`. Atrás de um proxy reverso, o limite de tentativas por IP pode enxergar o endereço do proxy para várias pessoas. O limite por e-mail permanece funcionando.

### Cuidados com segredos e rede

- Não publique, envie ou versione `/opt/financecontrol/.env`; ele contém as credenciais do MariaDB.
- A permissão padrão do `.env` é `600` e a pasta de backups é `700`.
- A porta publicada é `0.0.0.0:3847` por padrão; use `--local` quando houver proxy reverso e controle as regras do firewall.
- O instalador adiciona `financecontrol` ao grupo `docker` para que o serviço opere os containers. Restrinja o acesso administrativo ao host e à conta/diretório do serviço.
- O projeto não possui recuperação de senha por e-mail. Esse fluxo exige infraestrutura SMTP que não faz parte desta versão.

---

## Diagnóstico

```bash
# Estado do serviço
sudo systemctl status financecontrol

# Containers
sudo -u financecontrol bash -c "cd /opt/financecontrol && docker compose ps"

# Logs da aplicação
sudo -u financecontrol bash -c "cd /opt/financecontrol && docker compose logs --tail=100 app"

# Logs do MariaDB
sudo -u financecontrol bash -c "cd /opt/financecontrol && docker compose logs --tail=100 db"

# Logs do deploy e do banco
sudo -u financecontrol tail -n 100 /var/log/financecontrol/deploy.log
sudo -u financecontrol tail -n 100 /var/log/financecontrol/database.log
```

- **HTTP 503:** pode indicar que o Auto-Deploy está no modo de manutenção. Confira `deploy.log` e `database.log`.
- **HTTP 500:** a página não expõe detalhes técnicos. Consulte os logs do container `app`.
- **Banco indisponível:** confira o estado do container `db` e os logs do MariaDB; a aplicação depende dele.
- **Não acessível externamente:** confira o valor de `APP_BIND`, a porta `APP_PORT`, o firewall do host e as regras do provedor.

---

## Desinstalação

O instalador copia o script para:

```text
/opt/financecontrol/uninstall.sh
```

Para remover a instalação:

```bash
sudo /opt/financecontrol/uninstall.sh
```

O script pede confirmação digitando `SIM`. Ele tenta fazer um backup final do banco e copia os backups existentes, logs e `.env` para um diretório na home de quem executou o comando:

```text
~/financecontrol-uninstall-backup-AAAAMMDD_HHMMSS
```

Em seguida remove containers, volume Docker do banco, imagem local, serviço systemd, cron, usuário `financecontrol`, diretório `/opt/financecontrol` e logs.

**Desinstalação é destrutiva:** o volume do banco é removido. O script avisa se o backup final falhar, mas ainda assim continua com a remoção após a confirmação inicial. Antes de desinstalar, confira se há um backup válido e se a cópia de preservação foi criada corretamente.

---

Arthur Tavares — [GitHub](https://github.com/ArthurTavaresKss)
