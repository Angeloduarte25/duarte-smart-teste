<?php

// ==========================================
// DUARTE SMART
// Processamento do atendimento inteligente
// ==========================================

require_once __DIR__ . "/config.php";

header("Content-Type: application/json; charset=UTF-8");

// Receber a solicitação do cliente
$acao = $_POST["acao"] ?? $_GET["acao"] ?? "";

// Formatar valores em reais
function formatarValor($valor) {
    return "R$ " . number_format($valor, 2, ",", ".");
}

// Formatar os valores dos serviços
function listarServicos($servicos) {
    $lista = [];

    foreach ($servicos as $nome => $valor) {
        $lista[] = [
            "servico" => $nome,
            "valor" => formatarValor($valor)
        ];
    }

    return $lista;
}

// Gerar link para o WhatsApp
function gerarWhatsApp($numero, $mensagem) {
    $numero = preg_replace("/\D/", "", $numero);

    if ($numero === "") {
        return null;
    }

    return "https://wa.me/" . $numero .
        "?text=" . rawurlencode($mensagem);
}

// Processar as opções de atendimento
switch ($acao) {

    case "assistencia":
        $resposta = [
            "titulo" => "🖥️ Assistência técnica",
            "mensagem" => "Confira nossos serviços técnicos:",
            "servicos" => listarServicos($assistencia)
        ];
        break;

    case "grafica":
        $resposta = [
            "titulo" => "🖨️ Serviços gráficos",
            "mensagem" => "Confira nossos serviços gráficos:",
            "servicos" => listarServicos($grafica)
        ];
        break;

    case "personalizados":
        $resposta = [
            "titulo" => "🎁 Produtos personalizados",
            "mensagem" => "Confira nossos produtos:",
            "servicos" => listarServicos($personalizados)
        ];
        break;

    case "valores":
        $resposta = [
            "titulo" => "💰 Tabela de valores",
            "assistencia" => listarServicos($assistencia),
            "grafica" => listarServicos($grafica),
            "personalizados" => listarServicos($personalizados)
        ];
        break;

    case "duvidas":
        $resposta = [
            "titulo" => "❓ Dúvidas frequentes",
            "mensagem" => "Como podemos ajudar?",
            "opcoes" => [
                "Formas de pagamento",
                "Prazo de entrega",
                "Horário de atendimento",
                "Garantia dos serviços"
            ]
        ];
        break;

    // Atendimento humano pelo WhatsApp
    case "whatsapp":

        $nome = trim($_POST["nome"] ?? $_GET["nome"] ?? "");

        $mensagem = "Olá! Vim pelo assistente virtual " .
            $empresa . ".\n\n";

        if ($nome !== "") {
            $mensagem .= "Meu nome é " . $nome . ".\n\n";
        }

        $mensagem .= "Gostaria de falar com um atendente.";

        $resposta = [
            "titulo" => "💬 Atendimento humano",
            "mensagem" => "Fale diretamente com nosso atendente.",
            "url" => gerarWhatsApp($whatsapp, $mensagem)
        ];
        break;

    // Gerar orçamento para o WhatsApp
    case "orcamento":

        $nome = trim($_POST["nome"] ?? "");
        $servico = trim($_POST["servico"] ?? "");

        $quantidade = filter_var(
            $_POST["quantidade"] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1, "max_range" => 100000]]
        );

        // Consultar os preços oficiais do sistema
        $catalogo = array_merge(
            $assistencia,
            $grafica,
            $personalizados
        );

        // Validar as informações recebidas
        if (
            $nome === "" ||
            !isset($catalogo[$servico]) ||
            $quantidade === false
        ) {
            http_response_code(400);

            $resposta = [
                "status" => "erro",
                "mensagem" => "Dados do orçamento inválidos."
            ];

            break;
        }

        $valorUnitario = $catalogo[$servico];
        $total = $valorUnitario * $quantidade;

        // Preparar mensagem do WhatsApp
        $mensagem = "📋 *SOLICITAÇÃO DE ORÇAMENTO*\n\n";

        $mensagem .= "*" . $empresa . "*\n\n";

        $mensagem .= "Olá! Vim pelo assistente virtual.\n\n";

        $mensagem .= "*Cliente:* " . $nome . "\n";
        $mensagem .= "*Serviço:* " . $servico . "\n";
        $mensagem .= "*Quantidade:* " . $quantidade . "\n";

        $mensagem .= "*Valor unitário:* " .
            formatarValor($valorUnitario) . "\n";

        $mensagem .= "*Total estimado:* " .
            formatarValor($total) . "\n\n";

        $mensagem .= "Gostaria de confirmar meu orçamento ";
        $mensagem .= "e prosseguir com o atendimento.";

        $resposta = [
            "status" => "sucesso",
            "titulo" => "📋 Resumo do orçamento",
            "cliente" => $nome,
            "servico" => $servico,
            "quantidade" => $quantidade,
            "valor_unitario" => formatarValor($valorUnitario),
            "total" => formatarValor($total),
            "mensagem" => $mensagem,
            "url" => gerarWhatsApp($whatsapp, $mensagem)
        ];
        break;

    case "localizacao":
        $resposta = [
            "titulo" => "📍 Nossa localização",
            "endereco" => $endereco,
            "url" => $endereco !== ""
                ? "https://www.google.com/maps/search/?api=1&query=" .
                    urlencode($endereco)
                : null
        ];
        break;

    default:
        $resposta = [
            "status" => "online",
            "empresa" => $empresa,
            "mensagem" => "Sistema Duarte Smart funcionando!"
        ];
        break;
}

// Enviar a resposta para o JavaScript
echo json_encode(
    $resposta,
    JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
);