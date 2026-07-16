<?php

use GM\Csrf;

$project = $viewData['project'];
$tree = $viewData['tree'];
$allItems = $viewData['allItems'];
$selected = $viewData['selected'];
$newParent = $viewData['newParent'];
$diagnostics = $viewData['diagnostics'];
$preview = $viewData['preview'];
$history = $viewData['history'];
$levelLabels = ['module' => 'Modulo', 'menu' => 'Menu', 'group' => 'Grupo', 'submenu' => 'Submenu'];
$depths = ['module' => 1, 'menu' => 2, 'group' => 3, 'submenu' => 4];

$flatten = function (array $nodes, int $depth = 0) use (&$flatten): array {
    $result = [];
    foreach ($nodes as $node) {
        $copy = $node;
        unset($copy['children']);
        $copy['depth'] = $depth;
        $result[] = $copy;
        $result = array_merge($result, $flatten($node['children'] ?? [], $depth + 1));
    }

    return $result;
};
$flatTree = $flatten($tree);

$treeBranch = function (array $nodes) use (&$treeBranch, $project, $selected, $levelLabels): void {
    foreach ($nodes as $node) {
        $active = $selected && (int) $selected['id'] === (int) $node['id'];
        ?>
        <li data-menu-node data-menu-name="<?= gm_e(mb_strtolower($node['name'].' '.$node['route'].' '.$node['id'])) ?>">
            <div class="tree-row <?= $active ? 'selected' : '' ?> <?= $node['status'] !== 'active' ? 'inactive' : '' ?>">
                <a class="tree-main" href="<?= gm_e(gm_url(['page' => 'menu', 'project' => $project['id'], 'item' => $node['id']])) ?>">
                    <i data-lucide="<?= $node['type'] === 'screen' ? 'monitor' : 'folder' ?>"></i>
                    <span><strong><?= gm_e($node['name']) ?></strong><small>#<?= (int) $node['id'] ?> · <?= gm_e($levelLabels[$node['level']] ?? $node['level']) ?></small></span>
                </a>
                <div class="tree-controls">
                    <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="menu_move"><input type="hidden" name="return_page" value="menu"><input type="hidden" name="project_id" value="<?= gm_e($project['id']) ?>"><input type="hidden" name="item_id" value="<?= (int) $node['id'] ?>"><input type="hidden" name="direction" value="up"><button type="submit" title="Mover para cima"><i data-lucide="chevron-up"></i></button></form>
                    <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="menu_move"><input type="hidden" name="return_page" value="menu"><input type="hidden" name="project_id" value="<?= gm_e($project['id']) ?>"><input type="hidden" name="item_id" value="<?= (int) $node['id'] ?>"><input type="hidden" name="direction" value="down"><button type="submit" title="Mover para baixo"><i data-lucide="chevron-down"></i></button></form>
                </div>
            </div>
            <?php if (!empty($node['children'])): ?><ul><?= $treeBranch($node['children']) ?></ul><?php endif; ?>
        </li>
        <?php
    }
};

$values = $old ?: ($selected ?? [
    'id' => '',
    'parent_id' => $newParent,
    'name' => '',
    'description' => '',
    'route' => '',
    'icon' => 'fa-solid fa-circle',
    'order' => '',
    'status' => 'active',
    'type' => 'separator',
]);
$selectedDepth = $selected ? ($depths[$selected['level']] ?? 1) : 0;
?>

<div class="project-context">
    <div><span class="project-icon small"><i data-lucide="folder-code"></i></span><span><small><?= gm_e($project['base_path']) ?></small><strong><?= gm_e($project['local_directory']) ?></strong></span></div>
    <div class="inline-actions">
        <a class="button secondary" href="<?= gm_e(gm_url(['page' => 'project-form', 'id' => $project['id']])) ?>"><i data-lucide="settings-2"></i>Configurar</a>
        <a class="button secondary" href="<?= gm_e(gm_url(['page' => 'download', 'project' => $project['id']])) ?>"><i data-lucide="download"></i>Baixar</a>
    </div>
</div>

<section class="publish-bar">
    <div><p>Arquivo de distribuicao</p><h2>menu.bin <span>v<?= (int) $preview['version'] ?></span></h2><small><?= count($preview['items']) ?> itens · <?= gm_e(substr($preview['checksum'], 0, 22)) ?>...</small></div>
    <div class="inline-actions">
        <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="publish_local"><input type="hidden" name="return_page" value="menu"><input type="hidden" name="project_id" value="<?= gm_e($project['id']) ?>"><button class="button primary" type="submit"><i data-lucide="hard-drive-upload"></i>Publicar local</button></form>
        <form method="post" data-confirm="Enviar a versao atual do menu.bin para o FTP configurado?"><?= Csrf::field() ?><input type="hidden" name="action" value="publish_remote"><input type="hidden" name="return_page" value="menu"><input type="hidden" name="project_id" value="<?= gm_e($project['id']) ?>"><button class="button secondary" type="submit"><i data-lucide="cloud-upload"></i>Publicar FTP</button></form>
    </div>
</section>

