<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csv.php';

render_pagina_importacao('Importar recorrências', 'recorrentes', url('recorrentes'),
    url('importCSV/processar_importacao_recorrentes'), CAB_RECORRENTES, [
        '<strong>Tipo</strong>: Entrada ou Saída.',
        '<strong>Valor</strong>: positivo, no formato 1.250,90 ou 1250,90.',
        '<strong>Dia da Transação</strong>: de 1 a 28.',
        '<strong>Data de Início</strong> e <strong>Data de Término</strong>: MM/AAAA. O término pode ficar vazio.',
    ], 'Saída;Aluguel;1.800,00;Moradia;10;01/2026;');
