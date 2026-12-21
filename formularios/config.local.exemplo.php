<?php
/**
 * Modelo. Copie NO SERVIDOR para a pasta do dominio, fora do public_html, com o nome empremon-formularios.php
 * (na Hostinger: domains/SEU-DOMINIO/empremon-formularios.php). Alternativa: formularios/config.local.php.
 * config.local.php nao vai para o GitHub (.gitignore) e nao e apagado nas atualizacoes automaticas.
 */
return [
    'remetente' => 'conta@empremon.com.br', // a mesma conta do login SMTP
    'smtp' => [
        'host'    => 'smtp.office365.com',
        'porta'   => 587,                    // STARTTLS
        'usuario' => 'conta@empremon.com.br',
        'senha'   => '',
    ],
];
