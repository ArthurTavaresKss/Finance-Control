<?php
/**
 * Acesso a dados. Toda consulta de lançamentos é filtrada por id_usuario.
 */

/* ============================================================ Usuários */

function getUserByEmail(PDO $pdo, string $email)
{
    $st = $pdo->prepare('SELECT * FROM usuarios WHERE email = ? AND ativo = 1');
    $st->execute([$email]);
    return $st->fetch();
}

function getUserByUsername(PDO $pdo, string $username)
{
    $st = $pdo->prepare('SELECT * FROM usuarios WHERE username = ? AND ativo = 1');
    $st->execute([$username]);
    return $st->fetch();
}

function getUserById(PDO $pdo, int $id)
{
    $st = $pdo->prepare('SELECT * FROM usuarios WHERE id = ? AND ativo = 1');
    $st->execute([$id]);
    return $st->fetch();
}

function insertUser(PDO $pdo, string $username, string $email, string $hash): int
{
    $st = $pdo->prepare('INSERT INTO usuarios (username, email, senha) VALUES (?, ?, ?)');
    $st->execute([$username, $email, $hash]);
    return (int)$pdo->lastInsertId();
}

function updateUserProfile(PDO $pdo, int $id, string $username, string $email): void
{
    $st = $pdo->prepare('UPDATE usuarios SET username = ?, email = ? WHERE id = ?');
    $st->execute([$username, $email, $id]);
}

function updateUserPassword(PDO $pdo, int $id, string $hash): void
{
    $st = $pdo->prepare('UPDATE usuarios SET senha = ? WHERE id = ?');
    $st->execute([$hash, $id]);
}

/** Exclusão definitiva: as chaves estrangeiras apagam os lançamentos em cascata. */
function deleteUser(PDO $pdo, int $id): void
{
    $st = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
    $st->execute([$id]);
}

/** True se a exceção for violação de chave única (e-mail ou username repetido). */
function is_duplicate_key(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? null) === 1062;
}

/* ====================================================== Limite de login */

const LOGIN_JANELA_MIN = 15;
const LOGIN_MAX_POR_EMAIL = 5;
const LOGIN_MAX_POR_IP = 20;

function loginBloqueado(PDO $pdo, string $email, string $ip): bool
{
    $st = $pdo->prepare(
        'SELECT
            SUM(email = ?) AS por_email,
            SUM(ip = ?)    AS por_ip
         FROM tentativas_login
         WHERE criado_em > (NOW() - INTERVAL ' . LOGIN_JANELA_MIN . ' MINUTE)'
    );
    $st->execute([$email, $ip]);
    $r = $st->fetch();
    return (int)$r['por_email'] >= LOGIN_MAX_POR_EMAIL || (int)$r['por_ip'] >= LOGIN_MAX_POR_IP;
}

function registrarFalhaLogin(PDO $pdo, string $email, string $ip): void
{
    $pdo->prepare('INSERT INTO tentativas_login (email, ip) VALUES (?, ?)')->execute([$email, $ip]);
    // Limpeza oportunista de registros antigos
    $pdo->exec('DELETE FROM tentativas_login WHERE criado_em < (NOW() - INTERVAL 1 DAY)');
}

function limparFalhasLogin(PDO $pdo, string $email): void
{
    $pdo->prepare('DELETE FROM tentativas_login WHERE email = ?')->execute([$email]);
}

/* ============================================================== Filtros */

function like_escape(string $s): string
{
    return '%' . addcslashes($s, '%_\\') . '%';
}

/**
 * Lê os filtros comuns da query string, já validados.
 */
function filtros_da_query(): array
{
    $op = $_GET['operador_valor'] ?? '';
    return [
        'tipo'           => validar_tipo($_GET['tipo'] ?? '') ?? '',
        'descricao'      => get_str('descricao'),
        'categoria'      => get_str('categoria'),
        'operador_valor' => in_array($op, ['igual_a', 'maior_que', 'menor_que'], true) ? $op : '',
        'valor'          => parse_valor($_GET['valor'] ?? '') ?? '',
    ];
}

