<?php

return [
    'name' => 'GM - Gestao de Menus',
    'timezone' => 'America/Bahia',
    'session_name' => 'gm-menu-session',
    'secret_key' => getenv('GM_SECRET_KEY') ?: 'change-me-to-a-64-character-hexadecimal-secret-key-before-use',
    'data_path' => dirname(__DIR__).'/data',
    'allowed_project_roots' => [
        '/home/carlos/dev/projetos',
    ],
    'max_menu_depth' => 4,
    'menu_filename' => 'menu.bin',
];
