<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csv.php';

render_pagina_importacao('Importar modelos', 'predefinicoes', url('predefinicoes'),
    url('importCSV/processar_importacao_predefinicoes'), CAB_PREDEFINICOES, [
        '<strong>Tipo</strong>: Entrada ou Saída.',
        '<strong>Valor</strong>: positivo, no formato 1.250,90 ou 1250,90.',
    ], 'Saída;Combustível;250,00;Transporte');