<div class="builder-grid">
    <section class="tree-panel">
        <header><div><p>Estrutura</p><h2>Arvore do menu</h2></div><a class="icon-button primary" href="<?= gm_e(gm_url(['page' => 'menu', 'project' => $project['id'], 'parent' => ''])) ?>" title="Novo modulo"><i data-lucide="plus"></i></a></header>
        <label class="tree-search"><i data-lucide="search"></i><input type="search" placeholder="Filtrar por nome, rota ou ID" data-menu-search></label>
        <?php if ($tree === []): ?>
            <div class="tree-empty"><i data-lucide="list-plus"></i><p>Comece criando um modulo.</p></div>
        <?php else: ?>
            <ul class="menu-tree" data-menu-tree><?= $treeBranch($tree) ?></ul>
        <?php endif; ?>
    </section>

    <section class="editor-panel">
        <header>
            <div><p><?= $selected ? 'Item #'.(int) $selected['id'] : 'Novo item' ?></p><h2><?= $selected ? gm_e($selected['name']) : ($newParent ? 'Adicionar nivel filho' : 'Adicionar modulo') ?></h2></div>
            <?php if ($selected && $selectedDepth < 4): ?><a class="button secondary compact" href="<?= gm_e(gm_url(['page' => 'menu', 'project' => $project['id'], 'parent' => $selected['id']])) ?>"><i data-lucide="corner-down-right"></i>Adicionar filho</a><?php endif; ?>
        </header>

        <form method="post" class="editor-form">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="menu_save">
            <input type="hidden" name="return_page" value="menu">
            <input type="hidden" name="project_id" value="<?= gm_e($project['id']) ?>">
            <input type="hidden" name="id" value="<?= gm_e($values['id'] ?? '') ?>">
            <div class="form-grid two">
                <label class="field wide"><span>Nome</span><input name="name" value="<?= gm_e($values['name'] ?? '') ?>" maxlength="120" required></label>
                <label class="field"><span>Item pai</span><select name="parent_id"><option value="">Nenhum · Modulo</option><?php foreach ($flatTree as $option): ?><option value="<?= (int) $option['id'] ?>" <?= (string) ($values['parent_id'] ?? '') === (string) $option['id'] ? 'selected' : '' ?>><?= str_repeat('— ', (int) $option['depth']) ?><?= gm_e($option['name']) ?> (#<?= (int) $option['id'] ?>)</option><?php endforeach; ?></select></label>
                <label class="field"><span>Tipo</span><select name="type"><option value="separator" <?= ($values['type'] ?? '') === 'separator' ? 'selected' : '' ?>>Separador</option><option value="screen" <?= ($values['type'] ?? '') === 'screen' ? 'selected' : '' ?>>Tela / rota</option></select></label>
                <label class="field wide"><span>Descricao</span><input name="description" value="<?= gm_e($values['description'] ?? '') ?>" maxlength="255"></label>
                <label class="field wide"><span>Rota</span><input name="route" value="<?= gm_e($values['route'] ?? '') ?>" maxlength="500" placeholder="../telas/cadExemplo/cadExemplo.php"><small>Obrigatoria para itens do tipo tela.</small></label>
                <label class="field"><span>Classe do icone</span><input name="icon" value="<?= gm_e($values['icon'] ?? '') ?>" maxlength="100" placeholder="fa-solid fa-table"></label>
                <label class="field"><span>Ordem</span><input type="number" name="order" value="<?= gm_e($values['order'] ?? '') ?>" min="0"><small>Os botoes da arvore tambem ajustam a ordem.</small></label>
                <label class="check-field wide"><input type="checkbox" name="active" value="1" <?= ($values['status'] ?? 'active') === 'active' ? 'checked' : '' ?>><span><strong>Item ativo</strong><small>Itens inativos permanecem no arquivo para preservar o ID.</small></span></label>
            </div>
            <footer class="form-actions"><button class="button primary" type="submit"><i data-lucide="save"></i>Salvar item</button></footer>
        </form>

        <?php if ($selected): ?>
            <div class="editor-secondary-actions">
                <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="menu_duplicate"><input type="hidden" name="return_page" value="menu"><input type="hidden" name="project_id" value="<?= gm_e($project['id']) ?>"><input type="hidden" name="item_id" value="<?= (int) $selected['id'] ?>"><button class="button secondary" type="submit"><i data-lucide="copy-plus"></i>Duplicar estrutura</button></form>
                <form method="post" data-confirm="Excluir este item e todos os descendentes? Os IDs nao serao reutilizados."><?= Csrf::field() ?><input type="hidden" name="action" value="menu_delete"><input type="hidden" name="return_page" value="menu"><input type="hidden" name="project_id" value="<?= gm_e($project['id']) ?>"><input type="hidden" name="item_id" value="<?= (int) $selected['id'] ?>"><button class="button danger" type="submit"><i data-lucide="trash-2"></i>Excluir estrutura</button></form>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="inspection-panel">
    <header><div><p>Controle de qualidade</p><h2>Validacao e versoes</h2></div><div class="segmented" data-tabs><button class="active" type="button" data-tab="diagnostics">Diagnostico</button><button type="button" data-tab="json">JSON</button><button type="button" data-tab="history">Historico</button></div></header>
    <div data-tab-panel="diagnostics" class="tab-panel active">
        <div class="diagnostic-list"><?php foreach ($diagnostics as $diagnostic): ?><div class="diagnostic <?= gm_e($diagnostic['type']) ?>"><i data-lucide="<?= $diagnostic['type'] === 'success' ? 'circle-check' : 'circle-alert' ?>"></i><span><?= gm_e($diagnostic['message']) ?></span></div><?php endforeach; ?></div>
    </div>
    <div data-tab-panel="json" class="tab-panel"><pre class="json-preview"><?= gm_e(json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre></div>
    <div data-tab-panel="history" class="tab-panel">
        <?php if ($history === []): ?><div class="mini-empty">Nenhuma versao publicada.</div><?php else: ?><div class="history-list"><?php foreach ($history as $entry): ?><div><span class="version-badge">v<?= (int) $entry['version'] ?></span><strong><?= gm_e(date('d/m/Y H:i:s', strtotime((string) $entry['generated_at']))) ?></strong><small><?= gm_e($entry['filename']) ?> · <?= number_format($entry['size'] / 1024, 1, ',', '.') ?> KB</small></div><?php endforeach; ?></div><?php endif; ?>
    </div>
</section>
