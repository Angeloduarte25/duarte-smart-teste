<?php

// ==========================================
// DUARTE SMART
// Registro de clientes e orçamentos
// ==========================================

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/conexao.php";

function responder($dados, $codigo = 200) {

    http_response_code($codigo);

    echo json_encode(
        $dados,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_PRETTY_PRINT
    );

    exit;
}

// Permitir somente solicitações POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    responder([
        "sucesso" => false,
        "mensagem" => "Utilize o método POST."
    ], 405);
}

// Receber os dados
$nome = trim((string) ($_POST["nome"] ?? ""));
$servico = trim((string) ($_POST["servico"] ?? ""));

$quantidade = filter_var(
    $_POST["quantidade"] ?? null,
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1,
            "max_range" => 100000
        ]
    ]
);

// Validar os dados
if (
    $nome === "" ||
    mb_strlen($nome) > 150 ||
    $servico === "" ||
    mb_strlen($servico) > 150 ||
    $quantidade === false
) {

    responder([
        "sucesso" => false,
        "mensagem" => "Dados do orçamento inválidos."
    ], 400);
}

try {

    $conexao->beginTransaction();

    // Consultar o serviço no banco de dados
    $consulta = $conexao->prepare(
        "SELECT id, nome, valor
         FROM servicos
         WHERE nome = :nome
         AND ativo = 1
         LIMIT 1"
    );

    $consulta->execute([
        "nome" => $servico
    ]);

    $dadosServico = $consulta->fetch();

    if (!$dadosServico) {

        $conexao->rollBack();

        responder([
            "sucesso" => false,
            "mensagem" => "Serviço não encontrado."
        ], 404);
    }

    // Calcular os valores no servidor
    $valorUnitario = (float) $dadosServico["valor"];

    $valorTotal = round(
        $valorUnitario * $quantidade,
        2
    );

    if ($valorTotal > 99999999.99) {

        $conexao->rollBack();

        responder([
            "sucesso" => false,
            "mensagem" => "Valor acima do limite permitido."
        ], 400);
    }

    // Cadastrar o cliente
    $inserirCliente = $conexao->prepare(
        "INSERT INTO clientes (nome)
         VALUES (:nome)"
    );

    $inserirCliente->execute([
        "nome" => $nome
    ]);

    $clienteId = $conexao->lastInsertId();

    // Registrar o orçamento
    $inserirOrcamento = $conexao->prepare(
        "INSERT INTO orcamentos
        (
            cliente_id,
            servico_id,
            servico,
            quantidade,
            valor_unitario,
            valor_total,
            status
        )
        VALUES
        (
            :cliente_id,
            :servico_id,
            :servico,
            :quantidade,
            :valor_unitario,
            :valor_total,
            'pendente'
        )"
    );

    $inserirOrcamento->execute([
        "cliente_id" => $clienteId,
        "servico_id" => $dadosServico["id"],
        "servico" => $dadosServico["nome"],
        "quantidade" => $quantidade,
        "valor_unitario" => $valorUnitario,
        "valor_total" => $valorTotal
    ]);

    $orcamentoId = $conexao->lastInsertId();

    // Gerar número de protocolo
    $protocolo = "DS-" . str_pad(
        $orcamentoId,
        6,
        "0",
        STR_PAD_LEFT
    );

    $conexao->commit();

    // Retornar os dados do orçamento
    responder([
        "sucesso" => true,
        "mensagem" => "Orçamento registrado com sucesso!",
        "protocolo" => $protocolo,
        "orcamento_id" => $orcamentoId,
        "cliente" => $nome,
        "servico" => $dadosServico["nome"],
        "quantidade" => $quantidade,
        "valor_unitario" => number_format(
            $valorUnitario, 2, ",", "."
        ),
        "valor_total" => number_format(
            $valorTotal, 2, ",", "."
        ),
        "status" => "pendente"
    ]);

} catch (Throwable $e) {

    if ($conexao->inTransaction()) {

        $conexao->rollBack();
    }

    error_log($e->getMessage());

    responder([
        "sucesso" => false,
        "mensagem" => "Erro ao registrar o orçamento."
    ], 500);
}