/** Acrescenta as condições de tipo, descrição, categoria e valor. */
function aplicar_filtros_comuns(array $f, array &$conds, array &$params): void
{
    if ($f['tipo'] !== '') {
        $conds[] = 'tipo = ?';
        $params[] = $f['tipo'];
    }
    if ($f['descricao'] !== '') {
        $conds[] = "descricao LIKE ? ESCAPE '\\\\'";
        $params[] = like_escape($f['descricao']);
    }
    if ($f['categoria'] !== '') {
        $conds[] = 'categoria = ?';
        $params[] = $f['categoria'];
    }
    if ($f['valor'] !== '' && $f['operador_valor'] !== '') {
        $ops = ['igual_a' => '=', 'maior_que' => '>', 'menor_que' => '<'];
        $conds[] = 'valor ' . $ops[$f['operador_valor']] . ' ?';
        $params[] = $f['valor'];
    }
}

/** Executa COUNT(*) e a página de resultados para uma tabela já filtrada. */
function paginar(PDO $pdo, string $tabela, array $conds, array $params, string $ordem, int $limite, int $offset): array
{
    $where = 'WHERE ' . implode(' AND ', $conds);

    $st = $pdo->prepare("SELECT COUNT(*) FROM {$tabela} {$where}");
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $st = $pdo->prepare("SELECT * FROM {$tabela} {$where} ORDER BY {$ordem} LIMIT ? OFFSET ?");
    $i = 1;
    foreach ($params as $p) {
        $st->bindValue($i++, $p);
    }
    $st->bindValue($i++, $limite, PDO::PARAM_INT);
    $st->bindValue($i, $offset, PDO::PARAM_INT);
    $st->execute();

    return [$total, $st->fetchAll()];
}

/* ============================================================ Categorias */

/** Todas as categorias já usadas pelo usuário, nas três tabelas. */
function getCategorias(PDO $pdo, int $idUsuario): array
{
    $st = $pdo->prepare(
        'SELECT categoria FROM transacoes WHERE id_usuario = ?
         UNION SELECT categoria FROM transacoes_recorrentes WHERE id_usuario = ?
         UNION SELECT categoria FROM predefinicoes WHERE id_usuario = ?
         ORDER BY categoria'
    );
    $st->execute([$idUsuario, $idUsuario, $idUsuario]);
    return array_values(array_filter($st->fetchAll(PDO::FETCH_COLUMN), fn($c) => $c !== ''));
}

/* =========================================================== Transações */

function listarTransacoes(PDO $pdo, int $idUsuario, array $f, int $limite, int $offset): array
{
    $conds = ['id_usuario = ?'];
    $params = [$idUsuario];
    if ($f['data_inicial'] !== '' && $f['data_final'] !== '') {
        $conds[] = 'data_transacao BETWEEN ? AND ?';
        array_push($params, $f['data_inicial'], $f['data_final']);
    }
    aplicar_filtros_comuns($f, $conds, $params);
    return paginar($pdo, 'transacoes', $conds, $params, 'data_transacao DESC, id DESC', $limite, $offset);
}

function getTransacoesParaExportar(PDO $pdo, int $idUsuario): array
{
    $st = $pdo->prepare('SELECT * FROM transacoes WHERE id_usuario = ? ORDER BY data_transacao DESC, id DESC');
    $st->execute([$idUsuario]);
    return $st->fetchAll();
}

function getTransacao(PDO $pdo, int $idUsuario, int $id)
{
    $st = $pdo->prepare('SELECT * FROM transacoes WHERE id_usuario = ? AND id = ?');
    $st->execute([$idUsuario, $id]);
    return $st->fetch();
}

function insertTransacao(PDO $pdo, int $idUsuario, array $d): int
{
    $st = $pdo->prepare('INSERT INTO transacoes (id_usuario, tipo, descricao, valor, categoria, data_transacao) VALUES (?, ?, ?, ?, ?, ?)');
    $st->execute([$idUsuario, $d['tipo'], $d['descricao'], $d['valor'], $d['categoria'], $d['data_transacao']]);
    return (int)$pdo->lastInsertId();
}

function updateTransacao(PDO $pdo, int $idUsuario, int $id, array $d): void
{
    $st = $pdo->prepare('UPDATE transacoes SET tipo = ?, descricao = ?, valor = ?, categoria = ?, data_transacao = ? WHERE id = ? AND id_usuario = ?');
    $st->execute([$d['tipo'], $d['descricao'], $d['valor'], $d['categoria'], $d['data_transacao'], $id, $idUsuario]);
}

