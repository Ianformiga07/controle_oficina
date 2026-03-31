<?php
// ============================================
// config/session.php
// Gerenciamento de sessão e funções auxiliares
// ============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verifica se o usuário está logado
function autenticado() {
    return isset($_SESSION['usuario_id']);
}

// Redireciona para login se não estiver logado
function requerLogin() {
    if (!autenticado()) {
        header('Location: /oficina_ac/login.php');
        exit;
    }
}

// Formata valor em reais
function formatarDinheiro($valor) {
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

// Formata data
function formatarData($data) {
    return date('d/m/Y H:i', strtotime($data));
}

// Mensagens flash
function setMensagem($tipo, $texto) {
    $_SESSION['msg_tipo'] = $tipo;
    $_SESSION['msg_texto'] = $texto;
}

function getMensagem() {
    if (isset($_SESSION['msg_texto'])) {
        $tipo = $_SESSION['msg_tipo'];
        $texto = $_SESSION['msg_texto'];
        unset($_SESSION['msg_tipo'], $_SESSION['msg_texto']);
        return ['tipo' => $tipo, 'texto' => $texto];
    }
    return null;
}
