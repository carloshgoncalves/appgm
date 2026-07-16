<?php

use GM\Csrf;

$viewData = is_array($viewData ?? null) ? $viewData : [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= gm_e($pageTitle) ?> | GM</title>
    <link rel="stylesheet" href="<?= gm_e(gm_asset('assets/app.css')) ?>">
    <script src="<?= gm_e(gm_asset('assets/lucide.min.js')) ?>" defer></script>
    <script src="<?= gm_e(gm_asset('assets/app.js')) ?>" defer></script>
</head>
<body>
<div class="app-shell" data-app-shell>
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= gm_e(gm_url()) ?>">
            <span class="brand-mark">GM</span>
            <span><strong>Gestao de Menus</strong><small>Configuracao central</small></span>
        </a>

        <nav class="main-nav" aria-label="Navegacao principal">
            <a href="<?= gm_e(gm_url()) ?>" class="<?= ($view ?? '') === 'dashboard' ? 'active' : '' ?>"><i data-lucide="layout-dashboard"></i><span>Visao geral</span></a>
            <a href="<?= gm_e(gm_url(['page' => 'projects'])) ?>" class="<?= in_array(($view ?? ''), ['projects', 'project-form'], true) ? 'active' : '' ?>"><i data-lucide="folder-kanban"></i><span>Projetos</span></a>
            <?php if (!empty($activeProject)): ?>
                <span class="nav-label">Projeto atual</span>
                <a href="<?= gm_e(gm_url(['page' => 'menu', 'project' => $activeProject['id']])) ?>" class="active"><i data-lucide="list-tree"></i><span><?= gm_e($activeProject['name']) ?></span></a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-user">
            <span class="avatar"><?= gm_e(mb_strtoupper(mb_substr((string) $user['name'], 0, 1))) ?></span>
            <a href="<?= gm_e(gm_url(['page' => 'profile'])) ?>"><strong><?= gm_e($user['name']) ?></strong><small><?= gm_e($user['username']) ?></small></a>
            <form method="post">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="logout">
                <button class="icon-button inverse" type="submit" title="Sair"><i data-lucide="log-out"></i></button>
            </form>
        </div>
    </aside>
    <button class="sidebar-overlay" data-sidebar-close type="button" aria-label="Fechar menu"></button>

    <main class="app-main">
        <header class="topbar">
            <button class="icon-button mobile-menu" data-sidebar-open type="button" title="Abrir menu"><i data-lucide="menu"></i></button>
            <div class="page-heading"><p>GM - Gestao de Menus</p><h1><?= gm_e($pageTitle) ?></h1></div>
            <div class="topbar-actions">
                <?php if (($view ?? '') !== 'project-form'): ?>
                    <a class="button secondary" href="<?= gm_e(gm_url(['page' => 'project-form'])) ?>" title="Novo projeto"><i data-lucide="folder-plus"></i>Novo projeto</a>
                <?php endif; ?>
            </div>
        </header>

        <div class="page-content">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert <?= gm_e($flash['type']) ?>"><i data-lucide="<?= $flash['type'] === 'success' ? 'circle-check' : 'circle-alert' ?>"></i><span><?= gm_e($flash['message']) ?></span></div>
            <?php endforeach; ?>
            <?php require GM_ROOT.'/templates/'.$view.'.php'; ?>
        </div>
    </main>
</div>
</body>
</html>
