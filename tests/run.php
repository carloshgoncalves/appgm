<?php

declare(strict_types=1);

use GM\MenuRepository;
use GM\ProjectRepository;
use GM\Publisher;
use GM\Secret;

require dirname(__DIR__).'/src/bootstrap.php';

$temporary = sys_get_temp_dir().'/gm-test-'.bin2hex(random_bytes(5));
$projectRoot = $temporary.'/project';
mkdir($projectRoot, 0770, true);
mkdir($temporary.'/data/menus', 0770, true);
mkdir($temporary.'/data/history', 0770, true);
file_put_contents($temporary.'/data/projects.json', "{\n  \"projects\": []\n}\n");

$GLOBALS['gm_config']['data_path'] = $temporary.'/data';
$GLOBALS['gm_config']['allowed_project_roots'] = [$temporary];

$assertions = 0;
$assert = static function (bool $condition, string $message) use (&$assertions): void {
    $assertions++;
    if (!$condition) {
        throw new RuntimeException('Falha: '.$message);
    }
};

try {
    $secret = Secret::encrypt('senha-remota');
    $assert($secret !== 'senha-remota', 'a credencial deve ser criptografada');
    $assert(Secret::decrypt($secret) === 'senha-remota', 'a credencial deve ser recuperada');

    $projects = new ProjectRepository();
    $project = $projects->save([
        'name' => 'Projeto Teste',
        'slug' => 'projeto-teste',
        'local_directory' => $projectRoot,
        'base_path' => '/projeto-teste',
        'remote_protocol' => 'ftp',
        'remote_port' => 21,
        'remote_directory' => '/projeto-teste',
        'remote_passive' => true,
        'active' => true,
    ]);
    $assert($projects->find($project['id']) !== null, 'o projeto deve ser persistido');

    $menus = new MenuRepository();
    $module = $menus->saveItem($project['id'], [
        'name' => 'Administracao',
        'type' => 'separator',
        'icon' => 'fa-solid fa-gear',
        'active' => true,
    ]);
    $screen = $menus->saveItem($project['id'], [
        'parent_id' => $module['id'],
        'name' => 'Usuarios',
        'type' => 'screen',
        'route' => '../telas/cadUsuario/cadUsuario.php',
        'icon' => 'fa-solid fa-users',
        'active' => true,
    ]);
    $assert($module['id'] === 1 && $screen['id'] === 2, 'os IDs devem ser crescentes e estaveis');
    $assert(count($menus->tree($project['id'])) === 1, 'a arvore deve possuir um modulo raiz');

    $copy = $menus->duplicate($project['id'], $module['id']);
    $assert($copy['id'] === 3, 'a copia deve receber um novo ID');
    $assert($menus->countByProject($project['id']) === 4, 'a subarvore deve ser duplicada');

    $publisher = new Publisher($projects, $menus);
    $result = $publisher->publishLocal($project);
    $assert(is_file($projectRoot.'/menu.bin'), 'o menu.bin deve ser publicado');
    $assert($result['build']['version'] === 1, 'a primeira publicacao deve ser a versao 1');

    $published = json_decode((string) file_get_contents($projectRoot.'/menu.bin'), true, 512, JSON_THROW_ON_ERROR);
    $assert($published['schema'] === 'gm-menu/v1', 'o contrato do arquivo deve ser gm-menu/v1');
    $assert(count($published['items']) === 4, 'todos os itens devem constar no arquivo');
    $checksum = 'sha256:'.hash('sha256', json_encode($published['items'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    $assert(hash_equals($published['checksum'], $checksum), 'o checksum deve validar o conteudo');

    echo 'OK - '.$assertions.' assercoes'.PHP_EOL;
} finally {
    $remove = static function (string $path) use (&$remove): void {
        if (is_dir($path)) {
            foreach (array_diff(scandir($path) ?: [], ['.', '..']) as $entry) {
                $remove($path.'/'.$entry);
            }
            rmdir($path);
        } elseif (is_file($path)) {
            unlink($path);
        }
    };
    $remove($temporary);
}
