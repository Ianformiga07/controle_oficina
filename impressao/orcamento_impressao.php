<?php
// orcamento_impressao.php - Orçamento para impressão
require_once '../config/session.php';
require_once '../config/database.php';
requerLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: /oficina_ac/orcamentos.php'); exit; }

$conn = conectar();
$orc = $conn->query("SELECT o.*, u.nome as vendedor FROM orcamentos o LEFT JOIN usuarios u ON u.id = o.usuario_id WHERE o.id = $id")->fetch_assoc();
if (!$orc) { die('Orçamento não encontrado.'); }

$itens = $conn->query("SELECT i.*, p.nome as peca_nome, p.codigo FROM itens_orcamento i JOIN pecas p ON p.id = i.peca_id WHERE i.orcamento_id = $id");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Orçamento #<?= $orc['id'] ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: white; color: #111; }
        .font-display { font-family: 'Rajdhani', sans-serif; }
        @media print { .no-print { display: none !important; } }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        thead th { background: #f3f4f6; font-weight: 600; font-size: 12px; text-transform: uppercase; }
    </style>
</head>
<body class="p-8 max-w-2xl mx-auto">
    <div class="no-print flex gap-3 mb-6">
        <button onclick="window.print()" class="px-5 py-2 rounded-lg text-white text-sm font-medium" style="background:#2563eb;"><i class="fa-solid fa-print"></i> Imprimir</button>
        <button onclick="window.close()" class="px-5 py-2 rounded-lg text-slate-500 text-sm font-medium border">Fechar</button>
    </div>

    <!-- Cabeçalho -->
    <div class="flex items-start justify-between mb-8 pb-6 border-b-2 border-gray-800">
        <div>
            <div class="font-display text-4xl font-bold tracking-wider">OFICINA<span style="color:#2563eb;">AC</span></div>
            <div class="text-sm text-slate-500 mt-1">Sistema de Controle de Estoque</div>
        </div>
        <div class="text-right">
            <div class="font-display text-2xl font-bold">ORÇAMENTO</div>
            <div class="text-slate-500 text-sm">#<?= str_pad($orc['id'], 5, '0', STR_PAD_LEFT) ?></div>
            <div class="text-slate-500 text-sm"><?= date('d/m/Y H:i', strtotime($orc['criado_em'])) ?></div>
        </div>
    </div>

    <!-- Validade -->
    <div class="mb-4 px-4 py-2 rounded" style="background:#f0f9ff; border:1px solid #bae6fd;">
        <span class="text-xs text-blue-600 font-medium">ℹ️ Orçamento válido por 7 dias a partir da data de emissão.</span>
    </div>

    <!-- Dados -->
    <div class="grid grid-cols-2 gap-4 mb-6 text-sm">
        <div>
            <span class="text-slate-500 text-xs uppercase">Cliente</span>
            <div class="font-medium"><?= htmlspecialchars($orc['cliente']) ?></div>
        </div>
        <div>
            <span class="text-slate-500 text-xs uppercase">Elaborado por</span>
            <div class="font-medium"><?= htmlspecialchars($orc['vendedor']) ?></div>
        </div>
        <?php if ($orc['observacao']): ?>
        <div class="col-span-2">
            <span class="text-slate-500 text-xs uppercase">Observação</span>
            <div class="text-sm text-slate-400"><?= nl2br(htmlspecialchars($orc['observacao'])) ?></div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Itens -->
    <table class="mb-6">
        <thead>
            <tr>
                <th>Código</th>
                <th>Descrição</th>
                <th class="text-center">Qtd</th>
                <th class="text-right">Vl. Unit.</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($item = $itens->fetch_assoc()): ?>
        <tr>
            <td class="text-xs text-slate-500 font-mono"><?= htmlspecialchars($item['codigo']) ?></td>
            <td><?= htmlspecialchars($item['peca_nome']) ?></td>
            <td class="text-center"><?= $item['quantidade'] ?></td>
            <td class="text-right"><?= formatarDinheiro($item['valor_unitario']) ?></td>
            <td class="text-right font-medium"><?= formatarDinheiro($item['subtotal']) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <!-- Total -->
    <div class="flex justify-end mb-8">
        <div class="text-right">
            <div class="flex gap-8 items-center py-3 border-t-2 border-b-2 border-gray-800">
                <span class="font-display text-xl font-bold">TOTAL ESTIMADO</span>
                <span class="font-display text-2xl font-bold"><?= formatarDinheiro($orc['total']) ?></span>
            </div>
        </div>
    </div>

    <!-- Assinatura -->
    <div class="grid grid-cols-2 gap-8 mt-12">
        <div class="text-center">
            <div class="border-t border-gray-400 pt-2 text-xs text-slate-500">Assinatura do Cliente</div>
        </div>
        <div class="text-center">
            <div class="border-t border-gray-400 pt-2 text-xs text-slate-500">Responsável Técnico</div>
        </div>
    </div>

    <div class="border-t mt-8 pt-4 text-center text-xs text-slate-500">
        <p>OficinaAC — Ar-Condicionado Automotivo · <?= date('Y') ?></p>
    </div>
</body>
</html>
