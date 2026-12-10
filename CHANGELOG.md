# Changelog

## 2.0.0

Revisão abrangente de segurança, validação de dados, confiabilidade operacional e interface.

### Segurança e autenticação

- Todas as operações que alteram dados utilizam POST e token CSRF; logout e exclusões não são executados por links GET.
- Sessões com `session.use_strict_mode`, cookies `HttpOnly` e `SameSite=Lax`, e atributo `Secure` sob HTTPS.
- Identificador de sessão regenerado no login.
- Sessões encerradas após uma hora de inatividade, exclusão da conta ou alteração da senha em outro dispositivo.
- Limitação de login: até 5 tentativas por e-mail e 20 por IP em uma janela de 15 minutos.
- Senhas armazenadas com `password_hash()` e verificadas com `password_verify()`; requisito de 8 a 72 caracteres.
- Cabeçalhos de segurança HTTP, incluindo CSP sem scripts inline, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` e política de referenciador.
- Erros técnicos são registrados no log; a resposta HTTP 500 apresenta mensagem genérica.
- Docker configura o Apache para servir somente `public/`; credenciais são mantidas fora do diretório da aplicação em `/opt/financecontrol/.env`, com permissão `600`.
- Chart.js e demais recursos do frontend são servidos localmente; não há Google Fonts ou CDN obrigatório.
- Exportações CSV protegem campos que poderiam ser interpretados como fórmulas por aplicativos de planilha.

### Validação, dados e consistência

- Regras de validação centralizadas em `includes/validation.php`, compartilhadas pelos formulários e pela importação CSV.
- Valores monetários aceitam formatos brasileiros e internacionais previstos pelo parser; valores zero, negativos, fora do formato ou acima do limite são rejeitados.
- Validação de tipo, descrição, categoria, data, mês, usuário, e-mail e senha.
- Dia de cobrança de recorrência limitado ao intervalo de 1 a 28.
- Consultas de dados financeiros filtram pelo usuário autenticado e usam prepared statements.
- Listagens usam contagem e paginação, em vez de carregar todos os registros sem limite.
- Caracteres `%`, `_` e `\` da busca textual são tratados como caracteres literais.
- Categorias com caracteres como `&`, `<` e aspas são armazenadas sem escape HTML duplicado; o escape ocorre na saída.
- Importação CSV aceita UTF-8 e Windows-1252, reconhece `;` ou `,`, limita arquivos a 2 MB/5.000 linhas e valida tudo antes de inserir em uma transação.
- Erros de importação identificam a linha e o motivo.
- Exclusão de conta passou a ser definitiva; a migration `0004_REMOVE_CONTAS_DESATIVADAS.sql` remove contas antigas inativas e seus dados relacionados por cascata.
- Tabelas convertidas para `utf8mb4` e índices adicionados para consultas por usuário/data.

### Interface

- Navegação superior no desktop e barra de abas no celular.
- Tema claro/escuro automático conforme a preferência do sistema.
- Tipografia do sistema, foco visível, link para pular ao conteúdo e alvos de toque de 44 px.
- Ajustes de contraste e respeito à preferência de movimento reduzido.
- Mensagens de sucesso/erro discretas em vez de alertas intrusivos.
- Exclusões de transações, recorrências e modelos com opção de desfazer por 2 minutos.
- Formulários de criação e edição compartilhados, controle Entrada/Saída e valores no formato brasileiro.
- Filtros com rótulos, listagens adaptadas a telas pequenas e estados vazios com próxima ação.
- Painel com saldo, comparação com o mês anterior, agrupamentos por categoria, maiores lançamentos e histórico anual.
- Gráficos acompanhados por informações de valores para facilitar a consulta.

### Infraestrutura e operação

- Container da aplicação baseado em PHP 8.3 + Apache; banco MariaDB 11.4.
- `DocumentRoot` do Apache apontado para `public/`; diretórios internos ficam fora da área pública.
- Instalador cria usuário de sistema `financecontrol`, diretório `/opt/financecontrol`, `.env`, permissões, tarefas cron e serviço systemd.
- Senhas do banco podem ser geradas automaticamente e armazenadas em `.env`; numa reinstalação, credenciais existentes são preservadas.
- Schema inicial criado apenas quando o banco ainda não possui a tabela `usuarios`; reinstalação não deve remover o volume do banco.
- Migrations rastreadas pela tabela `_migrations` e aplicadas apenas quando pendentes.
- Backup comprimido validado antes de ser aceito; retenção de 14 dias com preservação mínima dos cinco mais recentes.
- Restauração valida o arquivo, exige confirmação e cria backup do estado atual antes de importar.
- Auto-Deploy com trava contra concorrência, backup prévio, modo manutenção, testes antes das migrations e reversão do código em caso de falha.
- Serviço `financecontrol.service` gerencia os containers e inicia junto com o sistema.

### Testes e utilitários

- `tests/run.php` reúne testes automatizados para validação, formatação, cálculos, escape HTML e leitura CSV.
- A suíte é executada pelo Auto-Deploy antes das migrations.
- `tools/criar_usuario_teste.php` cria uma conta de demonstração com transações, recorrências e modelos. O utilitário é exclusivo de CLI e recria a conta correspondente ao e-mail informado.

---

## Observações operacionais da versão

- O instalador `production/install.sh` foi desenvolvido para sistemas baseados em Ubuntu/Debian com `apt`; não é um instalador para distribuições RHEL/Fedora.
- O instalador padrão publica a porta `3847` em `0.0.0.0`. Para proxy reverso, use `--local` e configure HTTPS.
- O limite de tentativas por IP usa `REMOTE_ADDR`; atrás de proxy reverso, esse endereço pode ser compartilhado entre usuários.
- A reversão automática do Auto-Deploy restaura o código, mas não garante rollback de comandos SQL parcialmente executados. Consulte os logs e o backup prévio em falhas de migration.
- Recuperação de senha por e-mail não está implementada nesta versão.
