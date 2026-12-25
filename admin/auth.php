<?php

// ==========================================
// DUARTE SMART
// Proteção das páginas administrativas
// ==========================================

// Iniciar sessão, caso ainda não exista
if (session_status() !== PHP_SESSION_ACTIVE) {

    session_start();
}

// Impedir armazenamento das páginas no cache
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

// Verificar se o usuário está autenticado
if (
    empty($_SESSION["usuario_id"]) ||
    ($_SESSION["usuario_perfil"] ?? "") !== "admin"
) {

    header("Location: index.php");

    exit;
}

// Tempo máximo de inatividade: 30 minutos
$tempoLimite = 1800;

$ultimoAcesso = $_SESSION["ultimo_acesso"] ?? 0;

// Verificar se a sessão expirou
if (
    $ultimoAcesso === 0 ||
    (time() - $ultimoAcesso) >= $tempoLimite
) {

    $_SESSION = [];

    session_regenerate_id(true);

    $_SESSION["erro_login"] =
        "Sua sessão expirou. Entre novamente.";

    header("Location: index.php");

    exit;
}

// Atualizar horário da última atividade
$_SESSION["ultimo_acesso"] = time();

// Dados do administrador autenticado
$usuarioId = $_SESSION["usuario_id"];

$usuarioNome = $_SESSION["usuario_nome"] ?? "";

$usuarioEmail = $_SESSION["usuario_email"] ?? "";

$usuarioPerfil = $_SESSION["usuario_perfil"];