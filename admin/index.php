<?php

session_start();

if (!empty($_SESSION["usuario_id"])) {
    header("Location: dashboard.php");
    exit;
}

$_SESSION["csrf_token"] ??= bin2hex(random_bytes(32));

$erro = $_SESSION["erro_login"] ?? "";

unset($_SESSION["erro_login"]);

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Duarte Smart - Painel Administrativo</title>

    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="admin-tech.css?v=3">
</head>

<body class="login-body">

    <main class="login-container">

        <div class="login-logo">DS</div>

        <h1>Duarte Smart</h1>

        <p class="login-subtitulo">
            Painel Administrativo
        </p>

        <?php if ($erro !== ""): ?>

            <div class="mensagem-erro">
                <?= htmlspecialchars($erro, ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>

        <form action="login.php" method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

            <div class="campo">

                <label for="email">E-mail</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Digite seu e-mail"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="campo">

                <label for="senha">Senha</label>

                <input
                    type="password"
                    id="senha"
                    name="senha"
                    placeholder="Digite sua senha"
                    autocomplete="current-password"
                    required
                >

            </div>

            <button type="submit" class="btn-login">
                Entrar no sistema
            </button>

        </form>

        <p class="login-seguranca">
            Acesso restrito a usuários autorizados
        </p>

        <footer>
            &copy; <?= date("Y") ?> Duarte Smart
        </footer>

    </main>

</body>

</html>