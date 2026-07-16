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

$result = (new Publisher($projects, new MenuRepository()))->publishLocal($project);
echo 'Publicado: '.$result['target'].PHP_EOL;
echo 'Versao: '.$result['build']['version'].PHP_EOL;
echo 'Itens: '.count($result['build']['items']).PHP_EOL;
echo 'Checksum: '.$result['build']['checksum'].PHP_EOL;
