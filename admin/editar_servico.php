
<?php

// ==========================================
// DUARTE SMART TECHNOLOGY
// Edição de serviços
// ==========================================

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../conexao.php";

// Proteger informações exibidas
function escapar($valor) {

    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Token de segurança
$_SESSION["csrf_token"] ??= bin2hex(random_bytes(32));

$erro = "";
$sucesso = "";

// Identificar o serviço
$id = filter_var(
    $_GET["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$id) {

    header("Location: servicos.php");
    exit;
}

try {

    // Consultar serviço existente
    $consulta = $conexao->prepare(
        "SELECT id, nome, categoria, descricao, valor, ativo
         FROM servicos
         WHERE id = :id
         LIMIT 1"
    );

    $consulta->execute([
        "id" => $id
    ]);

    $servico = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$servico) {

        header("Location: servicos.php");
        exit;
    }

    // Consultar categorias existentes
    $categorias = $conexao->query(
        "SELECT DISTINCT categoria
         FROM servicos
         ORDER BY categoria ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    // Processar atualização
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $token = $_POST["csrf_token"] ?? "";

        if (
            !is_string($token) ||
            !hash_equals($_SESSION["csrf_token"], $token)
        ) {

            http_response_code(403);
            exit("Solicitação inválida.");
        }

        $nome = trim((string) ($_POST["nome"] ?? ""));

        $categoria = trim(
            (string) ($_POST["categoria"] ?? "")
        );

        $descricao = trim(
            (string) ($_POST["descricao"] ?? "")
        );

        $valor = trim(
            (string) ($_POST["valor"] ?? "")
        );

        $ativo = $_POST["ativo"] ?? "";

        // Converter moeda brasileira
        if (strpos($valor, ",") !== false) {

            $valor = str_replace(".", "", $valor);
            $valor = str_replace(",", ".", $valor);
        }

        // Validar informações
        if (
            $nome === "" ||
            mb_strlen($nome) > 150 ||
            $categoria === "" ||
            mb_strlen($categoria) > 100 ||
            mb_strlen($descricao) > 10000 ||
            !preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $valor) ||
            !in_array($ativo, ["0", "1"], true)
        ) {

            $erro = "Preencha os campos corretamente.";

        } else {

            // Verificar nome duplicado
            $verificar = $conexao->prepare(
                "SELECT id FROM servicos
                 WHERE nome = :nome
                 AND id != :id
                 LIMIT 1"
            );

            $verificar->execute([
                "nome" => $nome,
                "id" => $id
            ]);

            if ($verificar->fetch()) {

                $erro = "Já existe um serviço com esse nome.";

            } else {

                // Atualizar serviço
                $atualizar = $conexao->prepare(
                    "UPDATE servicos SET
                        nome = :nome,
                        categoria = :categoria,
                        descricao = :descricao,
                        valor = :valor,
                        ativo = :ativo
                     WHERE id = :id"
                );

                $atualizar->execute([
                    "nome" => $nome,
                    "categoria" => $categoria,
                    "descricao" => $descricao,
                    "valor" => $valor,
                    "ativo" => (int) $ativo,
                    "id" => $id
                ]);

                header(
                    "Location: editar_servico.php?id=" .
                    $id . "&sucesso=1"
                );

                exit;
            }
        }

        // Preservar dados preenchidos
        $servico["nome"] = $nome;
        $servico["categoria"] = $categoria;
        $servico["descricao"] = $descricao;
        $servico["valor"] = $valor;
        $servico["ativo"] = $ativo;
    }

    if (
        $_SERVER["REQUEST_METHOD"] === "GET" &&
        ($_GET["sucesso"] ?? "") === "1"
    ) {

        $sucesso = "Serviço atualizado com sucesso!";
    }

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Erro ao processar o serviço.");
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Duarte Smart - Editar serviço</title>

    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="admin-tech.css">

    <style>

        .edicao-container {
            width: 100%;
            max-width: 1100px;
            margin: 60px auto;
            padding: 20px;
            color: #e2e8f0;
        }

        .edicao-painel {
            background: linear-gradient(
                135deg, #172438, #111827
            );
            border: 1px solid #30435f;
            border-radius: 18px;
            padding: 35px;
            margin-top: 30px;
        }

        .edicao-painel h2 {
            color: #7dd3fc;
            margin-bottom: 10px;
        }

        .edicao-painel p {
            color: #a9bdd8;
            margin-bottom: 30px;
        }

        .edicao-campo {
            margin-bottom: 25px;
        }

        .edicao-campo label {
            display: block;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .edicao-campo input,
        .edicao-campo select,
        .edicao-campo textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 16px;
            background: #0d1728;
            color: #ffffff;
            border: 1px solid #344866;
            border-radius: 10px;
            font-size: 16px;
            outline: none;
        }

        .edicao-campo input:focus,
        .edicao-campo textarea:focus,
        .edicao-campo select:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 12px #38bdf833;
        }

        .edicao-campo textarea {
            min-height: 120px;
            resize: vertical;
        }

        .edicao-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .edicao-acoes {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 25px;
        }

        .edicao-salvar,
        .edicao-voltar {
            display: inline-block;
            padding: 16px 28px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            text-decoration: none;
            color: white;
            cursor: pointer;
        }

        .edicao-salvar {
            background: linear-gradient(
                135deg, #2563eb, #7c3aed
            );
            border: none;
        }

        .edicao-voltar {
            background: #25344b;
            border: 1px solid #405574;
        }

        .edicao-salvar:hover,
        .edicao-voltar:hover {
            filter: brightness(1.15);
        }

        .edicao-sucesso {
            background: #10b98118;
            border: 1px solid #10b981;
            color: #6ee7b7;
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .edicao-erro {
            background: #ef444418;
            border: 1px solid #ef4444;
            color: #fca5a5;
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        @media (max-width: 700px) {

            .edicao-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .edicao-container {
                margin: 15px auto;
                padding: 15px;
            }

            .edicao-painel {
                padding: 20px;
            }
        }

    </style>

</head>

<body class="dashboard-body">

    <main class="edicao-container">

        <section class="dashboard-welcome">

            <h2>⚙️ Editar serviço</h2>

            <p>
                Atualize as informações do serviço
                na Duarte Smart.
            </p>

        </section>

        <section class="edicao-painel">

            <h2>Dados do serviço #<?= escapar($id) ?></h2>

            <p>Altere as informações desejadas abaixo.</p>

            <?php if ($sucesso !== ""): ?>

                <div class="edicao-sucesso">

                    <?= escapar($sucesso) ?>

                </div>

            <?php endif; ?>

            <?php if ($erro !== ""): ?>

                <div class="edicao-erro">

                    <?= escapar($erro) ?>

                </div>

            <?php endif; ?>

            <form method="POST"
                  action="editar_servico.php?id=<?= escapar($id) ?>">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escapar($_SESSION["csrf_token"]) ?>"
                >

                <div class="edicao-campo">

                    <label for="nome">
                        Nome do serviço *
                    </label>

                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        maxlength="150"
                        value="<?= escapar($servico["nome"]) ?>"
                        required
                    >

                </div>

                <div class="edicao-campo">

                    <label for="categoria">
                        Categoria *
                    </label>

                    <input
                        type="text"
                        id="categoria"
                        name="categoria"
                        list="categorias"
                        maxlength="100"
                        value="<?= escapar($servico["categoria"]) ?>"
                        required
                    >

                    <datalist id="categorias">

                        <?php foreach ($categorias as $categoria): ?>

                            <option value="<?= escapar($categoria) ?>">

                        <?php endforeach; ?>

                    </datalist>

                </div>

                <div class="edicao-campo">

                    <label for="descricao">
                        Descrição do serviço
                    </label>

                    <textarea
                        id="descricao"
                        name="descricao"
                        maxlength="10000"
                    ><?= escapar($servico["descricao"]) ?></textarea>

                </div>

                <div class="edicao-grid">

                    <div class="edicao-campo">

                        <label for="valor">
                            Valor unitário (R$) *
                        </label>

                        <input
                            type="text"
                            id="valor"
                            name="valor"
                            inputmode="decimal"
                            value="<?= escapar(
                                is_numeric($servico["valor"])
                                ? number_format(
                                    (float) $servico["valor"],
                                    2,
                                    ",",
                                    "."
                                )
                                : $servico["valor"]
                            ) ?>"
                            required
                        >

                    </div>

                    <div class="edicao-campo">

                        <label for="ativo">
                            Status do serviço
                        </label>

                        <select id="ativo" name="ativo">

                            <option value="1"
                                <?= (int) $servico["ativo"] === 1
                                    ? "selected" : "" ?>>

                                Ativo

                            </option>

                            <option value="0"
                                <?= (int) $servico["ativo"] === 0
                                    ? "selected" : "" ?>>

                                Inativo

                            </option>

                        </select>

                    </div>

                </div>

                <div class="edicao-acoes">

                    <button type="submit"
                            class="edicao-salvar">

                        💾 Salvar alterações

                    </button>

                    <a href="servicos.php"
                       class="edicao-voltar">

                        ← Voltar para serviços

                    </a>

                </div>

            </form>

        </section>

    </main>

</body>

</html>
