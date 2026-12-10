<?php
/**
 * Leitura de CSV para importação. Aceita UTF-8 (com ou sem BOM) e
 * Windows-1252 (padrão do Excel no Windows), separador ";" ou ",".
 */

const CSV_TAMANHO_MAXIMO = 2 * 1024 * 1024; // 2 MB
const CSV_LINHAS_MAXIMAS = 5000;

function csv_normalizar_cabecalho(string $s): string
{
    $s = mb_strtolower(trim($s));
    $s = strtr($s, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i',
        'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
    return preg_replace('/\s+/', ' ', $s);
}

/**
 * Lê o arquivo enviado e devolve [linhas, erro]. Cada linha é
 * ['numero' => n, 'campos' => [...]]. O cabeçalho é conferido com $cabecalho.
 */
function csv_ler_upload($arquivo, array $cabecalho): array
{
    if (!is_array($arquivo) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
        $erro = ($arquivo['error'] ?? null) === UPLOAD_ERR_INI_SIZE || ($arquivo['error'] ?? null) === UPLOAD_ERR_FORM_SIZE
            ? 'O arquivo passa de 2 MB. Divida-o em partes menores.'
            : 'Escolha um arquivo .csv para importar.';
        return [[], $erro];
    }
    if ($arquivo['size'] > CSV_TAMANHO_MAXIMO) {
        return [[], 'O arquivo passa de 2 MB. Divida-o em partes menores.'];
    }

    return csv_parse_conteudo(file_get_contents($arquivo['tmp_name']), $cabecalho);
}

/** Interpreta o conteúdo bruto de um CSV. Separada do upload para ser testável. */
function csv_parse_conteudo(string $conteudo, array $cabecalho): array
{
    if (str_starts_with($conteudo, "\xEF\xBB\xBF")) {
        $conteudo = substr($conteudo, 3);
    }
    if (!mb_check_encoding($conteudo, 'UTF-8')) {
        $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
    }
    $conteudo = str_replace(["\r\n", "\r"], "\n", $conteudo);

    $primeira = strtok($conteudo, "\n") ?: '';
    $sep = substr_count($primeira, ';') >= substr_count($primeira, ',') ? ';' : ',';

    $h = fopen('php://temp', 'r+');
    fwrite($h, $conteudo);
    rewind($h);

    $cab = fgetcsv($h, 0, $sep, '"', '');
    $esperado = array_map('csv_normalizar_cabecalho', $cabecalho);
    $recebido = array_map(fn($c) => csv_normalizar_cabecalho((string)$c), $cab ?: []);
    while ($recebido && end($recebido) === '') {
        array_pop($recebido);
    }
    if ($recebido !== $esperado) {
        fclose($h);
        return [[], 'A primeira linha precisa ser exatamente o cabeçalho: ' . implode(';', $cabecalho)];
    }

    $linhas = [];
    $n = 1;
    while (($campos = fgetcsv($h, 0, $sep, '"', '')) !== false) {
        $n++;
        if ($campos === [null] || count(array_filter($campos, fn($c) => trim((string)$c) !== '')) === 0) {
            continue;
        }
        $linhas[] = ['numero' => $n, 'campos' => array_map(fn($c) => trim((string)$c), $campos)];
        if (count($linhas) > CSV_LINHAS_MAXIMAS) {
            fclose($h);
            return [[], 'O arquivo tem mais de ' . CSV_LINHAS_MAXIMAS . ' linhas. Divida-o em partes menores.'];
        }
    }
    fclose($h);

    if (!$linhas) {
        return [[], 'O arquivo não tem nenhuma linha de dados abaixo do cabeçalho.'];
    }
    return [$linhas, null];
}

/**
 * Valida todas as linhas com $parser (que devolve [dados, erro]) e só então
 * insere tudo numa transação. Devolve [quantidade, erro].
 */
function csv_importar(PDO $pdo, array $linhas, int $minColunas, callable $parser, callable $inserir): array
{
    $validos = [];
    foreach ($linhas as $l) {
        if (count($l['campos']) < $minColunas) {
            return [0, "Linha {$l['numero']}: faltam colunas. Confira se todas as colunas do cabeçalho estão preenchidas."];
        }
        [$dados, $erro] = $parser($l['campos']);
        if ($erro) {
            return [0, "Linha {$l['numero']}: {$erro}"];
        }
        $validos[] = $dados;
    }

    $pdo->beginTransaction();
    try {
        foreach ($validos as $d) {
            $inserir($d);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return [count($validos), null];
}

/** Envia cabeçalhos de download e devolve o handle de saída do CSV. */
function csv_iniciar_download(string $nomeArquivo, array $cabecalho)
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nomeArquivo . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $cabecalho, ';', '"', '');
    return $out;
}

const CAB_TRANSACOES   = ['Tipo', 'Descrição', 'Valor', 'Categoria', 'Data da Transação'];
const CAB_RECORRENTES  = ['Tipo', 'Descrição', 'Valor', 'Categoria', 'Dia da Transação', 'Data de Início', 'Data de Término'];
const CAB_PREDEFINICOES = ['Tipo', 'Descrição', 'Valor', 'Categoria'];

/** Página de importação com as regras do arquivo e o campo de envio. */
function render_pagina_importacao(string $titulo, string $ativo, string $voltar, string $action, array $cabecalho, array $regras, string $exemplo): void
{
    render_app_start($titulo, $ativo);
    render_page_header($titulo, 'Traga lançamentos de uma planilha. Nada é salvo se alguma linha tiver erro.');
    ?>
<div class="import-layout">
    <section class="card card-padded">
        <h2 class="section-title">Como montar o arquivo</h2>
        <ol class="steps">
            <li>Salve a planilha como <strong>CSV</strong>, com colunas separadas por ponto e vírgula.</li>
            <li>A primeira linha deve ser este cabeçalho:
                <code class="code-block"><?= e(implode(';', $cabecalho)) ?></code></li>
            <?php foreach ($regras as $r): ?><li><?= $r ?></li><?php endforeach; ?>
        </ol>
        <p class="field-hint">Exemplo de linha: <code><?= e($exemplo) ?></code></p>
    </section>

    <section class="card card-padded">
        <h2 class="section-title">Enviar arquivo</h2>
        <form method="POST" action="<?= e($action) ?>" enctype="multipart/form-data" class="stack">
            <?= csrf_field() ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= CSV_TAMANHO_MAXIMO ?>">
            <div class="field">
                <label for="arquivo_csv">Arquivo CSV (até 2 MB)</label>
                <input type="file" id="arquivo_csv" name="arquivo_csv" accept=".csv,text/csv" required class="file-input">
            </div>
            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= e($voltar) ?>">Voltar</a>
                <button type="submit" class="btn btn-primary"><?= icon('importar') ?>Importar</button>
            </div>
        </form>
    </section>
</div>
<?php
    render_app_end();
}
