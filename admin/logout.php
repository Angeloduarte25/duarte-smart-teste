<?php

// ==========================================
// DUARTE SMART
// Encerramento da sessão administrativa
// ==========================================

session_start();

// Impedir armazenamento em cache
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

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

    http_response_code(403);

    exit("Solicitação inválida.");
}

// Limpar todos os dados da sessão
$_SESSION = [];

// Remover o cookie da sessão
if (ini_get("session.use_cookies")) {

    $parametros = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $parametros["path"],
        $parametros["domain"],
        $parametros["secure"],
        $parametros["httponly"]
    );
}

// Destruir a sessão
session_destroy();

// Retornar para a tela de login
header("Location: index.php");

exit;