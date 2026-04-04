<?php
// movimentacoes.php - Entrada e saída de estoque
require_once '../config/session.php';
require_once '../config/database.php';
requerLogin();

$conn = conectar();
$tituloPagina = 'Movimentações';

// --- PROCESSAR MOVIMENTAÇÃO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $peca_id    = intval($_POST['peca_id'] ?? 0);
    $tipo       = $_POST['tipo'] ?? '';
    $quantidade = intval($_POST['quantidade'] ?? 0);
    $obs        = trim($_POST['observacao'] ?? '');

    if (!$peca_id || !in_array($tipo, ['entrada','saida']) || $quantidade <= 0) {
        setMensagem('erro', 'Preencha todos os campos corretamente.');
    } else {
        // Busca estoque atual
        $res = $conn->query("SELECT quantidade FROM pecas WHERE id = $peca_id");
        $peca = $res->fetch_assoc();

        if (!$peca) {
            setMensagem('erro', 'Peça não encontrada.');
        } elseif ($tipo === 'saida' && $peca['quantidade'] < $quantidade) {
            setMensagem('erro', "Estoque insuficiente! Disponível: {$peca['quantidade']} unidades.");
        } else {
            // Atualiza estoque
            $op = $tipo === 'entrada' ? '+' : '-';
            $conn->query("UPDATE pecas SET quantidade = quantidade $op $quantidade WHERE id = $peca_id");

            // Registra movimentação
            $uid = $_SESSION['usuario_id'];
            $stmt = $conn->prepare('INSERT INTO movimentacoes (peca_id, tipo, quantidade, observacao, usuario_id) VALUES (?,?,?,?,?)');
            $stmt->bind_param('isisi', $peca_id, $tipo, $quantidade, $obs, $uid);
            $stmt->execute();
            $stmt->close();

            $label = $tipo === 'entrada' ? 'Entrada' : 'Saída';
            setMensagem('sucesso', "$label de $quantidade unidade(s) registrada com sucesso!");
        }
    }
    header('Location: /oficina_ac/pages/movimentacoes.php');
    exit;
}

// Lista peças para o select
$pecas = $conn->query('SELECT id, nome, codigo, quantidade FROM pecas ORDER BY nome');

include '../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Formulário de movimentação -->
    <div class="card rounded-xl p-6">
        <h2 class="font-display text-xl font-bold text-slate-800 mb-5"><i class="fa-solid fa-boxes-stacked"></i> Registrar Movimentação</h2>
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-xs text-slate-500 mb-1">Peça *</label>
                <select name="peca_id" id="selectPeca" class="w-full px-3 py-2.5 rounded-lg text-sm" required onchange="atualizarEstoque()">
                    <option value="">-- Selecione a peça --</option>
                    <?php while ($p = $pecas->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>" data-estoque="<?= $p['quantidade'] ?>">
                        [<?= htmlspecialchars($p['codigo']) ?>] <?= htmlspecialchars($p['nome']) ?> (<?= $p['quantidade'] ?> em estoque)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Estoque atual -->
            <div id="infoEstoque" class="hidden px-4 py-3 rounded-lg text-sm" style="background:#f0f6ff; border:1px solid #c0d8ef;">
                Estoque atual: <strong id="estoqueAtual" class="text-blue-400">-</strong> unidades
            </div>

            <div>
                <label class="block text-xs text-slate-500 mb-1">Tipo *</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 px-4 py-3 rounded-lg cursor-pointer border border-transparent hover:border-green-700 transition-colors" style="background:#f0fdf4; border:1px solid #bbf7d0;">
                        <input type="radio" name="tipo" value="entrada" class="text-green-400" required>
                        <span class="text-green-400 font-medium">⬆️ Entrada</span>
                    </label>
                    <label class="flex items-center gap-3 px-4 py-3 rounded-lg cursor-pointer border border-transparent hover:border-red-700 transition-colors" style="background:#fff1f2; border:1px solid #fecdd3;">
                        <input type="radio" name="tipo" value="saida" class="text-red-400">
                        <span class="text-red-400 font-medium">⬇️ Saída</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-xs text-slate-500 mb-1">Quantidade *</label>
                <input type="number" name="quantidade" min="1" class="w-full px-3 py-2 rounded-lg text-sm" placeholder="0" required>
            </div>

            <div>
                <label class="block text-xs text-slate-500 mb-1">Observação</label>
                <input type="text" name="observacao" class="w-full px-3 py-2 rounded-lg text-sm" placeholder="Opcional...">
            </div>

            <button type="submit" class="w-full btn-primary py-3 rounded-lg text-white font-semibold text-sm">
                REGISTRAR MOVIMENTAÇÃO
            </button>
        </form>
    </div>

    <!-- Últimas movimentações -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:#d1e3f5;">
            <h2 class="font-display text-lg font-bold text-slate-800">Últimas Movimentações</h2>
        </div>
        <?php
        $conn2 = conectar();
        $movs = $conn2->query('
            SELECT m.*, p.nome as peca_nome, p.codigo
            FROM movimentacoes m
            JOIN pecas p ON p.id = m.peca_id
            ORDER BY m.criado_em DESC LIMIT 15
        ');
        ?>
        <div class="divide-y overflow-y-auto" style="divide-color:#e2eef9; max-height:500px;">
        <?php while ($m = $movs->fetch_assoc()): ?>
        <div class="flex items-center gap-4 px-5 py-3">
            <div class="w-8 h-8 rounded flex items-center justify-center text-xs font-bold flex-shrink-0
                <?= $m['tipo']=='entrada' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                <?= $m['tipo']=='entrada' ? '▲' : '▼' ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-sm text-slate-600 truncate"><?= htmlspecialchars($m['peca_nome']) ?></div>
                <div class="text-xs text-slate-400"><?= htmlspecialchars($m['observacao'] ?: '—') ?></div>
            </div>
            <div class="text-right flex-shrink-0">
                <div class="text-sm font-bold <?= $m['tipo']=='entrada' ? 'text-green-400' : 'text-red-400' ?>">
                    <?= $m['tipo']=='entrada' ? '+' : '-' ?><?= $m['quantidade'] ?>
                </div>
                <div class="text-xs text-slate-400"><?= formatarData($m['criado_em']) ?></div>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
    </div>
</div>

<script>
function atualizarEstoque() {
    const sel = document.getElementById('selectPeca');
    const opt = sel.options[sel.selectedIndex];
    const info = document.getElementById('infoEstoque');
    const span = document.getElementById('estoqueAtual');
    if (sel.value) {
        info.classList.remove('hidden');
        span.textContent = opt.dataset.estoque;
    } else {
        info.classList.add('hidden');
    }
}
</script>

<?php include '../includes/footer.php'; ?>
