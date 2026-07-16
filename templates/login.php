<?php use GM\Csrf; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acesso | GM - Gestao de Menus</title>
    <link rel="stylesheet" href="<?= gm_e(gm_asset('assets/app.css')) ?>">
    <script src="<?= gm_e(gm_asset('assets/lucide.min.js')) ?>" defer></script>
    <script src="<?= gm_e(gm_asset('assets/app.js')) ?>" defer></script>
</head>
<body class="login-page">
<main class="login-shell">
    <section class="login-brand">
        <span class="brand-mark large">GM</span>
        <p>Configuracao central</p>
        <h1>Gestao de Menus</h1>
        <span>Construa, versione e publique os menus dos seus projetos.</span>
    </section>
    <section class="login-panel">
        <header><p>Area restrita</p><h2>Entrar no sistema</h2></header>
        <?php foreach ($flashes as $flash): ?>
            <div class="alert <?= gm_e($flash['type']) ?>"><span><?= gm_e($flash['message']) ?></span></div>
        <?php endforeach; ?>
        <form method="post" class="stack-form">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="login">
            <label class="field"><span>Usuario</span><input name="username" value="<?= gm_e($old['username'] ?? '') ?>" autocomplete="username" required autofocus></label>
            <label class="field"><span>Senha</span><input type="password" name="password" autocomplete="current-password" required></label>
            <button class="button primary wide-button" type="submit"><i data-lucide="log-in"></i>Entrar</button>
        </form>
    </section>
</main>
</body>
</html>
