<?php
// ============================================
// config/database.php
// Configuração da conexão com o banco de dados
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'oficina_ac');

function conectar() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('<div style="color:red;padding:20px;font-family:sans-serif;">
            <strong>Erro de conexão:</strong> ' . $conn->connect_error . '
            <br><small>Verifique se o MySQL está rodando no Laragon.</small>
        </div>');
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}
