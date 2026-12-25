<?php

// ==========================================
// DUARTE SMART
// Cadastro inicial dos serviços
// ==========================================

require_once __DIR__ . "/conexao.php";

header("Content-Type: text/plain; charset=UTF-8");

// Organizar os serviços por categoria
$categorias = [
    "Assistência técnica" => $assistencia,
    "Serviços gráficos" => $grafica,
    "Produtos personalizados" => $personalizados
];

$cadastrados = 0;
$existentes = 0;

try {

    $conexao->beginTransaction();

    $verificar = $conexao->prepare(
        "SELECT id FROM servicos
         WHERE nome = :nome
         AND categoria = :categoria"
    );

    $inserir = $conexao->prepare(
        "INSERT INTO servicos
        (nome, categoria, valor, ativo)
        VALUES
        (:nome, :categoria, :valor, 1)"
    );

    foreach ($categorias as $categoria => $servicos) {

        foreach ($servicos as $nome => $valor) {

            $verificar->execute([
                "nome" => $nome,
                "categoria" => $categoria
            ]);

            if ($verificar->fetch()) {

                $existentes++;

                continue;
            }

            $inserir->execute([
                "nome" => $nome,
                "categoria" => $categoria,
                "valor" => $valor
            ]);

            $cadastrados++;
        }
    }

    $conexao->commit();

    echo "DUARTE SMART\n\n";

    echo "Cadastro realizado com sucesso!\n\n";

    echo "Novos serviços: $cadastrados\n";

    echo "Serviços já existentes: $existentes\n";

    $total = $conexao->query(
        "SELECT COUNT(*) FROM servicos"
    )->fetchColumn();

    echo "Total de serviços no banco: $total\n";

} catch (Throwable $e) {

    if ($conexao->inTransaction()) {
        $conexao->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo "Erro ao cadastrar os serviços.";
}