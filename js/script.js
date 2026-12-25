const chat = document.getElementById("chat-messages");
const form = document.getElementById("chat-form");
const input = document.getElementById("mensagem");

let nomeCliente = "";
let consultando = false;
let orcamento = null;
let aguardandoQuantidade = false;

// ========================================
// DUARTE SMART
// Sistema de Atendimento Inteligente
// ========================================

// Adicionar mensagens na conversa
function adicionarMensagem(texto, tipo = "bot") {
    const mensagem = document.createElement("div");

    mensagem.className = "message " + tipo;
    mensagem.textContent = texto;
    mensagem.style.whiteSpace = "pre-line";

    chat.appendChild(mensagem);
    chat.scrollTop = chat.scrollHeight;

    return mensagem;
}

// Desativar botões anteriores
function desativarBotoes() {
    chat.querySelectorAll(".menu-button").forEach(botao => {
        botao.disabled = true;
        botao.style.opacity = "0.6";
    });
}

// Criar botões interativos
function criarMenu(texto, opcoes) {
    desativarBotoes();

    const mensagem = adicionarMensagem(texto);

    opcoes.forEach(opcao => {
        const botao = document.createElement("button");

        botao.type = "button";
        botao.className = "menu-button";
        botao.textContent = opcao.texto;

        botao.addEventListener("click", () => {
            if (consultando) return;

            desativarBotoes();

            adicionarMensagem(opcao.texto, "user");

            opcao.acao();
        });

        mensagem.appendChild(botao);
    });

    chat.scrollTop = chat.scrollHeight;
}

// Comunicação com o servidor PHP
async function consultarAPI(acao) {
    consultando = true;

    const carregando = adicionarMensagem(
        "⏳ Consultando informações..."
    );

    try {
        const resposta = await fetch(
            "atendimento.php?acao=" +
            encodeURIComponent(acao),
            { cache: "no-store" }
        );

        if (!resposta.ok) {
            throw new Error("Erro no servidor");
        }

        const dados = await resposta.json();

        return dados;

    } catch (erro) {
        console.error(erro);

        criarMenu(
            "⚠️ Não foi possível consultar as informações. Tente novamente.",
            [voltar()]
        );

        return null;

    } finally {
        carregando.remove();
        consultando = false;
    }
}

// Menu principal
function menuPrincipal() {
    orcamento = null;
    aguardandoQuantidade = false;
    criarMenu(
        "Como podemos ajudar você hoje?",
        [
            {
                texto: "🖥️ Assistência técnica",
                acao: menuTecnico
            },
            {
                texto: "🖨️ Serviços gráficos",
                acao: menuGrafica
            },
            {
                texto: "🎁 Produtos personalizados",
                acao: menuPersonalizados
            },
            {
                texto: "💰 Consultar valores",
                acao: menuValores
            },
            {
                texto: "❓ Dúvidas frequentes",
                acao: menuDuvidas
            },
            {
                texto: "📍 Nossa localização",
                acao: localizacao
            },
            {
                texto: "👨‍💻 Falar com atendente",
                acao: () => atendente()
            }
        ]
    );
}

// Consultar serviços e preços no PHP
async function exibirServicos(categoria) {
    const dados = await consultarAPI(categoria);

    if (!dados) return;

    if (!Array.isArray(dados.servicos)) {
        criarMenu(
            "Não foi possível localizar os serviços desta categoria.",
            [voltar()]
        );
        return;
    }

    const texto = dados.titulo + "\n\nSelecione o serviço desejado:";
    const opcoes = dados.servicos.map(item => ({
        texto: item.servico + " — " + item.valor,
        acao: () => detalhes(item.servico, item.valor)
    }));

    opcoes.push({
        texto: "👨‍💻 Falar com atendente",
        acao: () => atendente()
    });

    opcoes.push(voltar());

    criarMenu(texto, opcoes);
}

// Assistência técnica
function menuTecnico() {
    exibirServicos("assistencia");
}

// Serviços gráficos
function menuGrafica() {
    exibirServicos("grafica");
}

// Produtos personalizados
function menuPersonalizados() {
    exibirServicos("personalizados");
}

// Menu de consulta de valores
function menuValores() {
    criarMenu(
        "💰 Qual categoria deseja consultar?",
        [
            {
                texto: "🖥️ Assistência técnica",
                acao: menuTecnico
            },
            {
                texto: "🖨️ Serviços gráficos",
                acao: menuGrafica
            },
            {
                texto: "🎁 Produtos personalizados",
                acao: menuPersonalizados
            },
            voltar()
        ]
    );
}

// Detalhes do serviço selecionado
function moeda(centavos) {
    return (centavos / 100).toLocaleString("pt-BR", {
        style: "currency", currency: "BRL"
    });
}

