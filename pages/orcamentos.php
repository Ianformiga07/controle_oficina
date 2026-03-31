<?php
// orcamentos.php - Criar e listar orçamentos
require_once '../config/session.php';
require_once '../config/database.php';
requerLogin();

$conn = conectar();
$tituloPagina = 'Orçamentos';

// --- SALVAR ORÇAMENTO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalizar_orcamento'])) {
    $cliente = trim($_POST['cliente'] ?? '');
    $obs     = trim($_POST['observacao'] ?? '');
    $itens   = $_POST['itens'] ?? [];
    $uid     = $_SESSION['usuario_id'];

    if (empty($cliente)) {
        setMensagem('erro', 'Informe o nome do cliente.');
    } elseif (empty($itens)) {
        setMensagem('erro', 'Adicione pelo menos um item ao orçamento.');
    } else {
        $total = array_sum(array_column($itens, 'subtotal'));

        $stmt = $conn->prepare('INSERT INTO orcamentos (cliente, total, observacao, usuario_id) VALUES (?,?,?,?)');
        $stmt->bind_param('sdsi', $cliente, $total, $obs, $uid);
        $stmt->execute();
        $orc_id = $conn->insert_id;
        $stmt->close();

        foreach ($itens as $item) {
            $pid   = intval($item['peca_id']);
            $qty   = intval($item['quantidade']);
            $vunit = floatval($item['valor_unitario']);
            $sub   = floatval($item['subtotal']);
            $stmt2 = $conn->prepare('INSERT INTO itens_orcamento (orcamento_id,peca_id,quantidade,valor_unitario,subtotal) VALUES (?,?,?,?,?)');
            $stmt2->bind_param('iiidd', $orc_id, $pid, $qty, $vunit, $sub);
            $stmt2->execute();
            $stmt2->close();
        }

        setMensagem('sucesso', "Orçamento #$orc_id criado com sucesso!");
        $_SESSION['orc_sucesso'] = [
            'id'    => $orc_id,
            'total' => number_format(array_sum(array_column($itens, 'subtotal')), 2, ',', '.')
        ];
        header("Location: /oficina_ac/pages/orcamentos.php?orc_concluido=$orc_id");
        exit;
    }
}

// Lista peças
$pecas = $conn->query('SELECT id, nome, codigo, valor_venda FROM pecas ORDER BY nome');
$pecasArr = [];
while ($p = $pecas->fetch_assoc()) $pecasArr[] = $p;

