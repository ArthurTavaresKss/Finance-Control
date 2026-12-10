<?php
/**
 * Funções utilitárias de apresentação, navegação, sessão e segurança.
 */

/** Escapa um valor para saída em HTML (texto ou atributo). Use só na saída. */
function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Monta uma URL absoluta a partir da raiz do site. */
function url(string $caminho = '', array $params = []): string
{
    $u = '/' . ltrim($caminho, '/');
    if ($params) {
        $u .= '?' . http_build_query($params);
    }
    return $u;
}

function redirect(string $destino): void
{
    if (!preg_match('#^/#', $destino)) {
        $destino = url($destino);
    }
    header('Location: ' . $destino);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Interrompe com redirecionamento se a requisição não for POST com token CSRF válido. */
function require_post_csrf(string $voltarPara): void
{
    if (!is_post()) {
        redirect($voltarPara);
    }
    if (!csrf_valid($_POST['_csrf'] ?? null)) {
        flash('erro', 'Sua sessão de formulário expirou. Tente de novo.');
        redirect($voltarPara);
    }
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('fc_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'; object-src 'none'");
}

/* ---------------------------------------------------------------- CSRF */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid($token): bool
{
    return is_string($token) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
}

/* ------------------------------------------------------- Mensagens flash */

/**
 * Guarda uma mensagem para a próxima página.
 * $tipo: 'sucesso' | 'erro' | 'aviso'. $desfazer: token de desfazer, opcional.
 */
function flash(string $tipo, string $mensagem, ?string $desfazer = null): void
{
    $_SESSION['_flash'] = ['tipo' => $tipo, 'mensagem' => $mensagem, 'desfazer' => $desfazer];
}

function flash_take(): ?array
{
    $f = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return $f;
}

/** Guarda os campos digitados para reexibir o formulário após um erro. */
function old_set(string $form, array $dados): void
{
    $_SESSION['_old'][$form] = $dados;
}

function old_take(string $form): array
{
    $d = $_SESSION['_old'][$form] ?? [];
    unset($_SESSION['_old'][$form]);
    return $d;
}

/* ------------------------------------------------------------ Formatação */

function money($valor): string
{
    $v = (float)$valor;
    $txt = 'R$ ' . number_format(abs($v), 2, ',', '.');
    return $v < 0 ? '−' . $txt : $txt;
}

/** Valor para preencher um campo de edição: 1500,5 → "1500,50". */
function money_input($valor): string
{
    return number_format((float)$valor, 2, ',', '');
}

function data_br(?string $iso): string
{
    if (!$iso) {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('Y-m-d', substr($iso, 0, 10));
    return $d ? $d->format('d/m/Y') : '';
}

function mes_ano_br(?string $iso): string
{
    if (!$iso) {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('Y-m-d', substr($iso, 0, 10));
    return $d ? $d->format('m/Y') : '';
}

/** "2026-03-15" → "2026-03" (valor de <input type="month">). */
function mes_input(?string $iso): string
{
    return $iso ? substr($iso, 0, 7) : '';
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** Lê um inteiro de $_GET limitado a uma faixa. */
function get_int(string $chave, int $padrao, int $min, int $max): int
{
    $v = filter_var($_GET[$chave] ?? null, FILTER_VALIDATE_INT);
    if ($v === false || $v === null) {
        return $padrao;
    }
    return max($min, min($max, $v));
}

function get_str(string $chave, int $max = 90): string
{
    $v = $_GET[$chave] ?? '';
    if (!is_string($v)) {
        return '';
    }
    return mb_substr(trim($v), 0, $max);
}

/** URL da página atual trocando parâmetros da query string. */
function link_com(array $troca): string
{
    $params = array_merge($_GET, $troca);
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) {
            unset($params[$k]);
        }
    }
    $caminho = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    return $caminho . ($params ? '?' . http_build_query($params) : '');
}

/** Protege uma célula de CSV contra injeção de fórmulas no Excel/Sheets. */
function csv_seguro($valor): string
{
    $s = (string)$valor;
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $s;
    }
    return $s;
}

function iniciais(string $nome): string
{
    $partes = preg_split('/[\s._-]+/u', trim($nome), -1, PREG_SPLIT_NO_EMPTY);
    $ini = '';
    foreach (array_slice($partes, 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $ini ?: '?';
}

/* ------------------------------------------------------------- Desfazer */

/**
 * Guarda um registro excluído por 2 minutos para que o usuário possa desfazer.
 * $tipo: 'transacao' | 'recorrente' | 'predefinicao'.
 */
function desfazer_registrar(string $tipo, array $registro, string $voltarPara): string
{
    $token = bin2hex(random_bytes(16));
    $_SESSION['_desfazer'] = [
        'token'    => $token,
        'tipo'     => $tipo,
        'registro' => $registro,
        'voltar'   => $voltarPara,
        'expira'   => time() + 120,
    ];
    return $token;
}

/** Caminho interno para voltar depois de uma ação, preservando os filtros. */
function voltar_para(string $padrao): string
{
    $v = $_POST['voltar'] ?? '';
    if (is_string($v) && preg_match('#^/[a-zA-Z0-9_/]*(\?[^\r\n]*)?$#', $v) && !str_starts_with($v, '//')) {
        return $v;
    }
    return $padrao;
}

function campo_voltar(): string
{
    return '<input type="hidden" name="voltar" value="' . e($_SERVER['REQUEST_URI'] ?? '/') . '">';
}