function detalhes(servico, valor) {
    const preco = String(valor).replace(/R\$\s*/g, "").trim();
    if (!/^\d{1,3}(?:\.\d{3})*,\d{2}$|^\d+,\d{2}$/.test(preco)) {
        criarMenu("Consulte o atendente para o valor deste serviço.", [
            { texto: "💬 Solicitar orçamento", acao: () => atendente(servico, valor) },
            voltar()
        ]);
        return;
    }
    const centavos = Math.round(Number(preco.replace(/\./g, "").replace(",", ".")) * 100);
    if (!Number.isSafeInteger(centavos) || centavos < 0) {
        criarMenu("Valor indisponível. Consulte o atendente.", [voltar()]);
        return;
    }
    orcamento = { servico, centavos, quantidade: 1 };
    solicitarQuantidade();
}

function solicitarQuantidade() {
    aguardandoQuantidade = true;
    criarMenu("📋 " + orcamento.servico + "\nValor unitário: " + moeda(orcamento.centavos) +
        "\n\nDigite a quantidade desejada no campo de mensagem.", [voltar()]);
    input.focus();
}

function resumoOrcamento() {
    aguardandoQuantidade = false;
    const { servico, centavos, quantidade } = orcamento;
    const total = moeda(centavos * quantidade);
    criarMenu("📋 RESUMO DO ORÇAMENTO\n\nCliente: " + nomeCliente +
        "\nServiço: " + servico + "\nQuantidade: " + quantidade +
        "\nValor unitário: " + moeda(centavos) + "\n\n💰 Total estimado: " + total +
        "\n\nValor sujeito à confirmação do atendente.", [
        { texto: "💬 Enviar orçamento pelo WhatsApp", acao: registrarOrcamento },
        { texto: "✏️ Alterar quantidade", acao: solicitarQuantidade },
        voltar()
    ]);
}

// Registrar orçamento antes de encaminhar ao WhatsApp
async function registrarOrcamento() {
    if (consultando || !orcamento) return;
    const pedido = orcamento;
    if (!pedido.registro) {
        consultando = true;
        const carregando = adicionarMensagem("⏳ Registrando orçamento...");
        try {
            const resposta = await fetch("salvar_orcamento.php", {
                method: "POST",
                body: new URLSearchParams({
                    nome: nomeCliente,
                    servico: pedido.servico,
                    quantidade: String(pedido.quantidade)
                })
            });
            const dados = await resposta.json();
            if (!resposta.ok || dados.sucesso !== true || !dados.protocolo) {
                throw new Error(dados.mensagem || "Falha no registro.");
            }
            pedido.registro = dados;
        } catch (erro) {
            console.error(erro);
            criarMenu("⚠️ Não foi possível confirmar o registro. " +
                "Consulte o atendente antes de tentar novamente, para evitar duplicidade.", [
                { texto: "👨‍💻 Falar com atendente", acao: () => atendente() },
                voltar()
            ]);
            return;
        } finally {
            carregando.remove();
            consultando = false;
        }
    }
    const dados = pedido.registro;
    criarMenu("✅ Orçamento registrado com sucesso!\n\nProtocolo: " + dados.protocolo +
        "\nCliente: " + dados.cliente + "\nServiço: " + dados.servico +
        "\nQuantidade: " + dados.quantidade + "\nValor unitário: R$ " + dados.valor_unitario +
        "\nTotal: R$ " + dados.valor_total + "\n\nAguardando confirmação do atendente.", [
        { texto: "💬 Encaminhar ao WhatsApp", acao: () => atendente(
            dados.servico, "R$ " + dados.valor_unitario, dados.quantidade,
            "R$ " + dados.valor_total, dados.protocolo) },
        voltar()
    ]);
}

// Dúvidas frequentes
function menuDuvidas() {
    criarMenu(
        "❓ Selecione sua dúvida:",
        [
            {
                texto: "Qual o prazo de entrega?",
                acao: () => resposta(
                    "O prazo depende do serviço e da disponibilidade."
                )
            },
            {
                texto: "Quais as formas de pagamento?",
                acao: () => resposta(
                    "Consulte nosso atendente para verificar as formas de pagamento disponíveis."
                )
            },
            {
                texto: "Como solicitar um orçamento?",
                acao: () => resposta(
                    "Escolha o serviço desejado ou fale diretamente com nosso atendente."
                )
            },
            {
                texto: "Qual o horário de atendimento?",
                acao: () => resposta(
                    "Consulte nosso atendente para confirmar o horário de funcionamento."
                )
            },
            voltar()
        ]
    );
}

// Responder dúvidas
function resposta(texto) {
    criarMenu(texto, [
        {
            texto: "❓ Outras dúvidas",
            acao: menuDuvidas
        },
        {
            texto: "👨‍💻 Falar com atendente",
            acao: () => atendente()
        },
        voltar()
    ]);
}

