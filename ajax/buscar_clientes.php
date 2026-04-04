<?php
// ajax/buscar_clientes.php — Autocomplete de clientes
require_once '../config/session.php';
require_once '../config/database.php';

if (!autenticado()) {
    http_response_code(403);
    echo json_encode([]);
    exit;
}

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 1) {
    echo json_encode([]);
    exit;
}

$conn = conectar();
$safe = $conn->real_escape_string($q);
$res = $conn->query(
    "SELECT id, nome, telefone, cpf_cnpj FROM clientes
     WHERE nome LIKE '%$safe%' OR telefone LIKE '%$safe%' OR cpf_cnpj LIKE '%$safe%'
     ORDER BY nome ASC LIMIT 8"
);

$clientes = [];
while ($row = $res->fetch_assoc()) {
    $clientes[] = $row;
}
$conn->close();

header('Content-Type: application/json');
echo json_encode($clientes);
