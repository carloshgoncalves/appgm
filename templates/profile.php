<?php use GM\Csrf; ?>
<form class="form-panel narrow" method="post">
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="profile_save">
    <input type="hidden" name="return_page" value="profile">
    <header><p>Acesso e seguranca</p><h2>Dados do administrador</h2></header>
    <div class="form-grid two">
        <label class="field wide"><span>Nome</span><input name="name" value="<?= gm_e($old['name'] ?? $user['name']) ?>" required></label>
        <label class="field wide"><span>Senha atual</span><input type="password" name="current_password" autocomplete="current-password" required></label>
        <label class="field"><span>Nova senha</span><input type="password" name="new_password" minlength="10" autocomplete="new-password"></label>
        <label class="field"><span>Confirmar nova senha</span><input type="password" name="new_password_confirmation" minlength="10" autocomplete="new-password"></label>
    </div>
    <footer class="form-actions"><button class="button primary" type="submit"><i data-lucide="save"></i>Salvar perfil</button></footer>
</form>
