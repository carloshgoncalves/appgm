<?php

declare(strict_types=1);

use GM\Auth;
use GM\Csrf;
use GM\MenuRepository;
use GM\ProjectRepository;
use GM\Publisher;

require dirname(__DIR__).'/src/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");

$projects = new ProjectRepository();
$menus = new MenuRepository();
$publisher = new Publisher($projects, $menus);
$page = (string) ($_GET['page'] ?? (Auth::check() ? 'dashboard' : 'login'));
$action = (string) ($_POST['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        Csrf::verify($_POST['csrf_token'] ?? null);

        if ($action === 'login') {
            if (!Auth::attempt((string) ($_POST['username'] ?? ''), (string) ($_POST['password'] ?? ''))) {
                throw new RuntimeException('Usuario ou senha invalidos. Aguarde um minuto apos cinco tentativas.');
            }
            gm_flash('success', 'Acesso realizado.');
            gm_redirect();
        }

        gm_require_auth();

        switch ($action) {
            case 'logout':
                Auth::logout();
                gm_redirect(['page' => 'login']);

            case 'profile_save':
                if ((string) ($_POST['new_password'] ?? '') !== (string) ($_POST['new_password_confirmation'] ?? '')) {
                    throw new RuntimeException('A confirmacao da nova senha nao confere.');
                }
                Auth::updateProfile(
                    (string) ($_POST['name'] ?? ''),
                    (string) ($_POST['current_password'] ?? ''),
                    (string) ($_POST['new_password'] ?? '')
                );
                gm_flash('success', 'Perfil atualizado.');
                gm_redirect(['page' => 'profile']);

            case 'project_save':
                $project = $projects->save($_POST);
                gm_flash('success', 'Projeto salvo.');
                gm_redirect(['page' => 'menu', 'project' => $project['id']]);

            case 'project_delete':
                $projects->delete((string) ($_POST['project_id'] ?? ''));
                gm_flash('success', 'Configuracao do projeto excluida. Os arquivos publicados nao foram removidos.');
                gm_redirect(['page' => 'projects']);

            case 'menu_save':
                $projectId = (string) ($_POST['project_id'] ?? '');
                $projects->require($projectId);
                $item = $menus->saveItem($projectId, $_POST);
                gm_flash('success', 'Item de menu salvo com ID '.$item['id'].'.');
                gm_redirect(['page' => 'menu', 'project' => $projectId, 'item' => $item['id']]);

            case 'menu_delete':
                $projectId = (string) ($_POST['project_id'] ?? '');
                $projects->require($projectId);
                $count = $menus->deleteItem($projectId, (int) ($_POST['item_id'] ?? 0));
                gm_flash('success', $count.' item(ns) removido(s). Os IDs nao serao reutilizados.');
                gm_redirect(['page' => 'menu', 'project' => $projectId]);

            case 'menu_move':
                $projectId = (string) ($_POST['project_id'] ?? '');
                $projects->require($projectId);
                $menus->move($projectId, (int) ($_POST['item_id'] ?? 0), (string) ($_POST['direction'] ?? ''));
                gm_redirect(['page' => 'menu', 'project' => $projectId, 'item' => (int) ($_POST['item_id'] ?? 0)]);

            case 'menu_duplicate':
                $projectId = (string) ($_POST['project_id'] ?? '');
                $projects->require($projectId);
                $copy = $menus->duplicate($projectId, (int) ($_POST['item_id'] ?? 0));
                gm_flash('success', 'Estrutura duplicada com novos IDs.');
                gm_redirect(['page' => 'menu', 'project' => $projectId, 'item' => $copy['id']]);

            case 'publish_local':
                $project = $projects->require((string) ($_POST['project_id'] ?? ''));
                $result = $publisher->publishLocal($project);
                gm_flash('success', 'menu.bin publicado em '.$result['target'].' (versao '.$result['build']['version'].').');
                gm_redirect(['page' => 'menu', 'project' => $project['id']]);

            case 'test_remote':
                $project = $projects->require((string) ($_POST['project_id'] ?? ''));
                $directory = $publisher->testRemote($project);
                gm_flash('success', 'Conexao remota validada em '.$directory.'.');
                gm_redirect(['page' => 'project-form', 'id' => $project['id']]);

            case 'publish_remote':
                $project = $projects->require((string) ($_POST['project_id'] ?? ''));
                $result = $publisher->publishRemote($project);
                gm_flash('success', 'menu.bin enviado para '.$result['target'].' (versao '.$result['build']['version'].').');
                gm_redirect(['page' => 'menu', 'project' => $project['id']]);

            default:
                throw new RuntimeException('Acao nao reconhecida.');
        }
    } catch (Throwable $exception) {
        gm_old($_POST);
        gm_flash('error', $exception->getMessage());
        $fallback = ['page' => (string) ($_POST['return_page'] ?? (Auth::check() ? 'dashboard' : 'login'))];
        if (!empty($_POST['project_id'])) {
            $fallback['project'] = (string) $_POST['project_id'];
        }
        if (!empty($_POST['id']) && $fallback['page'] === 'menu') {
            $fallback['item'] = (int) $_POST['id'];
        }
        if (!empty($_POST['id']) && $fallback['page'] === 'project-form') {
            $fallback['id'] = (string) $_POST['id'];
        }
        gm_redirect($fallback);
    }
}

