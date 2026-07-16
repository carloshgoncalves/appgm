<?php

declare(strict_types=1);

use GM\MenuRepository;
use GM\ProjectRepository;
use GM\Publisher;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__).'/src/bootstrap.php';

$slug = $argv[1] ?? 'apprpg';
$projects = new ProjectRepository();
$project = null;
foreach ($projects->all() as $candidate) {
    if ($candidate['slug'] === $slug) {
        $project = $candidate;
        break;
    }
}
if ($project === null) {
    throw new RuntimeException('Projeto nao encontrado: '.$slug);
}

$directory = (new Publisher($projects, new MenuRepository()))->testRemote($project);
echo 'Conexao validada: '.$project['remote_protocol'].'://'.$project['remote_host'].':'.$project['remote_port'].$directory.PHP_EOL;
