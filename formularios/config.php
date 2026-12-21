<?php
/**
 * Configuracao dos formularios do site.
 * Troque os e-mails abaixo pelos enderecos que devem receber cada formulario.
 * Para mais de um destinatario, separe por virgula: 'a@empresa.com, b@empresa.com'
 */
return [
    // Endereco que aparece como remetente. Com SMTP do Microsoft 365, precisa ser a propria
    // conta usada no login (definida em config.local.php, que tem prioridade sobre este arquivo).
    'remetente'      => 'contato@empremon.com.br',
    'remetente_nome' => 'Site Empremon',

    'destinatarios' => [
        'entre-em-contato'       => 'empremon@empremon.com, contato@empremon.com.br',
        'trabalhe-conosco'       => 'empremon@empremon.com, contato@empremon.com.br',
        'formulario-de-locacao'  => 'empremon@empremon.com, contato@empremon.com.br',
        'formulario-de-vistoria' => 'empremon@empremon.com, contato@empremon.com.br',
    ],

    // Guarda uma copia de cada envio em formularios/dados/ (pasta bloqueada para o navegador)
    'salvar_copia' => true,

    // Curriculo: tamanho maximo (em MB) e tipos aceitos
    'anexo_max_mb' => 8,
    'anexo_tipos'  => ['pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'jpg', 'jpeg', 'png'],

    // Limite de envios por visitante (por IP) a cada 10 minutos
    'limite_envios' => 8,
];