function deleteTransacao(PDO $pdo, int $idUsuario, int $id): bool
{
    $st = $pdo->prepare('DELETE FROM transacoes WHERE id_usuario = ? AND id = ?');
    $st->execute([$idUsuario, $id]);
    return $st->rowCount() > 0;
}

/* ========================================================== Recorrentes */

function listarRecorrentes(PDO $pdo, int $idUsuario, array $f, int $limite, int $offset): array
{
    $conds = ['id_usuario = ?'];
    $params = [$idUsuario];
    if ($f['data_inicial'] !== '' && $f['data_final'] !== '') {
        $conds[] = 'data_transacao_inicio <= ? AND (data_transacao_termino IS NULL OR data_transacao_termino >= ?)';
        array_push($params, $f['data_final'], $f['data_inicial']);
    }
    aplicar_filtros_comuns($f, $conds, $params);
    if ($f['dia_transacao'] !== '') {
        $conds[] = 'dia_transacao = ?';
        $params[] = (int)$f['dia_transacao'];
    }
    return paginar($pdo, 'transacoes_recorrentes', $conds, $params, 'dia_transacao ASC, id DESC', $limite, $offset);
}

function getRecorrentesParaExportar(PDO $pdo, int $idUsuario): array
{
    $st = $pdo->prepare('SELECT * FROM transacoes_recorrentes WHERE id_usuario = ? ORDER BY dia_transacao, id');
    $st->execute([$idUsuario]);
    return $st->fetchAll();
}

function getRecorrente(PDO $pdo, int $idUsuario, int $id)
{
    $st = $pdo->prepare('SELECT * FROM transacoes_recorrentes WHERE id_usuario = ? AND id = ?');
    $st->execute([$idUsuario, $id]);
    return $st->fetch();
}

