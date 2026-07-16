<?php $projectRows = $viewData['projectRows']; ?>
<section class="stats-grid">
    <article class="metric"><span class="metric-icon teal"><i data-lucide="folder-kanban"></i></span><div><small>Projetos</small><strong><?= count($projectRows) ?></strong></div></article>
    <article class="metric"><span class="metric-icon blue"><i data-lucide="list-tree"></i></span><div><small>Itens configurados</small><strong><?= array_sum(array_column($projectRows, 'menu_count')) ?></strong></div></article>
    <article class="metric"><span class="metric-icon amber"><i data-lucide="upload-cloud"></i></span><div><small>Publicados</small><strong><?= count(array_filter($projectRows, static fn (array $p): bool => !empty($p['last_local_publish']) || !empty($p['last_remote_publish']))) ?></strong></div></article>
</section>

<section class="section-heading"><div><p>Ambientes configurados</p><h2>Projetos recentes</h2></div><a class="button primary" href="<?= gm_e(gm_url(['page' => 'project-form'])) ?>"><i data-lucide="plus"></i>Cadastrar projeto</a></section>

<?php if ($projectRows === []): ?>
    <div class="empty-state"><i data-lucide="folder-plus"></i><h2>Nenhum projeto configurado</h2><p>Cadastre a raiz local e o destino remoto do primeiro projeto.</p></div>
<?php else: ?>
    <div class="project-grid">
        <?php foreach (array_slice($projectRows, 0, 6) as $project): ?>
            <?php require GM_ROOT.'/templates/project-card.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
