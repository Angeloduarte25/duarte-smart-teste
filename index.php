<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Duarte Smart | Atendimento Inteligente</title>

    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <main class="chat-container">

        <header class="chat-header">
            <div class="avatar">DS</div>

            <div class="header-info">
                <h1>Duarte Smart</h1>
                <span>Assistente virtual • Online</span>
            </div>
        </header>

        <section id="chat-messages" class="chat-messages">

            <div class="message bot">
                Olá! 👋 Seja bem-vindo à Duarte Smart!
                <br><br>
                Sou seu assistente virtual.
                Para começarmos, qual é o seu nome?
            </div>

        </section>

        <form id="chat-form" class="chat-input">

            <input
                type="text"
                id="mensagem"
                placeholder="Digite sua mensagem..."
                autocomplete="off"
                required
            >

            <button type="submit">Enviar</button>

        </form>

    </main>

    <script src="js/script.js"></script>

</body>
</html>