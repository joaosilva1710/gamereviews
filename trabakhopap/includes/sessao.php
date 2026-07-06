<?php
// ============================================
// Funções de Sessão e Autenticação
// ============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function estaLogado() {
    return isset($_SESSION['utilizador_id']);
}

function utilizadorAtual() {
    return $_SESSION ?? null;
}

function requerLogin() {
    if (!estaLogado()) {
        header("Location: login.php");
        exit();
    }
}

function eAdmin() {
    return isset($_SESSION['tipo']) && $_SESSION['tipo'] === 'admin';
}

function eEmpresa() {
    return isset($_SESSION['tipo']) && $_SESSION['tipo'] === 'empresa';
}

function eEmpresaOuAdmin() {
    return isset($_SESSION['tipo']) && in_array($_SESSION['tipo'], ['admin', 'empresa']);
}

// Verifica se a conta está verificada (admins contam sempre como verificados)
function eVerificado() {
    if (eAdmin()) return true;
    return isset($_SESSION['verificado']) && $_SESSION['verificado'] == 1;
}

// Qualquer empresa (verificada ou não) pode publicar jogos. Admin também.
function podePublicarJogos() {
    return eEmpresaOuAdmin();
}

// Só empresas VERIFICADAS (ou admin) podem publicar notícias
function podePublicarNoticias() {
    return eAdmin() || (eEmpresa() && eVerificado());
}

function requerAdmin() {
    requerLogin();
    if (!eAdmin()) {
        header("Location: index.php");
        exit();
    }
}
?>
