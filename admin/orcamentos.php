
<?php

// ==========================================
// DUARTE SMART TECHNOLOGY
// Central de gerenciamento de orçamentos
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

function moeda($valor) {
    return "R$ " . number_format(
        (float) $valor, 2, ",", "."
    );
}

$statusPermitidos = [
    "pendente" => "Pendente",
    "aprovado" => "Aprovado",
    "em_producao" => "Em produção",
    "concluido" => "Concluído",
    "cancelado" => "Cancelado"
];

$_SESSION["csrf_token"] ??= bin2hex(random_bytes(32));

// ==========================================
// ATUALIZAR STATUS DO ORÇAMENTO
// ==========================================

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
        $_POST["orcamento_id"] ?? "",
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    $novoStatus = $_POST["status"] ?? "";

    if (
        !$id ||
        !is_string($novoStatus) ||
        !isset($statusPermitidos[$novoStatus])
    ) {
        $_SESSION["mensagem_orcamento"] =
            "Dados inválidos.";
    } else {

        try {

            $atualizar = $conexao->prepare(
                "UPDATE orcamentos
                 SET status = :status
                 WHERE id = :id"
            );

            $atualizar->execute([
                "status" => $novoStatus,
                "id" => $id
            ]);

            $_SESSION["mensagem_orcamento"] =
                "Solicitação de atualização processada.";

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $_SESSION["mensagem_orcamento"] =
                "Erro ao atualizar orçamento.";
        }
    }

    header("Location: orcamentos.php");
    exit;
}

// Mensagens do sistema
$mensagem = $_SESSION["mensagem_orcamento"] ?? "";

unset($_SESSION["mensagem_orcamento"]);

// Receber filtros
$pesquisa = is_string($_GET["pesquisa"] ?? null)
    ? trim($_GET["pesquisa"]) : "";

$filtroStatus = is_string($_GET["status"] ?? null)
    ? $_GET["status"] : "";

if (!isset($statusPermitidos[$filtroStatus])) {
    $filtroStatus = "";
}

