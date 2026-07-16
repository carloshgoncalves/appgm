<article class="project-card">
    <header><span class="project-icon"><i data-lucide="folder-code"></i></span><span class="status-dot <?= !empty($project['active']) ? 'active' : '' ?>" title="<?= !empty($project['active']) ? 'Ativo' : 'Inativo' ?>"></span></header>
    <div><p><?= gm_e($project['base_path']) ?></p><h3><?= gm_e($project['name']) ?></h3><span><?= gm_e($project['description'] ?: 'Sem descricao') ?></span></div>
    <dl><div><dt>Itens</dt><dd><?= (int) $project['menu_count'] ?></dd></div><div><dt>Ultima publicacao</dt><dd><?= gm_e($project['last_local_publish'] ? date('d/m H:i', strtotime($project['last_local_publish'])) : 'Pendente') ?></dd></div></dl>
    <footer><a class="button primary" href="<?= gm_e(gm_url(['page' => 'menu', 'project' => $project['id']])) ?>"><i data-lucide="list-tree"></i>Abrir menu</a><a class="icon-button" href="<?= gm_e(gm_url(['page' => 'project-form', 'id' => $project['id']])) ?>" title="Editar projeto"><i data-lucide="settings-2"></i></a></footer>
</article>
