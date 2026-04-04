<?php
// relatorios.php - Relatórios gerenciais
require_once '../config/session.php';
require_once '../config/database.php';
requerLogin();

$conn = conectar();
$tituloPagina = 'Relatórios';

// Filtro de período
$dataIni = $_GET['data_ini'] ?? date('Y-m-01');
$dataFim = $_GET['data_fim'] ?? date('Y-m-d');

// --- EXPORTAR CSV DE VENDAS ---
if (isset($_GET['exportar']) && $_GET['exportar'] === 'vendas') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="vendas_' . date('Ymd') . '.csv"');
    echo "\xEF\xBB\xBF"; // BOM UTF-8 para Excel
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Cliente', 'Total (R$)', 'Itens', 'Data'], ';');
    $rows = $conn->query("
        SELECT v.id, v.cliente, v.total, COUNT(i.id) as itens, v.criado_em
        FROM vendas v LEFT JOIN itens_venda i ON i.venda_id = v.id
        WHERE DATE(v.criado_em) BETWEEN '$dataIni' AND '$dataFim'
        GROUP BY v.id ORDER BY v.criado_em DESC
    ");
    while ($r = $rows->fetch_assoc()) {
        fputcsv($out, [
            $r['id'],
            $r['cliente'] ?: 'Não informado',
            number_format($r['total'], 2, ',', '.'),
            $r['itens'],
            date('d/m/Y H:i', strtotime($r['criado_em']))
        ], ';');
    }
    fclose($out);
    exit;
}

// --- EXPORTAR CSV DE ESTOQUE ---
if (isset($_GET['exportar']) && $_GET['exportar'] === 'estoque') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="estoque_' . date('Ymd') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Código', 'Nome', 'Qtd Estoque', 'Estoque Mínimo', 'Vl. Compra (R$)', 'Vl. Venda (R$)', 'Vl. Total Estoque (R$)', 'Status'], ';');
    $rows = $conn->query('SELECT * FROM pecas ORDER BY nome');
    while ($r = $rows->fetch_assoc()) {
        $status = $r['quantidade'] == 0 ? 'Sem estoque' : ($r['quantidade'] <= $r['estoque_minimo'] ? 'Estoque baixo' : 'OK');
        fputcsv($out, [
            $r['codigo'],
            $r['nome'],
            $r['quantidade'],
            $r['estoque_minimo'],
            number_format($r['valor_compra'], 2, ',', '.'),
            number_format($r['valor_venda'], 2, ',', '.'),
            number_format($r['quantidade'] * $r['valor_venda'], 2, ',', '.'),
            $status
        ], ';');
    }
    fclose($out);
    exit;
}

// ====== DADOS DOS RELATÓRIOS ======
$di = $conn->real_escape_string($dataIni);
$df = $conn->real_escape_string($dataFim);