try {

    // Indicadores
    $indicadores = $conexao->query(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = 'pendente'), 0)
                AS pendentes,
            COALESCE(SUM(status = 'aprovado'), 0)
                AS aprovados,
            COALESCE(SUM(status = 'em_producao'), 0)
                AS producao,
            COALESCE(SUM(valor_total), 0)
                AS valor_total
         FROM orcamentos"
    )->fetch(PDO::FETCH_ASSOC);

    // Consultar orçamentos
    $sql = "SELECT
                o.*,
                c.nome AS cliente
            FROM orcamentos o
            LEFT JOIN clientes c
                ON c.id = o.cliente_id
            WHERE 1 = 1";

    $parametros = [];

    if ($pesquisa !== "") {

        $sql .= " AND (
            c.nome LIKE :cliente
            OR o.servico LIKE :servico
            OR CONCAT(
                'DS-',
                LPAD(o.id, GREATEST(6, LENGTH(o.id)), '0')
            ) LIKE :protocolo
        )";

        $parametros["cliente"] = "%$pesquisa%";
        $parametros["servico"] = "%$pesquisa%";
        $parametros["protocolo"] = "%$pesquisa%";
    }

    if ($filtroStatus !== "") {

        $sql .= " AND o.status = :status";

        $parametros["status"] = $filtroStatus;
    }

    $sql .= " ORDER BY o.id DESC";

    $consulta = $conexao->prepare($sql);

    $consulta->execute($parametros);

    $orcamentos = $consulta->fetchAll(
        PDO::FETCH_ASSOC
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Erro ao carregar os orçamentos.");
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Duarte Smart - Orçamentos</title>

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

            <div class="menu-dropdown">

                <button type="button"
                        class="dropdown-toggle"
                        aria-expanded="false"
                        aria-controls="submenu-clientes">

                    <span class="dropdown-label">
                        👥 Clientes
                    </span>

                    <span class="dropdown-arrow">❯</span>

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

            <a href="orcamentos.php" class="active">
                📑 Orçamentos
            </a>

            <a href="servicos.php">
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

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escapar($_SESSION["csrf_token"]) ?>">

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

                <h1>Orçamentos</h1>

                <p>Gerenciamento de solicitações</p>

            </div>

            <div class="admin-user">

                <strong>
                    <?= escapar($usuarioNome) ?>
                </strong>

                <span>Administrador</span>

            </div>

        </header>

        <section class="dashboard-welcome">

            <h2>Central de orçamentos</h2>

            <p>
                Consulte e gerencie os orçamentos
                registrados na Duarte Smart.
            </p>

        </section>

        <!-- INDICADORES -->

        
<section class="dashboard-cards">

    <a href="orcamentos.php?status=pendente"
       class="stat-card card-pendente card-link">

        <span>Orçamentos pendentes</span>

        <strong>
            <?= escapar($indicadores["pendentes"]) ?>
        </strong>

        <small>Acessar pendentes →</small>

    </a>

    <a href="orcamentos.php?status=aprovado"
       class="stat-card card-aprovado card-link">

        <span>Orçamentos aprovados</span>

        <strong>
            <?= escapar($indicadores["aprovados"]) ?>
        </strong>

        <small>Acessar aprovados →</small>

    </a>

    <a href="orcamentos.php?status=em_producao"
       class="stat-card card-link">

        <span>Em produção</span>

        <strong>
            <?= escapar($indicadores["producao"]) ?>
        </strong>

        <small>Acessar produção →</small>

    </a>

    <a href="orcamentos.php"
       class="stat-card card-valor card-link">

        <span>Total orçado</span>

        <strong>
            <?= moeda($indicadores["valor_total"]) ?>
        </strong>

        <small>Ver todos os orçamentos →</small>

    </a>

</section>


        <!-- LISTAGEM -->

        <section class="dashboard-table">

            <div class="table-header">

                <h2>Lista de orçamentos</h2>

                <p>
                    <?= count($orcamentos) ?>
                    orçamento(s) encontrado(s).
                </p>

            </div>

            <?php if ($mensagem !== ""): ?>

                <div class="orcamento-mensagem" role="status">
                    <?= escapar($mensagem) ?>
                </div>

            <?php endif; ?>

            <!-- PESQUISA E FILTROS -->

            <form method="GET" class="orcamento-filtros">

                <input
                    type="search"
                    name="pesquisa"
                    aria-label="Pesquisar orçamentos"
                    placeholder="Cliente, serviço ou protocolo..."
                    value="<?= escapar($pesquisa) ?>"
                >

                <select name="status" aria-label="Filtrar por status">

                    <option value="">
                        Todos os status
                    </option>

                    <?php foreach ($statusPermitidos as $chave => $rotulo): ?>

                        <option
                            value="<?= escapar($chave) ?>"
                            <?= $filtroStatus === $chave ? "selected" : "" ?>
                        >
                            <?= escapar($rotulo) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button type="submit"
                        class="btn-orcamento">

                    Pesquisar

                </button>

                <a href="orcamentos.php"
                   class="btn-limpar">

                    Limpar

                </a>

            </form>

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>

                            <th>Protocolo</th>
                            <th>Cliente</th>
                            <th>Serviço</th>
                            <th>Qtd.</th>
                            <th>Valor</th>
                            <th>Status</th>
                            <th>Data</th>
                            <th>Ações</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($orcamentos)): ?>

                        <tr>

                            <td colspan="8">
                                Nenhum orçamento encontrado.
                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($orcamentos as $item): ?>

                            <tr>

                                <td>
                                    DS-<?= str_pad(
                                        $item["id"],
                                        6,
                                        "0",
                                        STR_PAD_LEFT
                                    ) ?>
                                </td>

                                <td>
                                    <?= escapar($item["cliente"] ?? "Não identificado") ?>
                                </td>

                                <td>
                                    <?= escapar($item["servico"]) ?>
                                </td>

                                <td>
                                    <?= escapar($item["quantidade"]) ?>
                                </td>

                                <td>
                                    <?= moeda($item["valor_total"]) ?>
                                </td>

                                <td>

                                    <span class="status-badge status-<?= escapar($item["status"]) ?>">

                                        <?= escapar(
                                            $statusPermitidos[$item["status"]]
                                            ?? "Indefinido"
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <?= !empty($item["criado_em"])
                                        ? date(
                                            "d/m/Y H:i",
                                            strtotime($item["criado_em"])
                                        )
                                        : "—" ?>

                                </td>

                                <td>

                                    <form method="POST"
                                          class="orcamento-acoes">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= escapar($_SESSION["csrf_token"]) ?>">

                                        <input type="hidden"
                                               name="orcamento_id"
                                               value="<?= escapar($item["id"]) ?>">

                                        <select name="status"
                                                aria-label="Alterar status do orçamento">

                                            <?php foreach ($statusPermitidos as $chave => $rotulo): ?>

                                                <option
                                                    value="<?= escapar($chave) ?>"
                                                    <?= $item["status"] === $chave ? "selected" : "" ?>
                                                >
                                                    <?= escapar($rotulo) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button type="submit"
                                                class="btn-orcamento">

                                            Salvar

                                        </button>

                                    </form>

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
