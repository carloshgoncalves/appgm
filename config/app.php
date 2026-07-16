<?php

return [
    'name' => 'GM - Gestao de Menus',
    'timezone' => 'America/Bahia',
    'session_name' => 'gm-menu-session',
    'secret_key' => 'eab2d3c6733cecbd688436827c277717a48bd52cff222f38024fc869c0bc71f9',
    'data_path' => dirname(__DIR__).'/data',
    'allowed_project_roots' => [
        '/home/carlos/dev/projetos',
    ],
    'max_menu_depth' => 4,
    'menu_filename' => 'menu.bin',
];