// Resumo do período
$resumo = $conn->query("
    SELECT COUNT(*) as total_vendas, COALESCE(SUM(total),0) as faturamento,
           COALESCE(AVG(total),0) as ticket_medio
    FROM vendas WHERE DATE(criado_em) BETWEEN '$di' AND '$df'
")->fetch_assoc();

// Top 10 peças mais vendidas no período
$topPecas = $conn->query("
    SELECT p.nome, p.codigo, SUM(i.quantidade) as total_qty, SUM(i.subtotal) as total_valor
    FROM itens_venda i
    JOIN pecas p ON p.id = i.peca_id
    JOIN vendas v ON v.id = i.venda_id
    WHERE DATE(v.criado_em) BETWEEN '$di' AND '$df'
    GROUP BY p.id ORDER BY total_qty DESC LIMIT 10
");

// Vendas por dia no período
$vendasDia = $conn->query("
    SELECT DATE(criado_em) as dia, COUNT(*) as qtd, SUM(total) as valor
    FROM vendas WHERE DATE(criado_em) BETWEEN '$di' AND '$df'
    GROUP BY dia ORDER BY dia ASC
");
$diasLabels = [];
$diasValores = [];
while ($vd = $vendasDia->fetch_assoc()) {
    $diasLabels[] = date('d/m', strtotime($vd['dia']));
    $diasValores[] = floatval($vd['valor']);
}

// Peças com estoque baixo
$pecasBaixas = $conn->query('SELECT * FROM pecas WHERE quantidade <= estoque_minimo ORDER BY quantidade ASC');

// Entradas x Saídas no período
$movTotais = $conn->query("
    SELECT tipo, SUM(quantidade) as total FROM movimentacoes
    WHERE DATE(criado_em) BETWEEN '$di' AND '$df'
    GROUP BY tipo
")->fetch_all(MYSQLI_ASSOC);
$entradas = 0; $saidas = 0;
foreach ($movTotais as $m) {
    if ($m['tipo'] === 'entrada') $entradas = $m['total'];
    else $saidas = $m['total'];
}

include '../includes/header.php';
?>

<!-- Filtro de período -->
<div class="card rounded-xl p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs text-slate-500 mb-1">Data inicial</label>
            <input type="date" name="data_ini" value="<?= $dataIni ?>" class="px-3 py-2 rounded-lg text-sm">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Data final</label>
            <input type="date" name="data_fim" value="<?= $dataFim ?>" class="px-3 py-2 rounded-lg text-sm">
        </div>
        <button type="submit" class="btn-primary px-5 py-2 rounded-lg text-sm text-white font-medium">Filtrar</button>
        <div class="flex gap-2 ml-auto">
            <a href="?data_ini=<?= $dataIni ?>&data_fim=<?= $dataFim ?>&exportar=vendas"
               class="px-4 py-2 rounded-lg text-sm text-green-600 hover:text-green-800 font-medium flex items-center gap-1"
               style="background:#f0f6ff; border:1px solid #c0d8ef;">
                <i class="fa-solid fa-file-arrow-down"></i> Exportar Vendas CSV
            </a>
            <a href="?exportar=estoque"
               class="px-4 py-2 rounded-lg text-sm text-blue-600 hover:text-blue-800 font-medium flex items-center gap-1"
               style="background:#f0f6ff; border:1px solid #c0d8ef;">
                <i class="fa-solid fa-file-arrow-down"></i> Exportar Estoque CSV
            </a>
        </div>
    </form>
</div>

<!-- Cards de resumo do período -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card rounded-xl p-5">
        <div class="text-2xl mb-2"><i class="fa-solid fa-cart-shopping"></i></div>
        <div class="font-display text-3xl font-bold text-slate-800"><?= $resumo['total_vendas'] ?></div>
        <div class="text-xs text-slate-500 mt-1">Vendas no período</div>
    </div>
    <div class="card rounded-xl p-5">
        <div class="text-2xl mb-2"><i class="fa-solid fa-cash-register"></i></div>
        <div class="font-display text-xl font-bold text-green-400"><?= formatarDinheiro($resumo['faturamento']) ?></div>
        <div class="text-xs text-slate-500 mt-1">Faturamento total</div>
    </div>
    <div class="card rounded-xl p-5">
        <div class="text-2xl mb-2"><i class="fa-solid fa-chart-pie"></i></div>
        <div class="font-display text-xl font-bold text-blue-400"><?= formatarDinheiro($resumo['ticket_medio']) ?></div>
        <div class="text-xs text-slate-500 mt-1">Ticket médio</div>
    </div>
    <div class="card rounded-xl p-5">
        <div class="text-2xl mb-2"><i class="fa-solid fa-boxes-stacked"></i></div>
        <div class="font-display text-2xl font-bold text-slate-800">
            <span class="text-green-400">+<?= $entradas ?></span> /
            <span class="text-red-400">-<?= $saidas ?></span>
        </div>
        <div class="text-xs text-slate-500 mt-1">Entradas / Saídas</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Gráfico de vendas por dia -->
    <div class="card rounded-xl p-5">
        <h2 class="font-display text-lg font-bold text-slate-800 mb-4"><i class="fa-solid fa-chart-line"></i> Vendas por Dia</h2>
        <?php if (empty($diasLabels)): ?>
        <div class="text-center text-slate-500 py-12 text-sm">Nenhuma venda no período selecionado.</div>
        <?php else: ?>
        <canvas id="graficoVendas" height="200"></canvas>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
        <script>
        const ctx = document.getElementById('graficoVendas').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($diasLabels) ?>,
                datasets: [{
                    label: 'Faturamento (R$)',
                    data: <?= json_encode($diasValores) ?>,
                    backgroundColor: 'rgba(37,99,235,0.7)',
                    borderColor: '#3b82f6',
                    borderWidth: 1,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { labels: { color: '#9ca3af' } } },
                scales: {
                    x: { ticks: { color: '#6b7280' }, grid: { color: '#e2eef9' } },
                    y: { ticks: { color: '#6b7280', callback: v => 'R$ ' + v.toFixed(0) }, grid: { color: '#e2eef9' } }
                }
            }
        });
        </script>
        <?php endif; ?>
    </div>

    <!-- Top peças vendidas -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:#d1e3f5;">
            <h2 class="font-display text-lg font-bold text-slate-800"><i class="fa-solid fa-trophy"></i> Top Peças Vendidas</h2>
        </div>
        <div class="divide-y" style="divide-color:#e2eef9;">
        <?php
        $rank = 1;
        $topArr = [];
        while ($tp = $topPecas->fetch_assoc()) $topArr[] = $tp;
        $maxQty = $topArr[0]['total_qty'] ?? 1;
        foreach ($topArr as $tp):
        ?>
        <div class="px-5 py-3">
            <div class="flex items-center justify-between mb-1">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-500 w-5">#<?= $rank++ ?></span>
                    <span class="text-sm text-slate-600"><?= htmlspecialchars($tp['nome']) ?></span>
                </div>
                <div class="text-right">
                    <span class="text-sm font-bold text-slate-800"><?= $tp['total_qty'] ?> un</span>
                    <span class="text-xs text-slate-500 ml-2"><?= formatarDinheiro($tp['total_valor']) ?></span>
                </div>
            </div>
            <div class="w-full rounded-full h-1" style="background:#e8f1fb;">
                <div class="h-1 rounded-full" style="background:#2563eb; width:<?= round(($tp['total_qty']/$maxQty)*100) ?>%"></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($topArr)): ?>
        <div class="px-5 py-8 text-center text-slate-500 text-sm">Nenhuma venda no período.</div>
        <?php endif; ?>
        </div>
    </div>
</div>

<!-- Estoque atual completo -->
<div class="card rounded-xl overflow-hidden">
    <div class="px-5 py-4 border-b flex items-center justify-between" style="border-color:#d1e3f5;">
        <h2 class="font-display text-lg font-bold text-slate-800"><i class="fa-solid fa-boxes-stacked"></i> Posição de Estoque Atual</h2>
        <?php
        $valTotal = $conn->query('SELECT COALESCE(SUM(quantidade*valor_venda),0) as v, COALESCE(SUM(quantidade*valor_compra),0) as c FROM pecas')->fetch_assoc();
        ?>
        <div class="flex gap-6 text-sm">
            <div class="text-right">
                <div class="text-xs text-slate-500">Valor de Compra</div>
                <div class="font-bold text-slate-600"><?= formatarDinheiro($valTotal['c']) ?></div>
            </div>
            <div class="text-right">
                <div class="text-xs text-slate-500">Valor de Venda</div>
                <div class="font-bold text-green-400"><?= formatarDinheiro($valTotal['v']) ?></div>
            </div>
        </div>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-slate-500 uppercase tracking-wider">
                <th class="px-5 py-3">Código</th>
                <th class="px-5 py-3">Peça</th>
                <th class="px-5 py-3 text-center">Qtd</th>
                <th class="px-5 py-3 text-center">Mín.</th>
                <th class="px-5 py-3 text-right">Vl. Compra</th>
                <th class="px-5 py-3 text-right">Vl. Venda</th>
                <th class="px-5 py-3 text-right">Total Estoque</th>
                <th class="px-5 py-3 text-center">Status</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $todasPecas = $conn->query('SELECT * FROM pecas ORDER BY nome');
        while ($p = $todasPecas->fetch_assoc()):
        ?>
        <tr>
            <td class="px-5 py-3 font-mono text-xs text-slate-500"><?= htmlspecialchars($p['codigo']) ?></td>
            <td class="px-5 py-3 text-slate-700"><?= htmlspecialchars($p['nome']) ?></td>
            <td class="px-5 py-3 text-center font-bold <?= $p['quantidade']==0?'text-red-400':($p['quantidade']<=$p['estoque_minimo']?'text-yellow-400':'text-slate-800') ?>">
                <?= $p['quantidade'] ?>
            </td>
            <td class="px-5 py-3 text-center text-slate-400"><?= $p['estoque_minimo'] ?></td>
            <td class="px-5 py-3 text-right text-slate-500"><?= formatarDinheiro($p['valor_compra']) ?></td>
            <td class="px-5 py-3 text-right text-slate-600"><?= formatarDinheiro($p['valor_venda']) ?></td>
            <td class="px-5 py-3 text-right text-green-400 font-medium"><?= formatarDinheiro($p['quantidade'] * $p['valor_venda']) ?></td>
            <td class="px-5 py-3 text-center">
                <?php if ($p['quantidade']==0): ?>
                <span class="px-2 py-0.5 rounded text-xs bg-red-100 text-red-700">Sem estoque</span>
                <?php elseif ($p['quantidade']<=$p['estoque_minimo']): ?>
                <span class="px-2 py-0.5 rounded text-xs bg-yellow-100 text-yellow-700">Baixo</span>
                <?php else: ?>
                <span class="px-2 py-0.5 rounded text-xs bg-green-100 text-green-700">OK</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
