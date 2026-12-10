<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csv.php';

render_pagina_importacao('Importar transações', 'transacoes', url('transacoes'),
    url('importCSV/processar_importacao_transacoes'), CAB_TRANSACOES, [
        '<strong>Tipo</strong>: Entrada ou Saída.',
        '<strong>Valor</strong>: positivo, no formato 1.250,90 ou 1250,90.',
        '<strong>Data da Transação</strong>: DD/MM/AAAA, por exemplo 05/03/2026.',
    ], 'Saída;Mercado;245,90;Alimentação;05/03/2026');