// Abrir links externos permitidos
function abrirLink(url, dominios) {
    try {
        const destino = new URL(url);

        if (
            destino.protocol !== "https:" ||
            !dominios.includes(destino.hostname)
        ) {
            throw new Error("Link inválido");
        }

        window.open(
            destino.href,
            "_blank",
            "noopener,noreferrer"
        );

    } catch (erro) {
        adicionarMensagem(
            "⚠️ O endereço de redirecionamento não está configurado corretamente."
        );
    }
}

// Localização pelo Google Maps
async function localizacao() {
    const dados = await consultarAPI("localizacao");

    if (!dados) return;

    if (!dados.url) {
        criarMenu(
            "📍 Nosso endereço ainda está sendo configurado.",
            [voltar()]
        );
        return;
    }

    criarMenu(
        "📍 Nossa localização\n\n" +
        (dados.endereco || "") +
        "\n\nClique abaixo para abrir o mapa.",
        [
            {
                texto: "🗺️ Abrir Google Maps",
                acao: () => {
                    abrirLink(dados.url, [
                        "www.google.com",
                        "google.com",
                        "maps.google.com",
                        "maps.app.goo.gl"
                    ]);

                    menuPrincipal();
                }
            },
            voltar()
        ]
    );
}

// Atendimento humano pelo WhatsApp
async function atendente(servico = "", valor = "", quantidade = null, total = "", protocolo = "") {
    const dados = await consultarAPI("whatsapp");

    if (!dados) {
        if (protocolo) criarMenu("Orçamento já registrado: " + protocolo, [
            { texto: "Tentar abrir WhatsApp novamente", acao: () => atendente(servico, valor, quantidade, total, protocolo) }, voltar()
        ]);
        return;
    }

    if (!dados.url) {
        criarMenu(
            "💬 Nosso número de WhatsApp ainda está sendo configurado.",
            [voltar()]
        );
        return;
    }

    let mensagem = servico
        ? "📋 SOLICITAÇÃO DE ORÇAMENTO"
        : "💬 SOLICITAÇÃO DE ATENDIMENTO";

    mensagem += "\n\nOlá! Vim pelo assistente virtual Duarte Smart.";
    mensagem += "\n\nCliente: " + nomeCliente;
    if (protocolo) mensagem += "\nProtocolo: " + protocolo;

    if (servico) {
        mensagem += "\nServiço: " + servico;
        if (quantidade !== null) {
            mensagem += "\nQuantidade: " + quantidade;
        }
        if (valor) mensagem += "\nValor unitário: " + valor;
        if (total) mensagem += "\nTotal estimado: " + total;
    }

    mensagem += servico
        ? "\n\nGostaria de confirmar este orçamento com um atendente."
        : "\n\nGostaria de falar com um atendente.";

    criarMenu(
        "👨‍💻 Atendimento humano\n\n" +
        nomeCliente +
        ", clique abaixo para conversar com nosso atendente.",
        [
            {
                texto: servico ? "💬 Encaminhar orçamento pelo WhatsApp" : "💬 Abrir WhatsApp",
                acao: () => {
                    try {
                        const url = new URL(dados.url);

                        url.searchParams.set(
                            "text",
                            mensagem
                        );

                        abrirLink(url.href, [
                            "wa.me",
                            "api.whatsapp.com",
                            "web.whatsapp.com"
                        ]);

                    } catch (erro) {
                        adicionarMensagem(
                            "⚠️ Link do WhatsApp inválido."
                        );
                    }

                    menuPrincipal();
                }
            },
            voltar()
        ]
    );
}

// Botão de retorno
function voltar() {
    return {
        texto: "↩ Voltar ao menu principal",
        acao: menuPrincipal
    };
}

// Receber mensagens do cliente
form.addEventListener("submit", function(evento) {
    evento.preventDefault();

    if (consultando) return;

    const texto = input.value.trim();

    if (!texto) return;

    adicionarMensagem(texto, "user");

    input.value = "";

    if (nomeCliente === "") {
        nomeCliente = texto;

        adicionarMensagem(
            "Prazer, " + nomeCliente +
            "! 😊 É um prazer atender você."
        );

        menuPrincipal();

    } else if (aguardandoQuantidade && orcamento) {
        const quantidade = Number(texto);
        if (!/^\d+$/.test(texto) || !Number.isSafeInteger(quantidade) ||
            quantidade < 1 || quantidade > 100000 ||
            !Number.isSafeInteger(quantidade * orcamento.centavos)) {
            adicionarMensagem("⚠️ Digite uma quantidade inteira de 1 a 100000.");
            return;
        }
        orcamento.quantidade = quantidade;
        resumoOrcamento();
    } else {
        adicionarMensagem(
            "Por favor, selecione uma das opções do menu."
        );

        menuPrincipal();
    }
});