<?php
/**
 * Componentes de interface compartilhados: cabeçalho, navegação, rodapé,
 * avisos (toasts), paginação, ícones e campos de formulário repetidos.
 */

const NAV_ITENS = [
    'transacoes'    => ['Transações', 'lista'],
    'recorrentes'   => ['Recorrentes', 'repetir'],
    'predefinicoes' => ['Modelos', 'marcador'],
    'dashboards'    => ['Painel', 'grafico'],
    'perfil'        => ['Perfil', 'pessoa'],
];

/** Ícones em SVG (traço de 1,75 px, herdam a cor do texto). */
function icon(string $nome, string $classe = 'icon'): string
{
    $p = [
        'lista'     => '<path d="M8 6h12M8 12h12M8 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'repetir'   => '<path d="M17 2l3 3-3 3"/><path d="M4 11V9a4 4 0 0 1 4-4h12"/><path d="M7 22l-3-3 3-3"/><path d="M20 13v2a4 4 0 0 1-4 4H4"/>',
        'marcador'  => '<path d="M6 3h12v18l-6-4-6 4z"/>',
        'grafico'   => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'pessoa'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'lapis'     => '<path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4z"/>',
        'lixeira'   => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'mais'      => '<path d="M12 5v14M5 12h14"/>',
        'reticencias' => '<circle cx="5" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="19" cy="12" r="1.4"/>',
        'fechar'    => '<path d="M6 6l12 12M18 6L6 18"/>',
        'olho'      => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'entrar'    => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'sair'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'importar'  => '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
        'exportar'  => '<path d="M12 21V9M7 14l5-5 5 5M5 3h14"/>',
        'filtro'    => '<path d="M3 5h18M6 12h12M10 19h4"/>',
        'anterior'  => '<path d="M15 6l-6 6 6 6"/>',
        'proximo'   => '<path d="M9 6l6 6-6 6"/>',
        'alerta'    => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.01"/>',
        'ok'        => '<path d="M5 12l5 5 9-10"/>',
    ][$nome] ?? '';
    return '<svg class="' . e($classe) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

function asset(string $caminho): string
{
    return url('assets/' . $caminho) . '?v=' . rawurlencode(APP_VERSION);
}

function render_head(string $titulo, array $extrasJs = []): void
{
    ?><!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#0a1628">
    <title><?= e($titulo) ?> · Finance Control</title>
    <link rel="icon" href="<?= asset('img/icon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <?php foreach ($extrasJs as $js): ?>
    <script src="<?= asset($js) ?>" defer></script>
    <?php endforeach; ?>
    <script src="<?= asset('js/app.js') ?>" defer></script>
</head>
<?php
}

function ticker_line(string $classe = 'ticker-line'): string
{
    return '<svg class="' . $classe . '" viewBox="0 0 600 200" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
        . '<polyline points="0,150 60,140 120,160 180,120 240,135 300,90 360,110 420,70 480,85 540,55 600,65" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
}

/** Abre uma página autenticada: barra superior, navegação e área de conteúdo. */
function render_app_start(string $titulo, string $ativo, array $extrasJs = []): void
{
    $GLOBALS['__nav_ativo'] = $ativo;
    render_head($titulo, $extrasJs);
    ?>
<body class="app">
<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>
<header class="topbar">
    <?= ticker_line() ?>
    <a class="topbar-brand" href="<?= url('transacoes') ?>" aria-label="Finance Control, início">
        <img src="<?= asset('img/logo.png') ?>" alt="Finance Control" class="logo" width="124" height="32">
    </a>
    <nav class="topnav" aria-label="Principal">
        <?php foreach (NAV_ITENS as $rota => [$rotulo, $ic]): ?>
            <a href="<?= url($rota) ?>"<?= $rota === $ativo ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?></a>
        <?php endforeach; ?>
    </nav>
</header>
<main id="conteudo" class="content" tabindex="-1">
<?php
}

function render_app_end(): void
{
    ?>
</main>
<?php render_tabbar($GLOBALS['__nav_ativo'] ?? ''); ?>
<footer class="app-footer">
    <p>Finance Control · versão <?= e(APP_VERSION) ?></p>
</footer>
<?php render_toast(); ?>
</body>
</html>
<?php
}

/** Barra de abas fixa no rodapé, visível só em telas estreitas. */
function render_tabbar(string $ativo): void
{
    ?>
<nav class="tabbar" aria-label="Principal">
    <?php foreach (NAV_ITENS as $rota => [$rotulo, $ic]): ?>
        <a href="<?= url($rota) ?>"<?= $rota === $ativo ? ' aria-current="page"' : '' ?>>
            <?= icon($ic) ?><span><?= e($rotulo) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
<?php
}

function render_page_header(string $titulo, string $subtitulo = '', string $acoesHtml = ''): void
{
    ?>
<div class="page-header">
    <div>
        <h1><?= e($titulo) ?></h1>
        <?php if ($subtitulo !== ''): ?><p class="page-subtitle"><?= e($subtitulo) ?></p><?php endif; ?>
    </div>
    <?php if ($acoesHtml !== ''): ?><div class="page-actions"><?= $acoesHtml ?></div><?php endif; ?>
</div>
<?php
}

/** Aviso não modal com a mensagem flash da página anterior (e "Desfazer", se houver). */
function render_toast(): void
{
    $f = flash_take();
    echo '<div class="toast-region" aria-live="polite">';
    if ($f) {
        $erro = $f['tipo'] === 'erro';
        echo '<div class="toast toast-' . e($f['tipo']) . '" role="' . ($erro ? 'alert' : 'status') . '"'
            . ($f['desfazer'] ? ' data-persistente="1"' : '') . '>';
        echo icon($erro ? 'alerta' : 'ok', 'icon toast-icon');
        echo '<p>' . e($f['mensagem']) . '</p>';
        if ($f['desfazer']) {
            echo '<form method="POST" action="' . url('desfazer') . '">' . csrf_field()
                . '<input type="hidden" name="token" value="' . e($f['desfazer']) . '">'
                . '<button type="submit" class="toast-action">Desfazer</button></form>';
        }
        echo '<button type="button" class="toast-close" data-toast-close aria-label="Fechar aviso">' . icon('fechar') . '</button>';
        echo '</div>';
    }
    echo '</div>';
}

/** Paginação: anterior, janela de páginas, próxima e itens por página. */
function render_pagination(int $pagina, int $totalPaginas, int $porPagina, int $totalItens): void
{
    $totalPaginas = max(1, $totalPaginas);
    $ini = max(1, $pagina - 2);
    $fim = min($totalPaginas, $ini + 4);
    $ini = max(1, $fim - 4);
    ?>
<div class="pagination">
    <p class="pagination-status"><?= $totalItens ?> <?= $totalItens === 1 ? 'item' : 'itens' ?> · página <?= $pagina ?> de <?= $totalPaginas ?></p>
    <nav class="pagination-links" aria-label="Páginas">
        <?php if ($pagina > 1): ?>
            <a href="<?= e(link_com(['pagina' => $pagina - 1])) ?>" aria-label="Página anterior"><?= icon('anterior') ?></a>
        <?php else: ?>
            <span class="is-disabled" aria-hidden="true"><?= icon('anterior') ?></span>
        <?php endif; ?>
        <?php for ($i = $ini; $i <= $fim; $i++): ?>
            <a href="<?= e(link_com(['pagina' => $i])) ?>"<?= $i === $pagina ? ' aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($pagina < $totalPaginas): ?>
            <a href="<?= e(link_com(['pagina' => $pagina + 1])) ?>" aria-label="Próxima página"><?= icon('proximo') ?></a>
        <?php else: ?>
            <span class="is-disabled" aria-hidden="true"><?= icon('proximo') ?></span>
        <?php endif; ?>
    </nav>
    <form method="GET" class="page-size">
        <?php foreach ($_GET as $k => $v): if (in_array($k, ['por_pagina', 'pagina'], true) || !is_string($v)) continue; ?>
            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
        <?php endforeach; ?>
        <label for="por_pagina">Itens por página</label>
        <select id="por_pagina" name="por_pagina" data-autosubmit>
            <?php foreach ([10, 25, 50, 100] as $n): ?>
                <option value="<?= $n ?>"<?= $n === $porPagina ? ' selected' : '' ?>><?= $n ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>
<?php
}

/** Lê página e tamanho da página da query string, sempre dentro dos limites. */
function paginacao_da_query(): array
{
    $porPagina = get_int('por_pagina', 10, 1, 100);
    if (!in_array($porPagina, [10, 25, 50, 100], true)) {
        $porPagina = 10;
    }
    $pagina = get_int('pagina', 1, 1, 100000);
    return [$pagina, $porPagina, ($pagina - 1) * $porPagina];
}

/** Ajusta a página se ela passou do fim (ex.: após excluir o último item). */
function corrigir_pagina(int $pagina, int $total, int $porPagina): void
{
    $totalPaginas = max(1, (int)ceil($total / $porPagina));
    if ($pagina > $totalPaginas) {
        redirect(link_com(['pagina' => $totalPaginas]));
    }
}

function badge_tipo(string $tipo): string
{
    $classe = $tipo === 'Entrada' ? 'badge-entrada' : 'badge-saida';
    return '<span class="badge ' . $classe . '">' . e($tipo) . '</span>';
}

function valor_com_sinal(string $tipo, $valor): string
{
    $classe = $tipo === 'Entrada' ? 'valor-entrada' : 'valor-saida';
    $sinal = $tipo === 'Entrada' ? '+' : '−';
    return '<span class="' . $classe . '">' . $sinal . ' ' . e(money($valor)) . '</span>';
}

/** Campo "Categoria" com opção de criar uma nova. */
function campo_categoria(array $categorias, string $selecionada = '', string $prefixo = ''): void
{
    $id = $prefixo . 'categoria';
    ?>
<div class="field">
    <label for="<?= e($id) ?>">Categoria</label>
    <select id="<?= e($id) ?>" name="categoria" required data-categoria>
        <option value="" disabled<?= $selecionada === '' ? ' selected' : '' ?>>Escolha uma categoria</option>
        <?php foreach ($categorias as $c): ?>
            <option value="<?= e($c) ?>"<?= $c === $selecionada ? ' selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
        <option value="__nova__">Nova categoria…</option>
    </select>
    <input type="text" id="<?= e($id) ?>_nova" name="nova_categoria" maxlength="90" class="nova-categoria" hidden
           aria-label="Nome da nova categoria" placeholder="Nome da nova categoria" autocomplete="off">
</div>
<?php
}

function campo_tipo(string $selecionado = '', string $prefixo = ''): void
{
    ?>
<fieldset class="field segmented-field">
    <legend>Tipo</legend>
    <div class="segmented">
        <label><input type="radio" name="tipo" value="Saída" required<?= $selecionado !== 'Entrada' ? ' checked' : '' ?>><span>Saída</span></label>
        <label><input type="radio" name="tipo" value="Entrada"<?= $selecionado === 'Entrada' ? ' checked' : '' ?>><span>Entrada</span></label>
    </div>
</fieldset>
<?php
}

function campo_valor(string $valor = '', string $prefixo = ''): void
{
    $id = $prefixo . 'valor';
    ?>
<div class="field">
    <label for="<?= e($id) ?>">Valor</label>
    <div class="input-prefix">
        <span aria-hidden="true">R$</span>
        <input type="text" id="<?= e($id) ?>" name="valor" inputmode="decimal" required autocomplete="off"
               placeholder="0,00" value="<?= e($valor) ?>" pattern="[0-9.,\s]+" title="Use números, por exemplo 1.250,90">
    </div>
</div>
<?php
}

/** Seletor de modelos (predefinições) que preenche o formulário. */
function campo_modelo(array $predefinicoes): void
{
    if (!$predefinicoes) {
        return;
    }
    ?>
<div class="field field-modelo">
    <label for="modelo">Começar de um modelo</label>
    <select id="modelo" data-modelo>
        <option value="">Nenhum</option>
        <?php foreach ($predefinicoes as $p): ?>
            <option value="<?= (int)$p['id'] ?>"
                data-tipo="<?= e($p['tipo']) ?>"
                data-descricao="<?= e($p['descricao']) ?>"
                data-valor="<?= e(money_input($p['valor'])) ?>"
                data-categoria="<?= e($p['categoria']) ?>"><?= e($p['descricao']) ?> · <?= e(money($p['valor'])) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<?php
}

/** Abre um diálogo com cabeçalho, botão de fechar e formulário POST. */
function dialog_start(string $id, string $titulo, string $action, string $rotuloSalvar = 'Salvar'): void
{
    ?>
<dialog id="<?= e($id) ?>" class="sheet" aria-labelledby="<?= e($id) ?>-titulo">
    <form method="POST" action="<?= e($action) ?>" class="sheet-form" data-rotulo-salvar="<?= e($rotuloSalvar) ?>">
        <?= csrf_field() ?>
        <header class="sheet-header">
            <button type="button" class="btn-plain" data-close-dialog>Cancelar</button>
            <h2 id="<?= e($id) ?>-titulo" data-titulo><?= e($titulo) ?></h2>
            <button type="submit" class="btn-plain btn-plain-strong"><?= e($rotuloSalvar) ?></button>
        </header>
        <div class="sheet-body">
<?php
}

function dialog_end(): void
{
    ?>
        </div>
    </form>
</dialog>
<?php
}

/** Estado vazio que convida para a próxima ação. */
function render_vazio(string $titulo, string $texto, string $botaoHtml = ''): void
{
    ?>
<div class="empty-state">
    <h2><?= e($titulo) ?></h2>
    <p><?= e($texto) ?></p>
    <?= $botaoHtml ?>
</div>
<?php
}

/** Página de erro autônoma (não depende do banco nem da sessão). */
function render_error_page(int $codigo): void
{
    $textos = [
        404 => ['Página não encontrada', 'O endereço não existe ou foi movido. Confira o link ou volte para o início.'],
        500 => ['Algo deu errado', 'Não foi possível concluir esta ação agora. Tente de novo em alguns instantes.'],
        503 => ['Atualizando o Finance Control', 'Estamos aplicando uma atualização. Volte em alguns segundos.'],
    ];
    [$titulo, $texto] = $textos[$codigo] ?? $textos[500];
    $logado = session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['idUsuario']);
    render_head($titulo);
    ?>
<body class="error-page">
<main class="error-card">
    <p class="error-code" aria-hidden="true"><?= $codigo ?></p>
    <h1><?= e($titulo) ?></h1>
    <p><?= e($texto) ?></p>
    <a class="btn btn-primary" href="<?= url($logado ? 'transacoes' : 'login') ?>"><?= $logado ? 'Ir para Transações' : 'Ir para o login' ?></a>
</main>
</body>
</html>
<?php
}
