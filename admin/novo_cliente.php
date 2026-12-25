
<?php

// ==========================================
// DUARTE SMART
// Cadastro de novos clientes
// ==========================================

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../conexao.php";

$erro = "";

$nome = "";
$telefone = "";
$email = "";

// Proteção CSRF
if (empty($_SESSION["csrf_cliente"])) {
    $_SESSION["csrf_cliente"] = bin2hex(random_bytes(32));
}

// Processar cadastro
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = trim($_POST["nome"] ?? "");
    $telefone = trim($_POST["telefone"] ?? "");
    $email = trim($_POST["email"] ?? "");

    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token) ||
        !hash_equals($_SESSION["csrf_cliente"], $token)) {

        $erro = "Solicitação inválida. Atualize a página.";

    } elseif ($nome === "") {

        $erro = "Informe o nome completo do cliente.";

    } elseif (mb_strlen($nome) > 150) {

        $erro = "O nome deve ter até 150 caracteres.";

    } elseif (mb_strlen($telefone) > 20) {

        $erro = "Informe um telefone válido.";

    } elseif ($telefone !== "" &&
        !preg_match('/^\+?[0-9 ()-]+$/', $telefone)) {

        $erro = "Informe um telefone válido.";

    } elseif ($telefone !== "" &&
        !in_array(strlen(preg_replace('/\D/', '', $telefone)),
        [10, 11, 12, 13], true)) {

        $erro = "Informe o telefone com DDD.";

    } elseif ($email !== "" &&
        (mb_strlen($email) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL))) {

        $erro = "Informe um e-mail válido.";

    } else {

        try {

            $sql = "INSERT INTO clientes
                    (nome, telefone, email)
                    VALUES
                    (:nome, :telefone, :email)";

            $stmt = $conexao->prepare($sql);

            $stmt->execute([

                ":nome" => $nome,

                ":telefone" => $telefone !== ""
                    ? $telefone : null,

                ":email" => $email !== ""
                    ? $email : null

            ]);

            unset($_SESSION["csrf_cliente"]);

            header("Location: clientes.php");

            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $erro = "Não foi possível cadastrar o cliente.";

        }
    }
}

function escapar($valor) {

    return htmlspecialchars(
        $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Duarte Smart - Novo Cliente</title>

    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="admin-tech.css">
    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef3f7;
            font-family: Arial, sans-serif;
            color: #1e293b;
        }

        .cadastro-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
        }

        .cadastro-topo {
            background: linear-gradient(
                135deg, #095c54, #10877d
            );
            color: white;
            padding: 35px;
            border-radius: 18px;
            margin-bottom: 30px;
        }

        .cadastro-topo h1 {
            margin: 0 0 12px;
            color: white;
        }

        .cadastro-topo p {
            margin: 0;
        }

        .cadastro-card {
            background: white;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 5px 20px rgba(0,0,0,.06);
        }

        .cadastro-card h2 {
            color: #095c54;
            margin-top: 0;
        }

        .cadastro-descricao {
            color: #64748b;
            margin-bottom: 30px;
        }

        .campo-cliente {
            margin-bottom: 22px;
        }

        .campo-cliente label {
            display: block;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .campo-cliente input {
            width: 100%;
            padding: 16px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #f5f7f9;
            font-size: 16px;
            outline: none;
        }

        .campo-cliente input:focus {
            border-color: #10877d;
            box-shadow: 0 0 0 3px rgba(16,135,125,.12);
        }

        .cadastro-acoes {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 30px;
        }

        .btn-salvar-cliente {
            background: #10877d;
            color: white;
            padding: 16px 28px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-salvar-cliente:hover {
            background: #095c54;
        }

        .btn-cancelar-cliente {
            background: #e2e8f0;
            color: #334155;
            padding: 16px 28px;
            border-radius: 10px;
            font-weight: bold;
            text-decoration: none;
            text-align: center;
        }

        .cadastro-erro {
            background: #fee2e2;
            color: #b91c1c;
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .cadastro-rodape {
            text-align: center;
            color: #64748b;
            margin-top: 30px;
            font-size: 14px;
        }

        @media (max-width: 600px) {

            .cadastro-container {
                margin: 10px auto;
                padding: 15px;
            }

            .cadastro-card,
            .cadastro-topo {
                padding: 22px;
            }

            .cadastro-acoes {
                flex-direction: column;
            }

        }

    </style>
    <link rel="stylesheet" href="admin-tech.css?v=3">
</head>

<body class="dashboard-body cadastro-body">

    <main class="cadastro-container">

        <section class="cadastro-topo">

            <h1>Novo cliente</h1>

            <p>
                Cadastre um novo cliente na Duarte Smart.
            </p>

        </section>

        <section class="cadastro-card">

            <h2>Dados do cliente</h2>

            <p class="cadastro-descricao">
                Preencha as informações abaixo.
            </p>

            <?php if ($erro !== ""): ?>

                <div class="cadastro-erro">

                    <?= escapar($erro) ?>

                </div>

            <?php endif; ?>

            <form method="POST"
                  action="novo_cliente.php">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escapar($_SESSION["csrf_cliente"]) ?>">

                <div class="campo-cliente">

                    <label for="nome">
                        Nome completo *
                    </label>

                    <input type="text"
                           id="nome"
                           name="nome"
                           maxlength="150"
                           placeholder="Digite o nome completo"
                           value="<?= escapar($nome) ?>"
                           required>

                </div>

                <div class="campo-cliente">

                    <label for="telefone">
                        Telefone / WhatsApp
                    </label>

                    <input type="tel"
                           id="telefone"
                           name="telefone"
                           maxlength="20"
                           placeholder="(21) 99999-9999"
                           value="<?= escapar($telefone) ?>">

                </div>

                <div class="campo-cliente">

                    <label for="email">
                        E-mail
                    </label>

                    <input type="email"
                           id="email"
                           name="email"
                           maxlength="150"
                           placeholder="Digite o e-mail do cliente"
                           value="<?= escapar($email) ?>">

                </div>

                <div class="cadastro-acoes">

                    <button type="submit"
                            class="btn-salvar-cliente">

                        Salvar cliente

                    </button>

                    <a href="clientes.php"
                       class="btn-cancelar-cliente">

                        Cancelar

                    </a>

                </div>

            </form>

        </section>

        <footer class="cadastro-rodape">

            © 2026 Duarte Smart - Sistema de Gerenciamento

        </footer>

    </main>

</body>

</html>