if ($page === 'login') {
    if (Auth::check()) {
        gm_redirect();
    }
    gm_render('login', ['flashes' => gm_take_flashes(), 'old' => gm_take_old()]);
    exit;
}

gm_require_auth();
$common = [
    'user' => Auth::user(),
    'projects' => $projects->all(),
    'flashes' => gm_take_flashes(),
    'old' => gm_take_old(),
];

try {
    switch ($page) {
        case 'dashboard':
        case 'projects':
            $projectRows = array_map(static function (array $project) use ($menus): array {
                $project['menu_count'] = $menus->countByProject((string) $project['id']);

                return $project;
            }, $projects->all());
            gm_render('layout', $common + [
                'view' => $page,
                'pageTitle' => $page === 'dashboard' ? 'Visao geral' : 'Projetos',
                'viewData' => ['projectRows' => $projectRows],
            ]);
            break;

        case 'project-form':
            $project = !empty($_GET['id']) ? $projects->require((string) $_GET['id']) : null;
            gm_render('layout', $common + [
                'view' => 'project-form',
                'pageTitle' => $project ? 'Editar projeto' : 'Novo projeto',
                'viewData' => ['project' => $project],
            ]);
            break;

        case 'menu':
            $project = $projects->require((string) ($_GET['project'] ?? ''));
            $selected = !empty($_GET['item']) ? $menus->find((string) $project['id'], (int) $_GET['item']) : null;
            $newParent = isset($_GET['parent']) && $_GET['parent'] !== '' ? (int) $_GET['parent'] : null;
            gm_render('layout', $common + [
                'view' => 'menu-builder',
                'pageTitle' => 'Menu de '.$project['name'],
                'activeProject' => $project,
                'viewData' => [
                    'project' => $project,
                    'tree' => $menus->tree((string) $project['id']),
                    'allItems' => $menus->items((string) $project['id']),
                    'selected' => $selected,
                    'newParent' => $newParent,
                    'diagnostics' => $menus->diagnostics((string) $project['id']),
                    'preview' => $publisher->preview($project),
                    'history' => $publisher->history((string) $project['id']),
                ],
            ]);
            break;

        case 'download':
            $project = $projects->require((string) ($_GET['project'] ?? ''));
            $build = $publisher->preview($project);
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="menu.bin"');
            echo json_encode($build, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
            break;

        case 'profile':
            gm_render('layout', $common + [
                'view' => 'profile',
                'pageTitle' => 'Meu perfil',
                'viewData' => [],
            ]);
            break;

        default:
            http_response_code(404);
            gm_render('layout', $common + [
                'view' => 'not-found',
                'pageTitle' => 'Pagina nao encontrada',
                'viewData' => [],
            ]);
    }
} catch (Throwable $exception) {
    http_response_code(404);
    gm_render('layout', $common + [
        'view' => 'error',
        'pageTitle' => 'Nao foi possivel abrir a pagina',
        'viewData' => ['message' => $exception->getMessage()],
    ]);
}
