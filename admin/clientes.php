<?php

// ==========================================
// DUARTE SMART
// Gerenciamento de clientes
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

// Receber pesquisa
$busca = trim(
    (string) ($_GET["busca"] ?? "")
);

try {

    // Total de clientes cadastrados
    $totalClientes = $conexao->query(
        "SELECT COUNT(*) FROM clientes"
    )->fetchColumn();

    // Pesquisar clientes
    if ($busca !== "") {

        $consulta = $conexao->prepare(
            "SELECT id, nome, telefone, email, criado_em
             FROM clientes
             WHERE nome LIKE :nome
             OR telefone LIKE :telefone
             OR email LIKE :email
             ORDER BY nome ASC"
        );

        $consulta->execute([
            "nome" => "%" . $busca . "%",
            "telefone" => "%" . $busca . "%",
            "email" => "%" . $busca . "%"
        ]);

    } else {

        $consulta = $conexao->query(
            "SELECT id, nome, telefone, email, criado_em
             FROM clientes
             ORDER BY nome ASC"
        );
    }

    $clientes = $consulta->fetchAll(
        PDO::FETCH_ASSOC
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Erro ao carregar os clientes.");
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Duarte Smart - Clientes</title>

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

            <a href="clientes.php" class="active">
                Clientes
            </a>

            <span class="menu-disabled">
                Orçamentos - Em breve
            </span>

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

                <h1>Clientes</h1>

                <p>Gerenciamento de clientes</p>

            </div>

            <div class="admin-user">

                <strong>
                    <?= escapar($usuarioNome) ?>
                </strong>

                <span>Administrador</span>

            </div>

        </header>

        <!-- APRESENTAÇÃO -->

        <section class="dashboard-welcome">

            <h2>Central de clientes</h2>

            <p>
                Consulte e gerencie os clientes
                cadastrados na Duarte Smart.
            </p>

        </section>

        <!-- INDICADORES -->

        <section class="dashboard-cards">

            <div class="stat-card">

                <span>Clientes cadastrados</span>

                <strong>
                    <?= escapar($totalClientes) ?>
                </strong>

                <small>Total de registros</small>

            </div>

            <div class="stat-card card-aprovado">

                <span>Resultados encontrados</span>

                <strong>
                    <?= count($clientes) ?>
                </strong>

                <small>Clientes exibidos</small>

            </div>

        </section>

        <!-- LISTAGEM DE CLIENTES -->

        <section class="dashboard-table">

            <div class="table-header">

                <h2>Lista de clientes</h2>

                <p>
                    Consulte os dados dos clientes cadastrados.
                </p>

            </div>

            <!-- PESQUISA -->

            <form method="GET"
                  action="clientes.php"
                  class="clientes-pesquisa">

                <input
                    type="search"
                    name="busca"
                    placeholder="Pesquisar nome, telefone ou e-mail..."
                    value="<?= escapar($busca) ?>"
                    maxlength="150"
                    aria-label="Pesquisar clientes"
                >

                <button type="submit"
                        class="btn-pesquisar">

                    Pesquisar

                </button>

                <a href="clientes.php"
                   class="btn-limpar">

                    Limpar

                </a>

            </form>

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Nome</th>
                            <th>Telefone</th>
                            <th>E-mail</th>
                            <th>Cadastro</th>
                            <th>Ações</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($clientes)): ?>

                        <tr>

                            <td colspan="6">

                                Nenhum cliente encontrado.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($clientes as $cliente): ?>

                            <?php

                            $telefone = preg_replace(
                                "/\D/",
                                "",
                                $cliente["telefone"] ?? ""
                            );

                            // Adicionar código do Brasil
                            if (
                                strlen($telefone) === 10 ||
                                strlen($telefone) === 11
                            ) {

                                $telefone = "55" . $telefone;
                            }

                            ?>

                            <tr>

                                <td>
                                    <?= escapar($cliente["id"]) ?>
                                </td>

                                <td>
                                    <?= escapar($cliente["nome"]) ?>
                                </td>

                                <td>
                                    <?= escapar($cliente["telefone"] ?: "-") ?>
                                </td>

                                <td>
                                    <?= escapar($cliente["email"] ?: "-") ?>
                                </td>

                                <td>

                                    <?= !empty($cliente["criado_em"])
                                        ? date(
                                            "d/m/Y H:i",
                                            strtotime($cliente["criado_em"])
                                        )
                                        : "-" ?>

                                </td>

                                <td>

                                    <?php if (preg_match("/^55[0-9]{10,11}$/", $telefone)): ?>

                                        <a
                                            href="https://wa.me/<?= escapar($telefone) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn-whatsapp"
                                        >

                                            WhatsApp

                                        </a>

                                    <?php else: ?>

                                        Sem telefone válido

                                    <?php endif; ?>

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

</body>

</html>