<?php
/** Campos de filtro compartilhados. Espera $f (filtros) e $categorias. */
?>
<div class="filters-grid">
    <div class="field">
        <label for="f-tipo">Tipo</label>
        <select id="f-tipo" name="tipo">
            <option value="">Todos</option>
            <option value="Entrada"<?= $f['tipo'] === 'Entrada' ? ' selected' : '' ?>>Entradas</option>
            <option value="Saída"<?= $f['tipo'] === 'Saída' ? ' selected' : '' ?>>Saídas</option>
        </select>
    </div>
    <div class="field">
        <label for="f-descricao">Descrição contém</label>
        <input type="search" id="f-descricao" name="descricao" maxlength="90" value="<?= e($f['descricao']) ?>">
    </div>
    <div class="field">
        <label for="f-categoria">Categoria</label>
        <select id="f-categoria" name="categoria">
            <option value="">Todas</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= e($c) ?>"<?= $c === $f['categoria'] ? ' selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="f-operador">Valor</label>
        <div class="field-row">
            <select id="f-operador" name="operador_valor" aria-label="Comparação do valor">
                <option value="">Qualquer</option>
                <option value="igual_a"<?= $f['operador_valor'] === 'igual_a' ? ' selected' : '' ?>>Igual a</option>
                <option value="maior_que"<?= $f['operador_valor'] === 'maior_que' ? ' selected' : '' ?>>Maior que</option>
                <option value="menor_que"<?= $f['operador_valor'] === 'menor_que' ? ' selected' : '' ?>>Menor que</option>
            </select>
            <input type="text" inputmode="decimal" name="valor" aria-label="Valor para comparar" placeholder="0,00"
                   value="<?= $f['valor'] !== '' ? e(money_input($f['valor'])) : '' ?>">
        </div>
    </div>
    <?php if (isset($filtroExtra)) { echo $filtroExtra; } ?>
    <div class="filters-actions">
        <button type="submit" class="btn btn-secondary">Filtrar</button>
        <a class="btn btn-plain" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Limpar</a>
    </div>
</div>