function insertRecorrente(PDO $pdo, int $idUsuario, array $d): int
{
    $st = $pdo->prepare(
        'INSERT INTO transacoes_recorrentes
            (id_usuario, tipo, descricao, valor, categoria, dia_transacao, data_transacao_inicio, data_transacao_termino)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $st->execute([$idUsuario, $d['tipo'], $d['descricao'], $d['valor'], $d['categoria'],
        $d['dia_transacao'], $d['data_inicio'], $d['data_termino']]);
    return (int)$pdo->lastInsertId();
}

function updateRecorrente(PDO $pdo, int $idUsuario, int $id, array $d): void
{
    $st = $pdo->prepare(
        'UPDATE transacoes_recorrentes
            SET tipo = ?, descricao = ?, valor = ?, categoria = ?, dia_transacao = ?,
                data_transacao_inicio = ?, data_transacao_termino = ?
          WHERE id = ? AND id_usuario = ?'
    );
    $st->execute([$d['tipo'], $d['descricao'], $d['valor'], $d['categoria'], $d['dia_transacao'],
        $d['data_inicio'], $d['data_termino'], $id, $idUsuario]);
}

function deleteRecorrente(PDO $pdo, int $idUsuario, int $id): bool
{
    $st = $pdo->prepare('DELETE FROM transacoes_recorrentes WHERE id_usuario = ? AND id = ?');
    $st->execute([$idUsuario, $id]);
    return $st->rowCount() > 0;
}

/* ======================================================== Predefinições */

function listarPredefinicoes(PDO $pdo, int $idUsuario, array $f, int $limite, int $offset): array
{
    $conds = ['id_usuario = ?'];
    $params = [$idUsuario];
    aplicar_filtros_comuns($f, $conds, $params);
    return paginar($pdo, 'predefinicoes', $conds, $params, 'descricao ASC, id DESC', $limite, $offset);
}

function getPredefinicoes(PDO $pdo, int $idUsuario): array
{
    $st = $pdo->prepare('SELECT id, tipo, descricao, valor, categoria FROM predefinicoes WHERE id_usuario = ? ORDER BY descricao');
    $st->execute([$idUsuario]);
    return $st->fetchAll();
}

function getPredefinicao(PDO $pdo, int $idUsuario, int $id)
{
    $st = $pdo->prepare('SELECT * FROM predefinicoes WHERE id_usuario = ? AND id = ?');
    $st->execute([$idUsuario, $id]);
    return $st->fetch();
}

function insertPredefinicao(PDO $pdo, int $idUsuario, array $d): int
{
    $st = $pdo->prepare('INSERT INTO predefinicoes (id_usuario, tipo, descricao, valor, categoria) VALUES (?, ?, ?, ?, ?)');
    $st->execute([$idUsuario, $d['tipo'], $d['descricao'], $d['valor'], $d['categoria']]);
    return (int)$pdo->lastInsertId();
}

function updatePredefinicao(PDO $pdo, int $idUsuario, int $id, array $d): void
{
    $st = $pdo->prepare('UPDATE predefinicoes SET tipo = ?, descricao = ?, valor = ?, categoria = ? WHERE id = ? AND id_usuario = ?');
    $st->execute([$d['tipo'], $d['descricao'], $d['valor'], $d['categoria'], $id, $idUsuario]);
}

function deletePredefinicao(PDO $pdo, int $idUsuario, int $id): bool
{
    $st = $pdo->prepare('DELETE FROM predefinicoes WHERE id_usuario = ? AND id = ?');
    $st->execute([$idUsuario, $id]);
    return $st->rowCount() > 0;
}

/* ============================================================ Dashboard */

function intervalo_mes(int $ano, int $mes): array
{
    $ini = sprintf('%04d-%02d-01', $ano, $mes);
    return [$ini, date('Y-m-t', strtotime($ini))];
}

/** Recorrências ativas no mês: começam até o último dia e não terminaram antes do primeiro. */
const SQL_RECORRENTE_ATIVA = 'data_transacao_inicio <= ? AND (data_transacao_termino IS NULL OR data_transacao_termino >= ?)';

function getIndicadoresMensais(PDO $pdo, int $idUsuario, int $ano, int $mes): array
{
    [$ini, $fim] = intervalo_mes($ano, $mes);
    $sql = "SELECT
                COALESCE(SUM(qtd_e), 0) AS qtd_entradas,
                COALESCE(SUM(qtd_s), 0) AS qtd_saidas,
                COALESCE(SUM(val_e), 0) AS valor_entradas,
                COALESCE(SUM(val_s), 0) AS valor_saidas
            FROM (
                SELECT SUM(tipo = 'Entrada') AS qtd_e, SUM(tipo = 'Saída') AS qtd_s,
                       SUM(CASE WHEN tipo = 'Entrada' THEN valor ELSE 0 END) AS val_e,
                       SUM(CASE WHEN tipo = 'Saída' THEN valor ELSE 0 END) AS val_s
                  FROM transacoes
                 WHERE id_usuario = ? AND data_transacao BETWEEN ? AND ?
                UNION ALL
                SELECT SUM(tipo = 'Entrada'), SUM(tipo = 'Saída'),
                       SUM(CASE WHEN tipo = 'Entrada' THEN valor ELSE 0 END),
                       SUM(CASE WHEN tipo = 'Saída' THEN valor ELSE 0 END)
                  FROM transacoes_recorrentes
                 WHERE id_usuario = ? AND " . SQL_RECORRENTE_ATIVA . "
            ) AS combinado";
    $st = $pdo->prepare($sql);
    $st->execute([$idUsuario, $ini, $fim, $idUsuario, $fim, $ini]);
    $r = $st->fetch();
    return [
        'qtd_entradas'   => (int)$r['qtd_entradas'],
        'qtd_saidas'     => (int)$r['qtd_saidas'],
        'qtd_totais'     => (int)$r['qtd_entradas'] + (int)$r['qtd_saidas'],
        'valor_entradas' => (float)$r['valor_entradas'],
        'valor_saidas'   => (float)$r['valor_saidas'],
    ];
}

function getMovimentoPorCategoria(PDO $pdo, int $idUsuario, int $ano, int $mes, string $tipo): array
{
    [$ini, $fim] = intervalo_mes($ano, $mes);
    $sql = 'SELECT categoria, SUM(total) AS total FROM (
                SELECT categoria, SUM(valor) AS total FROM transacoes
                 WHERE id_usuario = ? AND tipo = ? AND data_transacao BETWEEN ? AND ?
                 GROUP BY categoria
                UNION ALL
                SELECT categoria, SUM(valor) FROM transacoes_recorrentes
                 WHERE id_usuario = ? AND tipo = ? AND ' . SQL_RECORRENTE_ATIVA . '
                 GROUP BY categoria
            ) AS c GROUP BY categoria ORDER BY total DESC';
    $st = $pdo->prepare($sql);
    $st->execute([$idUsuario, $tipo, $ini, $fim, $idUsuario, $tipo, $fim, $ini]);
    return array_map(fn($r) => ['categoria' => $r['categoria'], 'total' => (float)$r['total']], $st->fetchAll());
}

