
<?php

// ==========================================
// DUARTE SMART TECHNOLOGY
// Cadastro de novos serviços
// ==========================================

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../conexao.php";

function escapar($valor) {

    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

$erro = "";
$sucesso = "";

$nome = "";
$categoria = "";
$descricao = "";
$valor = "";
$ativo = 1;

// Token de segurança
$_SESSION["csrf_token"] ??= bin2hex(random_bytes(32));

// Processar cadastro
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    $nome = trim((string) ($_POST["nome"] ?? ""));
    $categoria = trim((string) ($_POST["categoria"] ?? ""));
    $descricao = trim((string) ($_POST["descricao"] ?? ""));
    $valor = trim((string) ($_POST["valor"] ?? ""));
    $ativo = (int) ($_POST["ativo"] ?? 1);

    $valorNormalizado = str_replace(",", ".", $valor);

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {

        $erro = "Solicitação inválida. Tente novamente.";

    } elseif (
        $nome === "" ||
        mb_strlen($nome) > 150 ||
        $categoria === "" ||
        mb_strlen($categoria) > 100
    ) {

        $erro = "Informe um nome e uma categoria válidos.";

    } elseif (
        !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $valorNormalizado) ||
        (float) $valorNormalizado <= 0
    ) {

        $erro = "Informe um valor válido para o serviço.";

    } elseif (!in_array($ativo, [0, 1], true)) {

        $erro = "Status inválido.";

    } elseif (mb_strlen($descricao) > 5000) {

        $erro = "A descrição ultrapassa o limite permitido.";

    } else {

        try {

            // Verificar serviço duplicado
            $consulta = $conexao->prepare(
                "SELECT id
                 FROM servicos
                 WHERE nome = :nome
                 LIMIT 1"
            );

            $consulta->execute([
                "nome" => $nome
            ]);

            if ($consulta->fetch()) {

                $erro = "Já existe um serviço com esse nome.";

            } else {

                // Cadastrar serviço
                $inserir = $conexao->prepare(
                    "INSERT INTO servicos
                    (
                        nome,
                        categoria,
                        descricao,
                        valor,
                        ativo
                    )
                    VALUES
                    (
                        :nome,
                        :categoria,
                        :descricao,
                        :valor,
                        :ativo
                    )"
                );

                $inserir->execute([
                    "nome" => $nome,
                    "categoria" => $categoria,
                    "descricao" => $descricao,
                    "valor" => $valorNormalizado,
                    "ativo" => $ativo
                ]);

                $_SESSION["servico_cadastrado"] = true;

                header("Location: novo_servico.php");
                exit;
            }

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $erro = "Não foi possível cadastrar o serviço.";
        }
    }
}

if (!empty($_SESSION["servico_cadastrado"])) {

    $sucesso = "Serviço cadastrado com sucesso!";

    unset($_SESSION["servico_cadastrado"]);
}

// Consultar categorias existentes
$categorias = [];

