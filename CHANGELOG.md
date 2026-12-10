# Changelog

## 2.0.0

Revisão completa de segurança, confiabilidade e interface.

### Segurança
- Exclusões e logout só por POST, e todo formulário exige token CSRF.
- Cookie de sessão `HttpOnly`, `SameSite=Lax` e `Secure` sob HTTPS; Content-Security-Policy sem scripts inline.
- Limite de tentativas de login (5 por e-mail, 20 por IP, em 15 minutos).
- Senha com no mínimo 8 caracteres; trocar a senha encerra as sessões nos outros dispositivos.
- A página 500 não mostra mais detalhes técnicos; os erros vão para o log.
- Docker serve só `public/`. As senhas ficam no `.env` (permissão 600), são geradas automaticamente se não forem informadas e não aparecem mais na linha de comando nem no terminal.
- Chart.js servido localmente, sem CDN. Fontes do sistema, sem Google Fonts.
- CSV exportado protegido contra injeção de fórmulas.

### Dados e operação
- `install.sh` não apaga mais o banco numa reinstalação: cria o schema só se o banco estiver vazio.
- `backup-db.sh` detecta dump com falha (`pipefail` + verificação do arquivo), nunca sobrescreve um backup e sempre mantém os 5 mais recentes.
- `restore-db.sh` confere a integridade do arquivo antes de restaurar.
- `auto-deploy.sh`: trava contra execuções simultâneas, modo manutenção durante a troca, testes automatizados antes das migrations e reversão automática em caso de falha.
- Excluir conta apaga os dados de verdade, como a tela promete (migration 0004 remove contas desativadas da versão antiga).
- Tabelas em `utf8mb4` e índices por usuário e data (migration 0002).
- `config/db.php` lê variáveis de ambiente; erros de banco não derrubam mais a página com tela branca.

### Correções
- Trocar só o e-mail no perfil funcionava como "usuário já existe".
- Excluir a conta com a senha errada mostrava "Erro no servidor".
- Exportar modelos dava 404 e a importação de modelos rejeitava todo arquivo válido.
- Sessão expirada em subpastas levava a um 404.
- Categorias com `&`, `<` ou aspas eram gravadas já escapadas.
- Categorias criadas em recorrências ou modelos não apareciam nas listas.
- Apagar o campo "itens por página" derrubava a listagem.
- O servidor aceitava tipo arbitrário, valor negativo, categoria vazia e dia de recorrência vazio.
- Importação CSV: "1250.50" virava 125050; arquivos do Excel (Windows-1252) eram rejeitados; os erros agora indicam a linha e o motivo.
- `%` e `_` na busca funcionavam como curinga.
- Páginas de edição sem tratamento para registro inexistente; títulos trocados em "Editar modelo" e "Importar modelos".

### Interface
- Barra de abas no celular, modo escuro automático, foco visível, contraste AA e alvos de toque de 44 px.
- Avisos discretos no lugar de alertas para cada sucesso; exclusão com "Desfazer" por 2 minutos.
- Criar e editar usam o mesmo formulário, com controle segmentado Entrada/Saída e valores no formato brasileiro.
- Filtros com rótulos fora da tabela; listas viram cartões no celular; estados vazios com a próxima ação.
- Painel reorganizado: saldo em destaque, comparação honesta com o mês anterior, categorias com barras e porcentagens, gráficos com tabela de valores acessível.

### Testes
- `tests/run.php`: 62 testes de validação, formatação e leitura de CSV, rodados também a cada deploy.
- `tools/criar_usuario_teste.php`: cria um usuário de demonstração com dados de exemplo.
