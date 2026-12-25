<?php

// ==========================================
// DUARTE SMART TECHNOLOGY
// Central de gerenciamento de serviços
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

// Formatar valores em reais
function moeda($valor) {

    return "R$ " . number_format(
        (float) $valor,
        2,
        ",",
        "."
    );
}

$_SESSION["csrf_token"] ??= bin2hex(random_bytes(32));

// Receber filtros
$busca = trim((string) ($_GET["busca"] ?? ""));
$status = (string) ($_GET["status"] ?? "");

if (!in_array($status, ["ativo", "inativo"], true)) {

    $status = "";
}

// Ativar ou desativar serviço
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {

        http_response_code(403);

        exit("Solicitação inválida.");
    }

    $id = filter_var(
        $_POST["id"] ?? null,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    $ativo = $_POST["ativo"] ?? "";

    if (
        !$id ||
        !in_array($ativo, ["0", "1"], true)
    ) {

        http_response_code(400);

        exit("Dados inválidos.");
    }

    try {

        $atualizar = $conexao->prepare(
            "UPDATE servicos
             SET ativo = :ativo
             WHERE id = :id"
        );

        $atualizar->execute([
            "ativo" => (int) $ativo,
            "id" => $id
        ]);

        $_SESSION["mensagem_servico"] =
            "Solicitação de atualização processada.";

    } catch (Throwable $e) {

        error_log($e->getMessage());

        $_SESSION["mensagem_servico"] =
            "Não foi possível atualizar o serviço.";
    }

    header("Location: servicos.php");

    exit;
}

$mensagem = $_SESSION["mensagem_servico"] ?? "";

unset($_SESSION["mensagem_servico"]);

