<?php
// Função com passagem de parâmetro para limpar e validar entradas de texto.
function limpar_texto($valor) {
    return trim($valor ?? '');
}

// Função com passagem de parâmetro para formatar datas ISO (YYYY-MM-DD) para padrão brasileiro (DD/MM/YYYY).
function formatar_data_br($dataIso) {
    if (empty($dataIso)) {
        return '-';
    }
    $timestamp = strtotime($dataIso);
    return ($timestamp !== false) ? date('d/m/Y', $timestamp) : $dataIso;
}

// Função com passagem de múltiplos parâmetros para gerar alertas HTML padronizados.
function renderizar_alerta($mensagem, $tipo = 'sucesso') {
    if ($mensagem === '') {
        return '';
    }
    $classeCss = ($tipo === 'erro') ? 'alerta-erro' : 'alerta-sucesso';
    return "<div class='alerta {$classeCss}'>" . htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') . "</div>";
}
?>