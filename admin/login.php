<?php

// ==========================================
// DUARTE SMART
// Autenticação administrativa
// ==========================================

session_start();

require_once __DIR__ . "/../conexao.php";

// Função para retornar erros de login
function erroLogin($mensagem) {

    $_SESSION["erro_login"] = $mensagem;

    header("Location: index.php");

    exit;
}

// Permitir somente o método POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: index.php");

    exit;
}

// Validar token de segurança
$token = $_POST["csrf_token"] ?? "";

if (
    !is_string($token) ||
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {

    erroLogin("Solicitação inválida. Tente novamente.");
}

// Receber os dados
$email = trim((string) ($_POST["email"] ?? ""));
$senha = (string) ($_POST["senha"] ?? "");

// Validar os campos
if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    $senha === "" ||
    strlen($email) > 150 ||
    strlen($senha) > 1024
) {

    erroLogin("Informe um e-mail e uma senha válidos.");
}

// Limitar tentativas na sessão
$tentativas = $_SESSION["tentativas_login"] ?? 0;
$bloqueio = $_SESSION["bloqueio_login"] ?? 0;

if ($bloqueio > time()) {

    erroLogin(
        "Muitas tentativas. Aguarde 5 minutos."
    );
}

if ($bloqueio > 0 && $bloqueio <= time()) {

    $_SESSION["tentativas_login"] = 0;
    $_SESSION["bloqueio_login"] = 0;

    $tentativas = 0;
}

try {

    // Consultar usuário no banco de dados
    $consulta = $conexao->prepare(
        "SELECT id, nome, email, senha, perfil, ativo
         FROM usuarios
         WHERE email = :email
         LIMIT 1"
    );

    $consulta->execute([
        "email" => $email
    ]);

    $usuario = $consulta->fetch();

    // Verificar usuário, senha e permissão
    if (
        !$usuario ||
        !password_verify($senha, $usuario["senha"]) ||
        (int) $usuario["ativo"] !== 1 ||
        $usuario["perfil"] !== "admin"
    ) {

        $_SESSION["tentativas_login"] = $tentativas + 1;

        if ($_SESSION["tentativas_login"] >= 5) {

            $_SESSION["bloqueio_login"] = time() + 300;

            erroLogin(
                "Muitas tentativas. Aguarde 5 minutos."
            );
        }

        erroLogin("E-mail ou senha incorretos.");
    }

    // Renovar identificação da sessão
    session_regenerate_id(true);

    // Registrar usuário autenticado
    $_SESSION["usuario_id"] = $usuario["id"];

    $_SESSION["usuario_nome"] = $usuario["nome"];

    $_SESSION["usuario_email"] = $usuario["email"];

    $_SESSION["usuario_perfil"] = $usuario["perfil"];

    $_SESSION["ultimo_acesso"] = time();

    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

    // Limpar tentativas anteriores
    unset(
        $_SESSION["tentativas_login"],
        $_SESSION["bloqueio_login"],
        $_SESSION["erro_login"]
    );

    // Encaminhar para o painel
    header("Location: dashboard.php");

    exit;

} catch (Throwable $e) {

    error_log($e->getMessage());

    erroLogin(
        "Não foi possível acessar o sistema. Tente novamente."
    );
}