// Lista orçamentos
$orcamentos = $conn->query('
    SELECT o.*, COUNT(i.id) as total_itens
    FROM orcamentos o
    LEFT JOIN itens_orcamento i ON i.orcamento_id = o.id
    GROUP BY o.id ORDER BY o.criado_em DESC LIMIT 20
');

// Excluir
if (isset($_GET['excluir'])) {
    $eid = intval($_GET['excluir']);
    $conn->query("DELETE FROM itens_orcamento WHERE orcamento_id = $eid");
    $conn->query("DELETE FROM orcamentos WHERE id = $eid");
    setMensagem('sucesso', 'Orçamento excluído.');
    header('Location: /oficina_ac/pages/orcamentos.php');
    exit;
}

include '../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Formulário -->
    <div class="card rounded-xl p-6">
        <h2 class="font-display text-xl font-bold text-white mb-5">📝 Novo Orçamento</h2>
        <form method="POST" id="formOrc">
            <input type="hidden" name="finalizar_orcamento" value="1">
            <div class="mb-4">
                <label class="block text-xs text-gray-500 mb-1">Nome do Cliente *</label>
                <input type="text" name="cliente" class="w-full px-3 py-2 rounded-lg text-sm" placeholder="Nome do cliente..." required>
            </div>
            <div class="mb-4">
                <label class="block text-xs text-gray-500 mb-1">Observação</label>
                <textarea name="observacao" rows="2" class="w-full px-3 py-2 rounded-lg text-sm" placeholder="Observações adicionais..."></textarea>
            </div>

            <!-- Add item -->
            <div class="p-4 rounded-lg mb-4" style="background:#0f1117; border:1px solid #2a2d3a;">
                <div class="text-xs text-gray-500 mb-2 font-medium">ADICIONAR ITEM</div>
                <div class="grid grid-cols-3 gap-2">
                    <select id="oSelPeca" class="col-span-3 px-3 py-2 rounded-lg text-sm" onchange="oPreencherValor()">
                        <option value="">-- Selecione a peça --</option>
                        <?php foreach ($pecasArr as $p): ?>
                        <option value="<?= $p['id'] ?>" data-preco="<?= $p['valor_venda'] ?>" data-nome="<?= htmlspecialchars($p['nome']) ?>" data-codigo="<?= htmlspecialchars($p['codigo']) ?>">
                            [<?= htmlspecialchars($p['codigo']) ?>] <?= htmlspecialchars($p['nome']) ?> — <?= formatarDinheiro($p['valor_venda']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" id="oSelQtd" min="1" value="1" class="px-3 py-2 rounded-lg text-sm" placeholder="Qtd">
                    <input type="text" id="oSelPreco" class="px-3 py-2 rounded-lg text-sm" placeholder="Preço" readonly style="opacity:0.6;">
                    <button type="button" onclick="oAdicionarItem()" class="btn-primary rounded-lg text-sm text-white font-medium">+ Add</button>
                </div>
            </div>

            <!-- Itens -->
            <div id="oListaItens" class="mb-4 space-y-2">
                <div id="oSemItens" class="text-center text-gray-600 text-sm py-4">Nenhum item adicionado</div>
            </div>

            <!-- Total -->
            <div class="flex items-center justify-between p-4 rounded-lg mb-4" style="background:#0f1117; border:1px solid #2a2d3a;">
                <span class="font-display text-lg font-bold text-white">TOTAL ESTIMADO</span>
                <span id="oTotal" class="font-display text-2xl font-bold text-blue-400">R$ 0,00</span>
            </div>

            <div id="oCamposHidden"></div>

            <button type="submit" id="oBtnFinalizar" disabled
                class="w-full py-3 rounded-lg text-white font-semibold text-sm opacity-50 cursor-not-allowed btn-primary">
                GERAR ORÇAMENTO
            </button>
        </form>
    </div>

    <!-- Lista -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:#2a2d3a;">
            <h2 class="font-display text-lg font-bold text-white">Orçamentos Recentes</h2>
        </div>
        <div class="divide-y overflow-y-auto" style="divide-color:#1e2130; max-height:520px;">
        <?php while ($o = $orcamentos->fetch_assoc()): ?>
        <div class="flex items-center justify-between px-5 py-3">
            <div>
                <div class="text-sm text-gray-300">
                    <span class="text-gray-500 text-xs">#<?= $o['id'] ?></span>
                    <?= htmlspecialchars($o['cliente']) ?>
                </div>
                <div class="text-xs text-gray-600"><?= $o['total_itens'] ?> item(s) · <?= formatarData($o['criado_em']) ?></div>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-blue-400 font-bold font-display"><?= formatarDinheiro($o['total']) ?></span>
                <a href="/oficina_ac/impressao/orcamento_impressao.php?id=<?= $o['id'] ?>" target="_blank" class="text-blue-400 hover:text-blue-300 text-xs">🖨️</a>
                <a href="?excluir=<?= $o['id'] ?>" class="text-red-400 hover:text-red-300 text-xs" onclick="return confirm('Excluir orçamento?')">🗑️</a>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
    </div>
</div>

<script>
let oItens = [];
function oPreencherValor() {
    const sel = document.getElementById('oSelPeca');
    const opt = sel.options[sel.selectedIndex];
    const preco = opt.dataset.preco || '';
    document.getElementById('oSelPreco').value = preco ? 'R$ ' + parseFloat(preco).toFixed(2).replace('.',',') : '';
}
function oAdicionarItem() {
    const sel = document.getElementById('oSelPeca');
    const opt = sel.options[sel.selectedIndex];
    const qtd = parseInt(document.getElementById('oSelQtd').value);
    if (!sel.value) { alert('Selecione uma peça!'); return; }
    if (!qtd || qtd < 1) { alert('Informe a quantidade!'); return; }
    const preco = parseFloat(opt.dataset.preco);
    const existIdx = oItens.findIndex(i => i.peca_id == sel.value);
    if (existIdx >= 0) {
        oItens[existIdx].quantidade += qtd;
        oItens[existIdx].subtotal = oItens[existIdx].quantidade * oItens[existIdx].valor_unitario;
    } else {
        oItens.push({ peca_id: sel.value, nome: opt.dataset.nome, quantidade: qtd, valor_unitario: preco, subtotal: qtd * preco });
    }
    oRenderItens();
    sel.value = ''; document.getElementById('oSelQtd').value = 1; document.getElementById('oSelPreco').value = '';
}
function oRemoverItem(idx) { oItens.splice(idx, 1); oRenderItens(); }
function oRenderItens() {
    const lista = document.getElementById('oListaItens');
    const hidden = document.getElementById('oCamposHidden');
    const btn = document.getElementById('oBtnFinalizar');
    let total = 0;
    if (oItens.length === 0) {
        lista.innerHTML = '<div class="text-center text-gray-600 text-sm py-4">Nenhum item adicionado</div>';
        hidden.innerHTML = ''; btn.disabled = true; btn.classList.add('opacity-50','cursor-not-allowed');
        document.getElementById('oTotal').textContent = 'R$ 0,00'; return;
    }
    lista.innerHTML = oItens.map((item, i) => {
        total += item.subtotal;
        return `<div class="flex items-center justify-between px-3 py-2 rounded-lg" style="background:#0f1117;border:1px solid #2a2d3a;">
            <div><div class="text-sm text-gray-300">${item.nome}</div><div class="text-xs text-gray-600">${item.quantidade}x R$ ${item.valor_unitario.toFixed(2).replace('.',',')}</div></div>
            <div class="flex items-center gap-3"><span class="text-blue-400 font-bold text-sm">R$ ${item.subtotal.toFixed(2).replace('.',',')}</span><button type="button" onclick="oRemoverItem(${i})" class="text-red-400 text-xs">✕</button></div>
        </div>`;
    }).join('');
    hidden.innerHTML = oItens.map((item, i) => `
        <input type="hidden" name="itens[${i}][peca_id]" value="${item.peca_id}">
        <input type="hidden" name="itens[${i}][quantidade]" value="${item.quantidade}">
        <input type="hidden" name="itens[${i}][valor_unitario]" value="${item.valor_unitario}">
        <input type="hidden" name="itens[${i}][subtotal]" value="${item.subtotal}">
    `).join('');
    document.getElementById('oTotal').textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
    btn.disabled = false; btn.classList.remove('opacity-50','cursor-not-allowed');
}
</script>

<?php
$orcSucesso = null;
if (isset($_GET['orc_concluido']) && isset($_SESSION['orc_sucesso'])) {
    $orcSucesso = $_SESSION['orc_sucesso'];
    unset($_SESSION['orc_sucesso']);
}
?>

<?php if ($orcSucesso): ?>
<div id="modalSucesso" class="fixed inset-0 z-50 flex items-center justify-center" style="background:rgba(0,0,0,0.7);">
    <div class="rounded-2xl p-8 w-full max-w-md text-center shadow-2xl" style="background:#1a1d27; border:1px solid #2a2d3a;">
        <div class="w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-5 text-4xl" style="background:#052e16;">
            ✅
        </div>
        <h2 class="font-display text-3xl font-bold text-white mb-2">Orçamento Concluído!</h2>
        <p class="text-gray-400 mb-1">Orçamento <strong class="text-white">#<?= $orcSucesso['id'] ?></strong> criado com sucesso.</p>
        <p class="text-green-400 font-display text-2xl font-bold mb-6">R$ <?= $orcSucesso['total'] ?></p>
        <div class="flex gap-3 justify-center">
            <a href="/oficina_ac/impressao/orcamento_impressao.php?id=<?= $orcSucesso['id'] ?>" target="_blank"
               class="flex items-center gap-2 px-6 py-3 rounded-xl font-semibold text-white text-sm"
               style="background:linear-gradient(135deg,#1e40af,#2563eb);">
                🖨️ Imprimir Orçamento
            </a>
            <button onclick="document.getElementById('modalSucesso').remove()"
               class="px-6 py-3 rounded-xl font-semibold text-sm text-gray-300 hover:text-white transition-colors"
               style="background:#0f1117; border:1px solid #2a2d3a;">
                Fechar
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
