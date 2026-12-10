<?php
require_once __DIR__ . '/../includes/auth.php';

$f = filtros_da_query();

[$pagina, $porPagina, $offset] = paginacao_da_query();
[$total, $predefinicoes] = listarPredefinicoes($pdo, $idUsuario, $f, $porPagina, $offset);
corrigir_pagina($pagina, $total, $porPagina);

$categorias = getCategorias($pdo, $idUsuario);
$old = old_take('predefinicao');
$filtrosAtivos = $f['tipo'] !== '' || $f['descricao'] !== '' || $f['categoria'] !== '' || $f['valor'] !== '';

$acoes = '<button type="button" class="btn btn-primary" data-open-dialog="dlg-predefinicao">' . icon('mais') . 'Novo modelo</button>'
    . '<details class="menu"><summary class="btn btn-icon" aria-label="Mais ações">' . icon('reticencias') . '</summary>'
    . '<div class="menu-list" role="menu">'
    . '<a role="menuitem" href="' . url('importCSV/importar_predefinicoes') . '">' . icon('importar') . 'Importar CSV</a>'
    . '<a role="menuitem" href="' . url('exportCSV/exportar_predefinicoes') . '">' . icon('exportar') . 'Exportar CSV</a>'
    . '</div></details>';

render_app_start('Modelos', 'predefinicoes');
render_page_header('Modelos', 'Lançamentos que você repete. Use um modelo para preencher uma transação em um toque.', $acoes);
?>

<form method="GET" action="<?= url('predefinicoes') ?>" class="card filters">
    <details class="filters-more filters-more-solo"<?= $filtrosAtivos ? ' open' : '' ?>>
        <summary><?= icon('filtro') ?>Filtros<?= $filtrosAtivos ? ' <span class="dot" aria-label="ativos"></span>' : '' ?></summary>
        <?php include __DIR__ . '/../includes/partials/filtros_comuns.php'; ?>
    </details>
</form>

<section class="card list-card" aria-labelledby="tabela-titulo">
    <h2 id="tabela-titulo" class="visually-hidden">Lista de modelos</h2>
    <?php if (!$predefinicoes): ?>
        <?php render_vazio(
            $filtrosAtivos ? 'Nada encontrado com esses filtros' : 'Nenhum modelo ainda',
            $filtrosAtivos ? 'Tente remover algum filtro.' : 'Crie um modelo para o que você lança sempre, como mercado ou combustível.',
            $filtrosAtivos
                ? '<a class="btn btn-secondary" href="' . url('predefinicoes') . '">Limpar filtros</a>'
                : '<button type="button" class="btn btn-primary" data-open-dialog="dlg-predefinicao">' . icon('mais') . 'Novo modelo</button>'
        ); ?>
    <?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th scope="col">Descrição</th>
                <th scope="col">Categoria</th>
                <th scope="col" class="num">Valor</th>
                <th scope="col" class="actions"><span class="visually-hidden">Ações</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($predefinicoes as $p): ?>
            <tr>
                <td data-label="Descrição" class="cell-main"><?= e($p['descricao']) ?></td>
                <td data-label="Categoria"><?= e($p['categoria']) ?></td>
                <td data-label="Valor" class="num"><?= valor_com_sinal($p['tipo'], $p['valor']) ?></td>
                <td class="actions">
                    <button type="button" class="btn btn-icon" aria-label="Editar <?= e($p['descricao']) ?>"
                        data-edit="dlg-predefinicao" data-action="<?= url('editPredefinicao/editar_predefinicao') ?>"
                        data-titulo="Editar modelo"
                        data-valores="<?= e(json_encode([
                            'id' => $p['id'], 'tipo' => $p['tipo'], 'descricao' => $p['descricao'],
                            'valor' => money_input($p['valor']), 'categoria' => $p['categoria'],
                        ])) ?>"><?= icon('lapis') ?></button>
                    <form method="POST" action="<?= url('editPredefinicao/excluir_predefinicao') ?>">
                        <?= csrf_field() ?><?= campo_voltar() ?>
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" class="btn btn-icon btn-icon-danger" aria-label="Excluir <?= e($p['descricao']) ?>"><?= icon('lixeira') ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <?php render_pagination($pagina, (int)ceil($total / $porPagina), $porPagina, $total); ?>
</section>

<?php dialog_start('dlg-predefinicao', 'Novo modelo', url('editPredefinicao/salvar_predefinicao')); ?>
    <?= campo_voltar() ?>
    <input type="hidden" name="id" value="">
    <?php campo_tipo(); ?>
    <div class="field">
        <label for="descricao">Descrição</label>
        <input type="text" id="descricao" name="descricao" maxlength="90" required autocomplete="off" placeholder="Ex.: Combustível">
    </div>
    <?php campo_valor(); ?>
    <?php campo_categoria($categorias); ?>
<?php dialog_end(); ?>

<?php if ($old): ?>
<script type="application/json" id="reabrir-dialogo"><?= json_encode(['dialogo' => 'dlg-predefinicao', 'valores' => $old], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>

<?php render_app_end(); ?>