try {

    // Indicadores
    $indicadores = $conexao->query(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(ativo = 1), 0) AS ativos,
            COALESCE(
                SUM(ativo = 0 OR ativo IS NULL), 0
            ) AS inativos
         FROM servicos"
    )->fetch(PDO::FETCH_ASSOC);

    // Consulta dos serviços
    $sql = "SELECT
                id,
                nome,
                categoria,
                descricao,
                valor,
                ativo,
                criado_em
            FROM servicos
            WHERE 1 = 1";

    $parametros = [];

    // Pesquisa por nome ou categoria
    if ($busca !== "") {

        $sql .= " AND (
            nome LIKE :nome
            OR categoria LIKE :categoria
        )";

        $parametros["nome"] = "%" . $busca . "%";

        $parametros["categoria"] = "%" . $busca . "%";
    }

    // Filtro de status
    if ($status === "ativo") {

        $sql .= " AND ativo = 1";
    }

    if ($status === "inativo") {

        $sql .= " AND (ativo = 0 OR ativo IS NULL)";
    }

    $sql .= " ORDER BY categoria ASC, nome ASC";

    $consulta = $conexao->prepare($sql);

    $consulta->execute($parametros);

    $servicos = $consulta->fetchAll(
        PDO::FETCH_ASSOC
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Erro ao carregar os serviços.");
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Duarte Smart - Serviços</title>

    <link rel="stylesheet" href="admin.css">

    <link rel="stylesheet" href="admin-tech.css">

</head>

<body class="dashboard-body">

    <!-- MENU LATERAL -->

    <aside class="sidebar">

        <div class="sidebar-brand">

            <div class="sidebar-logo">DS</div>

            <h2>Duarte Smart</h2>

            <p>Painel Administrativo</p>

        </div>

        <nav class="sidebar-menu">

            <span class="menu-title">
                MENU PRINCIPAL
            </span>

            <a href="dashboard.php">
                Dashboard
            </a>

            <!-- MENU DE CLIENTES -->

            <div class="menu-dropdown">

                <button type="button"
                        class="dropdown-toggle"
                        aria-expanded="false"
                        aria-controls="submenu-clientes">

                    <span class="dropdown-label">
                        👥 Clientes
                    </span>

                    <span class="dropdown-arrow">
                        ❯
                    </span>

                </button>

                <div class="dropdown-content"
                     id="submenu-clientes">

                    <a href="clientes.php">
                        📋 Listar clientes
                    </a>

                    <a href="novo_cliente.php">
                        ➕ Novo cliente
                    </a>

                </div>

            </div>

            <a href="orcamentos.php">
                📑 Orçamentos
            </a>

            <a href="servicos.php" class="active">
                ⚙️ Serviços
            </a>

            <span class="menu-disabled">
                Atendimentos - Em breve
            </span>

            <a href="../index.php"
               target="_blank"
               rel="noopener">

                Assistente Virtual

            </a>

        </nav>

        <div class="sidebar-footer">

            <form action="logout.php" method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escapar($_SESSION["csrf_token"]) ?>"
                >

                <button type="submit"
                        class="logout-button">

                    Sair do sistema

                </button>

            </form>

        </div>

    </aside>

    <!-- CONTEÚDO PRINCIPAL -->

    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>

                <h1>Serviços</h1>

                <p>Gerenciamento de serviços e preços</p>

            </div>

            <div class="admin-user">

                <strong>
                    <?= escapar($usuarioNome) ?>
                </strong>

                <span>Administrador</span>

            </div>

        </header>

        <!-- CABEÇALHO -->

        <section class="dashboard-welcome">

            <h2>Central de Serviços</h2>

            <p>

                Gerencie os serviços, preços e
                disponibilidade da Duarte Smart.

            </p>

        </section>

        <!-- INDICADORES -->

        <section class="dashboard-cards">

            <a href="servicos.php"
               class="stat-card card-valor card-link">

                <span>Total de serviços</span>

                <strong>

                    <?= escapar($indicadores["total"]) ?>

                </strong>

                <small>Ver todos os serviços →</small>

            </a>

            <a href="servicos.php?status=ativo"
               class="stat-card card-aprovado card-link">

                <span>Serviços ativos</span>

                <strong>

                    <?= escapar($indicadores["ativos"]) ?>

                </strong>

                <small>Acessar ativos →</small>

            </a>

            <a href="servicos.php?status=inativo"
               class="stat-card card-pendente card-link">

                <span>Serviços inativos</span>

                <strong>

                    <?= escapar($indicadores["inativos"]) ?>

                </strong>

                <small>Acessar inativos →</small>

            </a>

        </section>

        <!-- LISTA DE SERVIÇOS -->

        <section class="dashboard-table">

            <div class="table-header">

                <h2>Lista de serviços</h2>

                <p>

                    <?= count($servicos) ?>

                    serviço(s) encontrado(s).

                </p>

            </div>

            <?php if ($mensagem !== ""): ?>

                <div class="servico-mensagem">

                    <?= escapar($mensagem) ?>

                </div>

            <?php endif; ?>

            <!-- PESQUISA -->

            <form method="GET"
                  class="servicos-filtros">

                <input
                    type="search"
                    name="busca"
                    placeholder="Pesquisar nome ou categoria..."
                    value="<?= escapar($busca) ?>"
                >

                <select name="status">

                    <option value="">
                        Todos os status
                    </option>

                    <option value="ativo"
                        <?= $status === "ativo" ? "selected" : "" ?>>

                        Ativos

                    </option>

                    <option value="inativo"
                        <?= $status === "inativo" ? "selected" : "" ?>>

                        Inativos

                    </option>

                </select>

                <button type="submit"
                        class="servico-botao">

                    Pesquisar

                </button>

                <a href="servicos.php"
                   class="servico-botao secundario">

                    Limpar

                </a>

              <a href="novo_servico.php"
                class="servico-btn-novo">

                + Novo serviço

                </a>

            </form>

            <!-- TABELA -->

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Serviço</th>

                            <th>Categoria</th>

                            <th>Valor</th>

                            <th>Status</th>

                            <th>Ações</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($servicos)): ?>

                        <tr>

                            <td colspan="6">

                                Nenhum serviço encontrado.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($servicos as $item): ?>

                            <tr>

                                <td>

                                    #<?= escapar($item["id"]) ?>

                                </td>

                                <td>

                                    <strong>

                                        <?= escapar($item["nome"]) ?>

                                    </strong>

                                </td>

                                <td>

                                    <?= escapar($item["categoria"]) ?>

                                </td>

                                <td>

                                    <?= moeda($item["valor"]) ?>

                                </td>

                                <td>

                                    <?php if ((int) $item["ativo"] === 1): ?>

                                        <span class="status-badge status-aprovado">

                                            Ativo

                                        </span>

                                    <?php else: ?>

                                        <span class="status-badge status-pendente">

                                            Inativo

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <div class="servicos-acoes">

                                        <a href="editar_servico.php?id=<?= escapar($item["id"]) ?>"
                                            class="servico-botao"
                                            style="text-decoration: none;">

                                             Editar

                                        </a>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= escapar($_SESSION["csrf_token"]) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= escapar($item["id"]) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="ativo"
                                                value="<?= (int) $item["ativo"] === 1 ? 0 : 1 ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="servico-botao <?= (int) $item["ativo"] === 1 ? "desativar" : "ativar" ?>">

                                                <?= (int) $item["ativo"] === 1 ? "Desativar" : "Ativar" ?>

                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="dashboard-footer">

            &copy; <?= date("Y") ?> Duarte Smart
            - Sistema de Gerenciamento

        </footer>

    </main>

    <script src="admin.js"></script>

</body>

</html>