try {

    $categorias = $conexao->query(
        "SELECT DISTINCT categoria
         FROM servicos
         ORDER BY categoria ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

} catch (Throwable $e) {

    error_log($e->getMessage());
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Duarte Smart - Novo Serviço</title>

    <link rel="stylesheet" href="admin.css">

    <link rel="stylesheet" href="admin-tech.css">

    <style>

        .servico-container {
            width: 100%;
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .servico-topo {
            background: linear-gradient(
                135deg, #15366b, #5933a5
            );
            border: 1px solid #405f9b;
            border-radius: 18px;
            padding: 35px;
            margin-bottom: 30px;
            color: #ffffff;
        }

        .servico-topo h1 {
            font-size: 32px;
            margin-bottom: 12px;
        }

        .servico-card {
            background: linear-gradient(
                135deg, #17253b, #111a2b
            );
            border: 1px solid #304664;
            border-radius: 18px;
            padding: 35px;
        }

        .servico-card h2 {
            color: #7dd3fc;
            margin-bottom: 8px;
        }

        .servico-subtitulo {
            color: #a9bdd7;
            margin-bottom: 30px;
        }

        .servico-campo {
            margin-bottom: 22px;
        }

        .servico-campo label {
            display: block;
            color: #e2e8f0;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .servico-campo input,
        .servico-campo select,
        .servico-campo textarea {
            width: 100%;
            padding: 15px;
            background: #0d1728;
            border: 1px solid #385171;
            border-radius: 10px;
            color: #ffffff;
            font-size: 16px;
            outline: none;
        }

        .servico-campo input:focus,
        .servico-campo select:focus,
        .servico-campo textarea:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 12px rgba(56,189,248,.15);
        }

        .servico-campo textarea {
            min-height: 120px;
            resize: vertical;
        }

        .servico-campo input::placeholder,
        .servico-campo textarea::placeholder {
            color: #94acc9;
        }

        .servico-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .servico-acoes {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn-salvar-servico {
            background: linear-gradient(
                135deg, #2563eb, #7c3aed
            );
            color: white;
            border: none;
            border-radius: 10px;
            padding: 16px 30px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-voltar-servico {
            background: #26354d;
            color: #ffffff;
            border: 1px solid #405572;
            border-radius: 10px;
            padding: 16px 30px;
            text-decoration: none;
            text-align: center;
            font-weight: bold;
        }

        .btn-salvar-servico:hover,
        .btn-voltar-servico:hover {
            filter: brightness(1.15);
        }

        .servico-sucesso {
            padding: 16px;
            margin-bottom: 25px;
            border: 1px solid #10b981;
            border-radius: 10px;
            background: rgba(16,185,129,.12);
            color: #6ee7b7;
        }

        .servico-erro {
            padding: 16px;
            margin-bottom: 25px;
            border: 1px solid #ef4444;
            border-radius: 10px;
            background: rgba(239,68,68,.12);
            color: #fca5a5;
        }

        @media (max-width: 600px) {

            .servico-container {
                margin: 10px auto;
                padding: 15px;
            }

            .servico-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .servico-acoes {
                flex-direction: column;
            }

            .servico-card,
            .servico-topo {
                padding: 22px;
            }
        }

    </style>

</head>

<body class="dashboard-body cadastro-body">

    <main class="servico-container">

        <section class="servico-topo">

            <h1>⚙️ Novo serviço</h1>

            <p>
                Cadastre um novo serviço na Duarte Smart.
            </p>

        </section>

        <section class="servico-card">

            <h2>Dados do serviço</h2>

            <p class="servico-subtitulo">
                Preencha as informações abaixo.
            </p>

            <?php if ($erro !== ""): ?>

                <div class="servico-erro">
                    <?= escapar($erro) ?>
                </div>

            <?php endif; ?>

            <?php if ($sucesso !== ""): ?>

                <div class="servico-sucesso">
                    <?= escapar($sucesso) ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escapar($_SESSION["csrf_token"]) ?>"
                >

                <div class="servico-campo">

                    <label for="nome">
                        Nome do serviço *
                    </label>

                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        maxlength="150"
                        placeholder="Ex.: Manutenção de notebook"
                        value="<?= escapar($nome) ?>"
                        required
                    >

                </div>

                <div class="servico-campo">

                    <label for="categoria">
                        Categoria *
                    </label>

                    <input
                        type="text"
                        id="categoria"
                        name="categoria"
                        list="categorias"
                        maxlength="100"
                        placeholder="Selecione ou digite uma categoria"
                        value="<?= escapar($categoria) ?>"
                        required
                    >

                    <datalist id="categorias">

                        <?php foreach ($categorias as $item): ?>

                            <option value="<?= escapar($item) ?>">

                        <?php endforeach; ?>

                    </datalist>

                </div>

                <div class="servico-campo">

                    <label for="descricao">
                        Descrição do serviço
                    </label>

                    <textarea
                        id="descricao"
                        name="descricao"
                        maxlength="5000"
                        placeholder="Descreva os detalhes do serviço..."
                    ><?= escapar($descricao) ?></textarea>

                </div>

                <div class="servico-grid">

                    <div class="servico-campo">

                        <label for="valor">
                            Valor unitário (R$) *
                        </label>

                        <input
                            type="text"
                            id="valor"
                            name="valor"
                            inputmode="decimal"
                            placeholder="Ex.: 150,00"
                            value="<?= escapar($valor) ?>"
                            required
                        >

                    </div>

                    <div class="servico-campo">

                        <label for="ativo">
                            Status do serviço
                        </label>

                        <select id="ativo" name="ativo">

                            <option value="1"
                                <?= $ativo === 1 ? "selected" : "" ?>>
                                Ativo
                            </option>

                            <option value="0"
                                <?= $ativo === 0 ? "selected" : "" ?>>
                                Inativo
                            </option>

                        </select>

                    </div>

                </div>

                <div class="servico-acoes">

                    <button
                        type="submit"
                        class="btn-salvar-servico">

                        💾 Cadastrar serviço

                    </button>

                    <a
                        href="servicos.php"
                        class="btn-voltar-servico">

                        ← Voltar para serviços

                    </a>

                </div>

            </form>

        </section>

    </main>

</body>

</html>
