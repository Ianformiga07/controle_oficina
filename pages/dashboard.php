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
        <div class="text-3xl mb-3">🔧</div>
        <div class="text-2xl font-bold text-white font-display"><?= $totalPecas ?></div>
        <div class="text-sm text-gray-500 mt-1">Peças Cadastradas</div>
    </div>
    <div class="card rounded-xl p-5 <?= $estoqueBaixo > 0 ? 'border-yellow-700' : '' ?>">
        <div class="text-3xl mb-3">⚠️</div>
        <div class="text-2xl font-bold <?= $estoqueBaixo > 0 ? 'text-yellow-400' : 'text-white' ?> font-display"><?= $estoqueBaixo ?></div>
        <div class="text-sm text-gray-500 mt-1">Estoque Baixo</div>
        <?php if ($estoqueBaixo > 0): ?>
        <div class="text-xs text-yellow-500 mt-1 badge-low">⚡ Reposição necessária</div>
        <?php endif; ?>
    </div>
    <div class="card rounded-xl p-5">
        <div class="text-3xl mb-3">💰</div>
        <div class="text-xl font-bold text-green-400 font-display"><?= $vendasHoje['c'] ?></div>
        <div class="text-sm text-gray-500 mt-1">Vendas Hoje</div>
        <div class="text-xs text-gray-600 mt-1"><?= formatarDinheiro($vendasHoje['t']) ?></div>
    </div>
    <div class="card rounded-xl p-5">
        <div class="text-3xl mb-3">📈</div>
        <div class="text-lg font-bold text-blue-400 font-display"><?= formatarDinheiro($valorEstoque) ?></div>
        <div class="text-sm text-gray-500 mt-1">Valor em Estoque</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Últimas movimentações -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:#2a2d3a;">
            <h2 class="font-display text-lg font-bold text-white">Movimentações Recentes</h2>
        </div>
        <div class="divide-y" style="divide-color:#1e2130;">
        <?php while ($mov = $movRecentes->fetch_assoc()): ?>
        <div class="flex items-center justify-between px-5 py-3">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded flex items-center justify-center text-xs font-bold
                    <?= $mov['tipo']=='entrada' ? 'bg-green-900 text-green-400' : 'bg-red-900 text-red-400' ?>">
                    <?= $mov['tipo']=='entrada' ? '+' : '-' ?>
                </span>
                <div>
                    <div class="text-sm text-gray-300"><?= htmlspecialchars($mov['peca_nome']) ?></div>
                    <div class="text-xs text-gray-600"><?= formatarData($mov['criado_em']) ?></div>
                </div>
            </div>
            <span class="text-sm font-medium <?= $mov['tipo']=='entrada' ? 'text-green-400' : 'text-red-400' ?>">
                <?= $mov['tipo']=='entrada' ? '+' : '-' ?><?= $mov['quantidade'] ?>
            </span>
        </div>
        <?php endwhile; ?>
        </div>
        <div class="px-5 py-3 border-t" style="border-color:#2a2d3a;">
            <a href="/oficina_ac/pages/historico.php" class="text-sm text-blue-400 hover:text-blue-300">Ver histórico completo →</a>
        </div>
    </div>

    <!-- Peças com estoque baixo -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:#2a2d3a;">
            <h2 class="font-display text-lg font-bold text-white">⚠️ Estoque Crítico</h2>
        </div>
        <div class="divide-y" style="divide-color:#1e2130;">
        <?php
        $temPecasBaixas = false;
        while ($p = $pecasBaixas->fetch_assoc()):
            $temPecasBaixas = true;
        ?>
        <div class="flex items-center justify-between px-5 py-3">
            <div>
                <div class="text-sm text-gray-300"><?= htmlspecialchars($p['nome']) ?></div>
                <div class="text-xs text-gray-600">Mínimo: <?= $p['estoque_minimo'] ?> un</div>
            </div>
            <div class="text-right">
                <div class="text-lg font-bold <?= $p['quantidade'] == 0 ? 'text-red-400' : 'text-yellow-400' ?> font-display">
                    <?= $p['quantidade'] ?>
                </div>
                <div class="text-xs text-gray-600">em estoque</div>
            </div>
        </div>
        <?php endwhile; ?>
        <?php if (!$temPecasBaixas): ?>
        <div class="px-5 py-8 text-center text-gray-600">
            ✅ Todos os estoques estão OK
        </div>
        <?php endif; ?>
        </div>
        <div class="px-5 py-3 border-t" style="border-color:#2a2d3a;">
            <a href="/oficina_ac/pages/pecas.php" class="text-sm text-blue-400 hover:text-blue-300">Gerenciar peças →</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