/** Entradas e saídas de cada mês do ano, em duas consultas. */
function getHistoricoAnual(PDO $pdo, int $idUsuario, int $ano): array
{
    $meses = [];
    for ($m = 1; $m <= 12; $m++) {
        $meses[$m] = ['mes' => $m, 'entradas' => 0.0, 'saidas' => 0.0];
    }

    $st = $pdo->prepare(
        "SELECT MONTH(data_transacao) AS mes,
                SUM(CASE WHEN tipo = 'Entrada' THEN valor ELSE 0 END) AS e,
                SUM(CASE WHEN tipo = 'Saída' THEN valor ELSE 0 END) AS s
           FROM transacoes
          WHERE id_usuario = ? AND data_transacao BETWEEN ? AND ?
          GROUP BY MONTH(data_transacao)"
    );
    $st->execute([$idUsuario, "$ano-01-01", "$ano-12-31"]);
    foreach ($st->fetchAll() as $r) {
        $meses[(int)$r['mes']]['entradas'] += (float)$r['e'];
        $meses[(int)$r['mes']]['saidas'] += (float)$r['s'];
    }

    $st = $pdo->prepare(
        'SELECT tipo, valor, data_transacao_inicio, data_transacao_termino
           FROM transacoes_recorrentes
          WHERE id_usuario = ? AND ' . SQL_RECORRENTE_ATIVA
    );
    $st->execute([$idUsuario, "$ano-12-31", "$ano-01-01"]);
    foreach ($st->fetchAll() as $r) {
        for ($m = 1; $m <= 12; $m++) {
            [$ini, $fim] = intervalo_mes($ano, $m);
            $ativa = $r['data_transacao_inicio'] <= $fim
                && ($r['data_transacao_termino'] === null || $r['data_transacao_termino'] >= $ini);
            if ($ativa) {
                $meses[$m][$r['tipo'] === 'Entrada' ? 'entradas' : 'saidas'] += (float)$r['valor'];
            }
        }
    }
    return array_values($meses);
}

function getAnosDisponiveis(PDO $pdo, int $idUsuario): array
{
    $st = $pdo->prepare(
        'SELECT YEAR(data_transacao) FROM transacoes WHERE id_usuario = ?
         UNION SELECT YEAR(data_transacao_inicio) FROM transacoes_recorrentes WHERE id_usuario = ?'
    );
    $st->execute([$idUsuario, $idUsuario]);
    $anos = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    $anos[] = (int)date('Y');
    $anos = array_unique($anos);
    rsort($anos);
    return $anos;
}

/** Maior lançamento avulso do mês (recorrências são regras, não lançamentos). */
function getMaiorTransacaoDoMes(PDO $pdo, int $idUsuario, int $ano, int $mes, string $tipo): ?array
{
    [$ini, $fim] = intervalo_mes($ano, $mes);
    $st = $pdo->prepare(
        'SELECT descricao, categoria, valor, data_transacao FROM transacoes
          WHERE id_usuario = ? AND tipo = ? AND data_transacao BETWEEN ? AND ?
          ORDER BY valor DESC LIMIT 1'
    );
    $st->execute([$idUsuario, $tipo, $ini, $fim]);
    return $st->fetch() ?: null;
}

/**
 * Variação percentual entre dois valores. Devolve null quando não há base
 * de comparação (mês anterior zerado), para a interface não exibir um
 * "100%" que não significa nada.
 */
function calcularVariacaoPercentual(float $atual, float $anterior): ?float
{
    if (abs($anterior) < 0.005) {
        return null;
    }
    return (($atual - $anterior) / abs($anterior)) * 100;
}

/** Agrupa categorias além das $max primeiras em "Outras". */
function agrupar_categorias(array $itens, int $max = 7): array
{
    if (count($itens) <= $max) {
        return $itens;
    }
    $topo = array_slice($itens, 0, $max);
    $resto = array_sum(array_column(array_slice($itens, $max), 'total'));
    $topo[] = ['categoria' => 'Outras', 'total' => $resto];
    return $topo;
}
