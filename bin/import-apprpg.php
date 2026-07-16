<?php

declare(strict_types=1);

use GM\MenuRepository;
use GM\ProjectRepository;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__).'/src/bootstrap.php';

$apprpgRoot = '/home/carlos/dev/projetos/apprpg';
require_once $apprpgRoot.'/php/classes/cMenu.php';

$ftp = function_exists('getFtpConfig') ? getFtpConfig('remota') : [];
$remotePaths = is_array($ftp['remote_base_paths'] ?? null) ? $ftp['remote_base_paths'] : [];
$remoteDirectory = (string) ($remotePaths[0] ?? '/apprpg');

$projects = new ProjectRepository();
$existing = null;
foreach ($projects->all() as $candidate) {
    if ($candidate['slug'] === 'apprpg') {
        $existing = $candidate;
        break;
    }
}

$project = $projects->save([
    'id' => $existing['id'] ?? '',
    'name' => 'APP RPG',
    'slug' => 'apprpg',
    'description' => 'Menu central do projeto APPRPG',
    'local_directory' => $apprpgRoot,
    'base_path' => '/apprpg',
    'remote_protocol' => 'ftp',
    'remote_host' => $ftp['host'] ?? '',
    'remote_port' => $ftp['port'] ?? 21,
    'remote_username' => $ftp['username'] ?? '',
    'remote_password' => $ftp['password'] ?? '',
    'remote_directory' => $remoteDirectory,
    'remote_passive' => $ftp['passive'] ?? true,
    'active' => true,
]);

$rows = cMenu::getMenus(false);
foreach ($rows as &$row) {
    if ((int) $row['id'] === 10) {
        $row['status'] = 'Inativo';
        $row['descricao'] = 'Cadastro substituido pelo GM - Gestao de Menus.';
    }
}
unset($row);
(new MenuRepository())->importLegacy((string) $project['id'], $rows);

echo 'Projeto: '.$project['name'].PHP_EOL;
echo 'ID: '.$project['id'].PHP_EOL;
echo 'Itens importados: '.count($rows).PHP_EOL;
