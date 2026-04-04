<?php
// historico.php - Histórico de movimentações
require_once '../config/session.php';
require_once '../config/database.php';
requerLogin();

$conn = conectar();
$tituloPagina = 'Histórico';

// Filtros
$filtroTipo  = $_GET['tipo'] ?? '';
$filtroPeca  = trim($_GET['peca'] ?? '');
$filtroData  = $_GET['data'] ?? '';

$where = ['1=1'];
if ($filtroTipo && in_array($filtroTipo, ['entrada','saida'])) {
    $where[] = "m.tipo = '$filtroTipo'";
}
if ($filtroPeca) {
    $b = $conn->real_escape_string($filtroPeca);
    $where[] = "(p.nome LIKE '%$b%' OR p.codigo LIKE '%$b%')";
}
if ($filtroData) {
    $d = $conn->real_escape_string($filtroData);
    $where[] = "DATE(m.criado_em) = '$d'";
}
$whereStr = implode(' AND ', $where);

$movs = $conn->query("
    SELECT m.*, p.nome as peca_nome, p.codigo, u.nome as usuario_nome
    FROM movimentacoes m
    JOIN pecas p ON p.id = m.peca_id
    LEFT JOIN usuarios u ON u.id = m.usuario_id
    WHERE $whereStr
    ORDER BY m.criado_em DESC
    LIMIT 200
");

include '../includes/header.php';
?>

<!-- Filtros -->
<div class="card rounded-xl p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs text-slate-500 mb-1">Tipo</label>
            <select name="tipo" class="px-3 py-2 rounded-lg text-sm w-36">
                <option value="">Todos</option>
                <option value="entrada" <?= $filtroTipo=='entrada'?'selected':'' ?>>Entrada</option>
                <option value="saida" <?= $filtroTipo=='saida'?'selected':'' ?>>Saída</option>
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Peça</label>
            <input type="text" name="peca" value="<?= htmlspecialchars($filtroPeca) ?>" placeholder="Nome ou código..."
                class="px-3 py-2 rounded-lg text-sm w-48">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Data</label>
            <input type="date" name="data" value="<?= htmlspecialchars($filtroData) ?>"
                class="px-3 py-2 rounded-lg text-sm">
        </div>
        <button type="submit" class="btn-primary px-5 py-2 rounded-lg text-sm text-white font-medium">Filtrar</button>
        <a href="/oficina_ac/pages/historico.php" class="px-5 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-900" style="background:#f1f5f9; border:1px solid #cbd5e1;">Limpar</a>
    </form>
</div>

<!-- Tabela -->
<div class="card rounded-xl overflow-hidden">
    <div class="px-5 py-4 border-b" style="border-color:#d1e3f5;">
        <h2 class="font-display text-lg font-bold text-slate-800">Histórico de Movimentações</h2>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-slate-500 uppercase tracking-wider">
                <th class="px-5 py-3">#</th>
                <th class="px-5 py-3">Tipo</th>
                <th class="px-5 py-3">Peça</th>
                <th class="px-5 py-3 text-center">Qtd</th>
                <th class="px-5 py-3">Observação</th>
                <th class="px-5 py-3">Usuário</th>
                <th class="px-5 py-3">Data/Hora</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $total = 0;
        while ($m = $movs->fetch_assoc()):
            $total++;
        ?>
        <tr>
            <td class="px-5 py-3 text-slate-500 text-xs"><?= $m['id'] ?></td>
            <td class="px-5 py-3">
                <span class="px-2 py-0.5 rounded text-xs font-medium
                    <?= $m['tipo']=='entrada' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                    <?= $m['tipo']=='entrada' ? '<i class="fa-solid fa-arrow-up me-1"></i>Entrada' : '<i class="fa-solid fa-arrow-down me-1"></i>Saída' ?>
                </span>
            </td>
            <td class="px-5 py-3">
                <div class="text-slate-700"><?= htmlspecialchars($m['peca_nome']) ?></div>
                <div class="text-xs text-slate-500 font-mono"><?= htmlspecialchars($m['codigo']) ?></div>
            </td>
            <td class="px-5 py-3 text-center font-bold <?= $m['tipo']=='entrada' ? 'text-green-400' : 'text-red-400' ?>">
                <?= $m['tipo']=='entrada' ? '+' : '-' ?><?= $m['quantidade'] ?>
            </td>
            <td class="px-5 py-3 text-slate-500 text-xs"><?= htmlspecialchars($m['observacao'] ?: '—') ?></td>
            <td class="px-5 py-3 text-slate-500 text-xs"><?= htmlspecialchars($m['usuario_nome'] ?? '—') ?></td>
            <td class="px-5 py-3 text-slate-500 text-xs"><?= formatarData($m['criado_em']) ?></td>
        </tr>
        <?php endwhile; ?>
        <?php if ($total === 0): ?>
        <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">Nenhuma movimentação encontrada.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
