<?php

// ==========================================
// DUARTE SMART
// Dashboard administrativo
// ==========================================

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../conexao.php";

// Proteger informações exibidas na tela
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

try {

    // Total de clientes
    $totalClientes = $conexao->query(
        "SELECT COUNT(*) FROM clientes"
    )->fetchColumn();

    // Orçamentos pendentes
    $totalPendentes = $conexao->query(
        "SELECT COUNT(*) FROM orcamentos
         WHERE status = 'pendente'"
    )->fetchColumn();

    // Orçamentos aprovados
    $totalAprovados = $conexao->query(
        "SELECT COUNT(*) FROM orcamentos
         WHERE status = 'aprovado'"
    )->fetchColumn();

    // Valor total dos orçamentos
    $valorTotal = $conexao->query(
        "SELECT COALESCE(SUM(valor_total), 0)
         FROM orcamentos"
    )->fetchColumn();

    // Consultar últimos orçamentos
    $consulta = $conexao->query(
        "SELECT
            o.id,
            c.nome AS cliente,
            o.servico,
            o.quantidade,
            o.valor_total,
            o.status,
            o.criado_em
         FROM orcamentos o
         LEFT JOIN clientes c
         ON c.id = o.cliente_id
         ORDER BY o.id DESC
         LIMIT 10"
    );

    $orcamentos = $consulta->fetchAll(
        PDO::FETCH_ASSOC
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Erro ao carregar o painel administrativo.");
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Duarte Smart - Dashboard</title>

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

            <a href="dashboard.php" class="active">
                Dashboard
            </a>

            <!-- DROPDOWN DE CLIENTES -->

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

    <div class="dropdown-content" id="submenu-clientes">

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

                <h1>Dashboard</h1>

                <p>Gerenciamento Duarte Smart</p>

            </div>

            <div class="admin-user">

                <strong>
                    <?= escapar($usuarioNome) ?>
                </strong>

                <span>Administrador</span>

            </div>

        </header>

        <!-- MENSAGEM DE BOAS-VINDAS -->

        <section class="dashboard-welcome">

            <h2>
                Olá, <?= escapar($usuarioNome) ?>!
            </h2>

            <p>
                Bem-vindo ao painel de gerenciamento
                da Duarte Smart.
            </p>

        </section>

        <!-- INDICADORES -->

        <section class="dashboard-cards">

         <a href="clientes.php" class="stat-card card-link">

    <span>👥 Clientes cadastrados</span>

    <strong>
        <?= escapar($totalClientes) ?>
    </strong>

    <small>Acessar clientes →</small>

        </a>

            <div class="stat-card card-pendente">

                <span>Orçamentos pendentes</span>

                <strong>
                    <?= escapar($totalPendentes) ?>
                </strong>

                <small>Aguardando confirmação</small>

            </div>

            <div class="stat-card card-aprovado">

                <span>Orçamentos aprovados</span>

                <strong>
                    <?= escapar($totalAprovados) ?>
                </strong>

                <small>Orçamentos confirmados</small>

            </div>

            <div class="stat-card card-valor">

                <span>Total orçado</span>

                <strong>
                    <?= moeda($valorTotal) ?>
                </strong>

                <small>Todos os orçamentos</small>

            </div>

        </section>

        <!-- ÚLTIMOS ORÇAMENTOS -->

        <section class="dashboard-table">

            <div class="table-header">

                <h2>Últimos orçamentos</h2>

                <p>
                    Solicitações registradas no sistema
                </p>

            </div>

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

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($orcamentos)): ?>

                        <tr>

                            <td colspan="7">

                                Nenhum orçamento registrado.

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
                                    <?= escapar($item["cliente"]) ?>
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
                                            ucfirst($item["status"])
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <?= date(
                                        "d/m/Y H:i",
                                        strtotime($item["criado_em"])
                                    ) ?>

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