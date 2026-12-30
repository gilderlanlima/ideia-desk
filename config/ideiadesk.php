<?php

return [
    // Nome da empresa que aparece nas telas e nos e-mails
    'owner' => env('APP_OWNER', 'Ideia no Bolso'),

    // O banco guarda em UTC; a tela mostra neste fuso
    'timezone' => env('APP_DISPLAY_TIMEZONE', 'America/Sao_Paulo'),

    // Atualizar a cada versão, junto com o CHANGELOG.md e a tag
    'version' => '0.6.0',

    // Número dos chamados: ID-2027-000001
    'ticket_prefix' => env('TICKET_PREFIX', 'ID'),

    'admin' => [
        'name' => env('SEED_ADMIN_NAME'),
        'email' => env('SEED_ADMIN_EMAIL'),
        'password' => env('SEED_ADMIN_PASSWORD'),
    ],
];
