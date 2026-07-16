<?php

use GM\Csrf;

$project = $viewData['project'];
$values = $old ?: ($project ?? [
    'id' => '',
    'name' => '',
    'slug' => '',
    'description' => '',
    'local_directory' => '/home/carlos/dev/projetos/',
    'base_path' => '/',
    'remote_protocol' => 'ftp',
    'remote_host' => '',
    'remote_port' => 21,
    'remote_username' => '',
    'remote_directory' => '/',
    'remote_passive' => true,
    'active' => true,
]);
?>
<form class="form-panel" method="post" data-project-form>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="project_save">
    <input type="hidden" name="return_page" value="project-form">
    <input type="hidden" name="id" value="<?= gm_e($values['id'] ?? '') ?>">

    <header class="form-header"><div><p>Aplicacao consumidora</p><h2>Identificacao e destinos</h2></div><span class="form-status"><i data-lucide="shield-check"></i>Credenciais locais criptografadas</span></header>

    <fieldset>
        <legend>Projeto</legend>
        <div class="form-grid two">
            <label class="field"><span>Nome do projeto</span><input name="name" value="<?= gm_e($values['name'] ?? '') ?>" maxlength="120" required data-project-name></label>
            <label class="field"><span>Identificador</span><input name="slug" value="<?= gm_e($values['slug'] ?? '') ?>" maxlength="80" required data-project-slug></label>
            <label class="field wide"><span>Descricao</span><input name="description" value="<?= gm_e($values['description'] ?? '') ?>" maxlength="255"></label>
            <label class="field"><span>Diretorio local do projeto</span><input name="local_directory" value="<?= gm_e($values['local_directory'] ?? '') ?>" required><small>Raiz fisica onde o menu.bin sera gravado.</small></label>
            <label class="field"><span>Raiz web local</span><input name="base_path" value="<?= gm_e($values['base_path'] ?? '') ?>" placeholder="/apprpg" required><small>Endereco do projeto abaixo de localhost.</small></label>
        </div>
    </fieldset>

    <fieldset>
        <legend>Publicacao remota</legend>
        <div class="form-grid three">
            <label class="field"><span>Protocolo</span><select name="remote_protocol"><option value="ftp" <?= ($values['remote_protocol'] ?? '') === 'ftp' ? 'selected' : '' ?>>FTP</option><option value="ftps" <?= ($values['remote_protocol'] ?? '') === 'ftps' ? 'selected' : '' ?>>FTPS explicito</option></select></label>
            <label class="field"><span>Servidor</span><input name="remote_host" value="<?= gm_e($values['remote_host'] ?? '') ?>" placeholder="ftp.exemplo.com"></label>
            <label class="field"><span>Porta</span><input type="number" name="remote_port" value="<?= (int) ($values['remote_port'] ?? 21) ?>" min="1" max="65535"></label>
            <label class="field"><span>Usuario</span><input name="remote_username" value="<?= gm_e($values['remote_username'] ?? '') ?>" autocomplete="off"></label>
            <label class="field"><span>Senha</span><input type="password" name="remote_password" autocomplete="new-password" placeholder="<?= $project ? 'Deixe vazio para manter' : '' ?>"></label>
            <label class="field"><span>Diretorio remoto</span><input name="remote_directory" value="<?= gm_e($values['remote_directory'] ?? '') ?>" placeholder="/public_html/apprpg"></label>
            <label class="check-field"><input type="checkbox" name="remote_passive" value="1" <?= !empty($values['remote_passive']) ? 'checked' : '' ?>><span><strong>Modo passivo</strong><small>Recomendado para redes com firewall ou NAT.</small></span></label>
            <label class="check-field"><input type="checkbox" name="active" value="1" <?= !empty($values['active']) ? 'checked' : '' ?>><span><strong>Projeto ativo</strong><small>Disponivel para edicao e publicacao.</small></span></label>
        </div>
    </fieldset>

    <footer class="form-actions"><a class="button secondary" href="<?= gm_e(gm_url(['page' => 'projects'])) ?>">Cancelar</a><button class="button primary" type="submit"><i data-lucide="save"></i>Salvar projeto</button></footer>
</form>

<?php if ($project): ?>
    <div class="danger-zone">
        <div><h3>Operacoes do projeto</h3><p>O teste remoto nao envia arquivos. A exclusao remove somente a configuracao do GM.</p></div>
        <div class="inline-actions">
            <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="test_remote"><input type="hidden" name="return_page" value="project-form"><input type="hidden" name="project_id" value="<?= gm_e($project['id']) ?>"><button class="button secondary" type="submit"><i data-lucide="plug-zap"></i>Testar FTP</button></form>
            <form method="post" data-confirm="Excluir a configuracao deste projeto no GM?"><?= Csrf::field() ?><input type="hidden" name="action" value="project_delete"><input type="hidden" name="project_id" value="<?= gm_e($project['id']) ?>"><button class="button danger" type="submit"><i data-lucide="trash-2"></i>Excluir projeto</button></form>
        </div>
    </div>
<?php endif; ?>
