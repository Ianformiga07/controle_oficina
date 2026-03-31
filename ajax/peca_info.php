<?php
// ajax/peca_info.php - Retorna dados de uma peça via AJAX (JSON)
require_once '../config/session.php';
require_once '../config/database.php';

header('Content-Type: application/json');

if (!autenticado()) {
    echo json_encode(['erro' => 'Não autorizado']);
    exit;
}

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    echo json_encode(['erro' => 'ID inválido']);
    exit;
}

$conn = conectar();
$res = $conn->query("SELECT id, nome, codigo, valor_venda, quantidade FROM pecas WHERE id = $id");
$peca = $res->fetch_assoc();
$conn->close();

if (!$peca) {
    echo json_encode(['erro' => 'Peça não encontrada']);
    exit;
}

echo json_encode($peca);
