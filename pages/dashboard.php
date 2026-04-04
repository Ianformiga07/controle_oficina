<?php
// dashboard.php - Painel principal com resumo
require_once '../config/session.php';
require_once '../config/database.php';
requerLogin();

$conn = conectar();
$tituloPagina = 'Dashboard';

// Total de peças cadastradas
$totalPecas = $conn->query('SELECT COUNT(*) as c FROM pecas')->fetch_assoc()['c'];

// Peças com estoque baixo (abaixo do mínimo)
$estoqueBaixo = $conn->query('SELECT COUNT(*) as c FROM pecas WHERE quantidade <= estoque_minimo')->fetch_assoc()['c'];

// Vendas do dia
$vendasHoje = $conn->query("SELECT COUNT(*) as c, COALESCE(SUM(total),0) as t FROM vendas WHERE DATE(criado_em) = CURDATE()")->fetch_assoc();

// Valor total do estoque
$valorEstoque = $conn->query('SELECT COALESCE(SUM(quantidade * valor_venda),0) as v FROM pecas')->fetch_assoc()['v'];

// Últimas movimentações
$movRecentes = $conn->query('
    SELECT m.*, p.nome as peca_nome, m.tipo
    FROM movimentacoes m
    JOIN pecas p ON p.id = m.peca_id
    ORDER BY m.criado_em DESC LIMIT 8
');

// Peças com estoque baixo (lista)
$pecasBaixas = $conn->query('
    SELECT * FROM pecas WHERE quantidade <= estoque_minimo ORDER BY quantidade ASC LIMIT 5
');

$conn->close();

include '../includes/header.php';
?>

<!-- Cards de resumo -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="card rounded-xl p-5">
        <div class="text-2xl mb-3 text-blue-500"><i class="fa-solid fa-screwdriver-wrench"></i></div>
        <div class="text-2xl font-bold text-blue-700 font-display"><?= $totalPecas ?></div>
        <div class="text-sm text-slate-500 mt-1">Peças Cadastradas</div>
    </div>
    <div class="card rounded-xl p-5 <?= $estoqueBaixo > 0 ? 'border-yellow-700' : '' ?>">
        <div class="text-2xl mb-3 text-amber-400"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <div class="text-2xl font-bold <?= $estoqueBaixo > 0 ? 'text-yellow-500' : 'text-slate-700' ?> font-display"><?= $estoqueBaixo ?></div>
        <div class="text-sm text-slate-500 mt-1">Estoque Baixo</div>
        <?php if ($estoqueBaixo > 0): ?>
        <div class="text-xs text-yellow-500 mt-1 badge-low"><i class="fa-solid fa-bolt"></i> Reposição necessária</div>
        <?php endif; ?>
    </div>
    <div class="card rounded-xl p-5">
        <div class="text-2xl mb-3 text-green-500"><i class="fa-solid fa-cash-register"></i></div>
        <div class="text-xl font-bold text-green-400 font-display"><?= $vendasHoje['c'] ?></div>
        <div class="text-sm text-slate-500 mt-1">Vendas Hoje</div>
        <div class="text-xs text-slate-500 mt-1"><?= formatarDinheiro($vendasHoje['t']) ?></div>
    </div>
    <div class="card rounded-xl p-5">
        <div class="text-2xl mb-3 text-blue-400"><i class="fa-solid fa-chart-line"></i></div>
        <div class="text-lg font-bold text-blue-400 font-display"><?= formatarDinheiro($valorEstoque) ?></div>
        <div class="text-sm text-slate-500 mt-1">Valor em Estoque</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Últimas movimentações -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:#d1e3f5;">
            <h2 class="font-display text-lg font-bold text-slate-700">Movimentações Recentes</h2>
        </div>
        <div class="divide-y" style="divide-color:#e2eef9;">
        <?php while ($mov = $movRecentes->fetch_assoc()): ?>
        <div class="flex items-center justify-between px-5 py-3">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded flex items-center justify-center text-xs font-bold
                    <?= $mov['tipo']=='entrada' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                    <?= $mov['tipo']=='entrada' ? '+' : '-' ?>
                </span>
                <div>
                    <div class="text-sm text-slate-600"><?= htmlspecialchars($mov['peca_nome']) ?></div>
                    <div class="text-xs text-slate-400"><?= formatarData($mov['criado_em']) ?></div>
                </div>
            </div>
            <span class="text-sm font-medium <?= $mov['tipo']=='entrada' ? 'text-green-400' : 'text-red-400' ?>">
                <?= $mov['tipo']=='entrada' ? '+' : '-' ?><?= $mov['quantidade'] ?>
            </span>
        </div>
        <?php endwhile; ?>
        </div>
        <div class="px-5 py-3 border-t" style="border-color:#d1e3f5;">
            <a href="/oficina_ac/pages/historico.php" class="text-sm text-blue-600 hover:text-blue-800">Ver histórico completo →</a>
        </div>
    </div>

    <!-- Peças com estoque baixo -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:#d1e3f5;">
            <h2 class="font-display text-lg font-bold" style="color:#1565c0;"><i class="fa-solid fa-triangle-exclamation text-amber-400 mr-2"></i>Estoque Crítico</h2>
        </div>
        <div class="divide-y" style="divide-color:#e2eef9;">
        <?php
        $temPecasBaixas = false;
        while ($p = $pecasBaixas->fetch_assoc()):
            $temPecasBaixas = true;
        ?>
        <div class="flex items-center justify-between px-5 py-3">
            <div>
                <div class="text-sm text-slate-600"><?= htmlspecialchars($p['nome']) ?></div>
                <div class="text-xs text-slate-400">Mínimo: <?= $p['estoque_minimo'] ?> un</div>
            </div>
            <div class="text-right">
                <div class="text-lg font-bold <?= $p['quantidade'] == 0 ? 'text-red-400' : 'text-yellow-400' ?> font-display">
                    <?= $p['quantidade'] ?>
                </div>
                <div class="text-xs text-slate-400">em estoque</div>
            </div>
        </div>
        <?php endwhile; ?>
        <?php if (!$temPecasBaixas): ?>
        <div class="px-5 py-8 text-center text-slate-400">
            <i class="fa-solid fa-circle-check text-green-500 mr-1"></i> Todos os estoques estão OK
        </div>
        <?php endif; ?>
        </div>
        <div class="px-5 py-3 border-t" style="border-color:#d1e3f5;">
            <a href="/oficina_ac/pages/pecas.php" class="text-sm text-blue-600 hover:text-blue-800">Gerenciar peças →</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
