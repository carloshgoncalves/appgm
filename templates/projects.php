<?php $projectRows = $viewData['projectRows']; ?>
<section class="section-heading"><div><p>Configuracao</p><h2>Todos os projetos</h2></div><a class="button primary" href="<?= gm_e(gm_url(['page' => 'project-form'])) ?>"><i data-lucide="plus"></i>Novo projeto</a></section>
<?php if ($projectRows === []): ?>
    <div class="empty-state"><i data-lucide="folder-plus"></i><h2>Nenhum projeto configurado</h2><p>Cadastre uma aplicacao para comecar a montar seu menu.</p></div>
<?php else: ?>
    <div class="project-grid">
        <?php foreach ($projectRows as $project): ?><?php require GM_ROOT.'/templates/project-card.php'; ?><?php endforeach; ?>
    </div>
<?php endif; ?>
