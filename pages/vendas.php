<?php
// vendas.php - Registro de vendas
require_once '../config/session.php';
require_once '../config/database.php';
requerLogin();

$conn = conectar();
$tituloPagina = 'Vendas';

// --- PROCESSAR VENDA ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalizar_venda'])) {
    $cliente = trim($_POST['cliente'] ?? '');
    $itens = $_POST['itens'] ?? [];
    $uid = $_SESSION['usuario_id'];

    if (empty($itens)) {
        setMensagem('erro', 'Adicione pelo menos um item à venda.');
    } else {
        $conn->begin_transaction();
        try {
            $total = 0;
            // Valida estoque antes de tudo
            foreach ($itens as $item) {
                $pid = intval($item['peca_id']);
                $qty = intval($item['quantidade']);
                $res = $conn->query("SELECT quantidade FROM pecas WHERE id = $pid");
                $p = $res->fetch_assoc();
                if (!$p || $p['quantidade'] < $qty) {
                    throw new Exception("Estoque insuficiente para a peça ID $pid.");
                }
                $total += floatval($item['subtotal']);
            }

            // Insere venda
            $stmt = $conn->prepare('INSERT INTO vendas (cliente, total, usuario_id) VALUES (?,?,?)');
            $stmt->bind_param('sdi', $cliente, $total, $uid);
            $stmt->execute();
            $venda_id = $conn->insert_id;
            $stmt->close();

            // Insere itens e baixa estoque
            foreach ($itens as $item) {
                $pid    = intval($item['peca_id']);
                $qty    = intval($item['quantidade']);
                $vunit  = floatval($item['valor_unitario']);
                $sub    = floatval($item['subtotal']);

                $stmt2 = $conn->prepare('INSERT INTO itens_venda (venda_id,peca_id,quantidade,valor_unitario,subtotal) VALUES (?,?,?,?,?)');
                $stmt2->bind_param('iiidd', $venda_id, $pid, $qty, $vunit, $sub);
                $stmt2->execute();
                $stmt2->close();

                // Baixa estoque + movimentação
                $conn->query("UPDATE pecas SET quantidade = quantidade - $qty WHERE id = $pid");
                $obs = "Venda #$venda_id";
                $stmt3 = $conn->prepare('INSERT INTO movimentacoes (peca_id,tipo,quantidade,observacao,usuario_id) VALUES (?,"saida",?,?,?)');
                $stmt3->bind_param('iisi', $pid, $qty, $obs, $uid);
                $stmt3->execute();
                $stmt3->close();
            }

            $conn->commit();
            $_SESSION['venda_sucesso'] = [
                'id'    => $venda_id,
                'total' => number_format($total, 2, ',', '.')
            ];
            header("Location: /oficina_ac/pages/vendas.php?venda_concluida=$venda_id");
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            setMensagem('erro', $e->getMessage());
            header('Location: /oficina_ac/pages/vendas.php');
            exit;
        }
    }
}

// Lista peças
$pecas = $conn->query('SELECT id, nome, codigo, valor_venda, quantidade FROM pecas WHERE quantidade > 0 ORDER BY nome');
$pecasArr = [];
while ($p = $pecas->fetch_assoc()) $pecasArr[] = $p;

// Histórico de vendas
$vendas = $conn->query('
    SELECT v.*, COUNT(i.id) as total_itens
    FROM vendas v
    LEFT JOIN itens_venda i ON i.venda_id = v.id
    GROUP BY v.id ORDER BY v.criado_em DESC LIMIT 20
');

include '../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Formulário de venda -->
    <div class="card rounded-xl p-6">
        <h2 class="font-display text-xl font-bold text-white mb-5">💰 Nova Venda</h2>
        <form method="POST" id="formVenda">
            <input type="hidden" name="finalizar_venda" value="1">

            <div class="mb-4">
                <label class="block text-xs text-gray-500 mb-1">Cliente (opcional)</label>
                <input type="text" name="cliente" class="w-full px-3 py-2 rounded-lg text-sm" placeholder="Nome do cliente...">
            </div>

            <!-- Seleção de peça -->
            <div class="p-4 rounded-lg mb-4" style="background:#0f1117; border:1px solid #2a2d3a;">
                <div class="text-xs text-gray-500 mb-2 font-medium">ADICIONAR ITEM</div>
                <div class="grid grid-cols-3 gap-2">
                    <select id="selPeca" class="col-span-3 px-3 py-2 rounded-lg text-sm" onchange="preencherValor()">
                        <option value="">-- Selecione a peça --</option>
                        <?php foreach ($pecasArr as $p): ?>
                        <option value="<?= $p['id'] ?>"
                            data-preco="<?= $p['valor_venda'] ?>"
                            data-estoque="<?= $p['quantidade'] ?>"
                            data-nome="<?= htmlspecialchars($p['nome']) ?>"
                            data-codigo="<?= htmlspecialchars($p['codigo']) ?>">
                            [<?= htmlspecialchars($p['codigo']) ?>] <?= htmlspecialchars($p['nome']) ?> — <?= formatarDinheiro($p['valor_venda']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" id="selQtd" min="1" value="1" class="px-3 py-2 rounded-lg text-sm" placeholder="Qtd">
                    <input type="text" id="selPreco" class="px-3 py-2 rounded-lg text-sm" placeholder="R$ Preço" readonly style="opacity:0.6;">
                    <button type="button" onclick="adicionarItem()" class="btn-primary rounded-lg text-sm text-white font-medium">+ Add</button>
                </div>
            </div>

            <!-- Itens da venda -->
            <div id="listaItens" class="mb-4 space-y-2 min-h-16">
                <div id="semItens" class="text-center text-gray-600 text-sm py-4">Nenhum item adicionado</div>
            </div>

            <!-- Total -->
            <div class="flex items-center justify-between p-4 rounded-lg mb-4" style="background:#0f1117; border:1px solid #2a2d3a;">
                <span class="font-display text-lg font-bold text-white">TOTAL</span>
                <span id="totalVenda" class="font-display text-2xl font-bold text-green-400">R$ 0,00</span>
            </div>

            <!-- Campos hidden dos itens -->
            <div id="camposHidden"></div>

            <button type="submit" id="btnFinalizar" disabled
                class="w-full py-3 rounded-lg text-white font-semibold text-sm opacity-50 cursor-not-allowed" style="background:#16a34a;">
                FINALIZAR VENDA
            </button>
        </form>
    </div>

    <!-- Histórico de vendas -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:#2a2d3a;">
            <h2 class="font-display text-lg font-bold text-white">Vendas Recentes</h2>
        </div>
        <div class="divide-y overflow-y-auto" style="divide-color:#1e2130; max-height:520px;">
        <?php while ($v = $vendas->fetch_assoc()): ?>
        <div class="flex items-center justify-between px-5 py-3">
            <div>
                <div class="text-sm text-gray-300">
                    <span class="text-gray-500 text-xs">#<?= $v['id'] ?></span>
                    <?= $v['cliente'] ? htmlspecialchars($v['cliente']) : 'Cliente não informado' ?>
                </div>
                <div class="text-xs text-gray-600"><?= $v['total_itens'] ?> item(s) · <?= formatarData($v['criado_em']) ?></div>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-green-400 font-bold font-display"><?= formatarDinheiro($v['total']) ?></span>
                <a href="/oficina_ac/impressao/venda_impressao.php?id=<?= $v['id'] ?>" target="_blank" class="text-blue-400 hover:text-blue-300 text-xs">🖨️</a>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
    </div>
</div>

<script>
const pecas = <?= json_encode($pecasArr) ?>;
let itens = [];

function preencherValor() {
    const sel = document.getElementById('selPeca');
    const opt = sel.options[sel.selectedIndex];
    const preco = opt.dataset.preco || '';
    document.getElementById('selPreco').value = preco ? 'R$ ' + parseFloat(preco).toFixed(2).replace('.',',') : '';
}

function adicionarItem() {
    const sel = document.getElementById('selPeca');
    const opt = sel.options[sel.selectedIndex];
    const qtd = parseInt(document.getElementById('selQtd').value);

    if (!sel.value) { alert('Selecione uma peça!'); return; }
    if (!qtd || qtd < 1) { alert('Informe a quantidade!'); return; }

    const estoque = parseInt(opt.dataset.estoque);
    if (qtd > estoque) { alert(`Estoque insuficiente! Disponível: ${estoque} un.`); return; }

    // Verifica se já foi adicionado
    const existIdx = itens.findIndex(i => i.peca_id == sel.value);
    if (existIdx >= 0) {
        const novaQtd = itens[existIdx].quantidade + qtd;
        if (novaQtd > estoque) { alert('Quantidade total excede o estoque!'); return; }
        itens[existIdx].quantidade = novaQtd;
        itens[existIdx].subtotal = novaQtd * itens[existIdx].valor_unitario;
    } else {
        const preco = parseFloat(opt.dataset.preco);
        itens.push({
            peca_id: sel.value,
            nome: opt.dataset.nome,
            codigo: opt.dataset.codigo,
            quantidade: qtd,
            valor_unitario: preco,
            subtotal: qtd * preco
        });
    }
    renderItens();
    sel.value = '';
    document.getElementById('selQtd').value = 1;
    document.getElementById('selPreco').value = '';
}

function removerItem(idx) {
    itens.splice(idx, 1);
    renderItens();
}

function renderItens() {
    const lista = document.getElementById('listaItens');
    const sem = document.getElementById('semItens');
    const hidden = document.getElementById('camposHidden');
    const btn = document.getElementById('btnFinalizar');
    let total = 0;

    if (itens.length === 0) {
        lista.innerHTML = '<div id="semItens" class="text-center text-gray-600 text-sm py-4">Nenhum item adicionado</div>';
        hidden.innerHTML = '';
        btn.disabled = true;
        btn.classList.add('opacity-50', 'cursor-not-allowed');
        document.getElementById('totalVenda').textContent = 'R$ 0,00';
        return;
    }

    lista.innerHTML = itens.map((item, i) => {
        total += item.subtotal;
        return `<div class="flex items-center justify-between px-3 py-2 rounded-lg" style="background:#0f1117;border:1px solid #2a2d3a;">
            <div>
                <div class="text-sm text-gray-300">${item.nome}</div>
                <div class="text-xs text-gray-600">${item.quantidade}x R$ ${item.valor_unitario.toFixed(2).replace('.',',')}</div>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-green-400 font-bold text-sm">R$ ${item.subtotal.toFixed(2).replace('.',',')}</span>
                <button type="button" onclick="removerItem(${i})" class="text-red-400 hover:text-red-300 text-xs">✕</button>
            </div>
        </div>`;
    }).join('');

    hidden.innerHTML = itens.map((item, i) => `
        <input type="hidden" name="itens[${i}][peca_id]" value="${item.peca_id}">
        <input type="hidden" name="itens[${i}][quantidade]" value="${item.quantidade}">
        <input type="hidden" name="itens[${i}][valor_unitario]" value="${item.valor_unitario}">
        <input type="hidden" name="itens[${i}][subtotal]" value="${item.subtotal}">
    `).join('');

    document.getElementById('totalVenda').textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
    btn.disabled = false;
    btn.classList.remove('opacity-50', 'cursor-not-allowed');
}
</script>

<?php
// Modal de sucesso de venda
$vendaSucesso = null;
if (isset($_GET['venda_concluida']) && isset($_SESSION['venda_sucesso'])) {
    $vendaSucesso = $_SESSION['venda_sucesso'];
    unset($_SESSION['venda_sucesso']);
}
?>

<?php if ($vendaSucesso): ?>
<!-- Modal de Sucesso -->
<div id="modalSucesso" class="fixed inset-0 z-50 flex items-center justify-center" style="background:rgba(0,0,0,0.7);">
    <div class="rounded-2xl p-8 w-full max-w-md text-center shadow-2xl" style="background:#1a1d27; border:1px solid #2a2d3a;">
        <div class="w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-5 text-4xl" style="background:#052e16;">
            ✅
        </div>
        <h2 class="font-display text-3xl font-bold text-white mb-2">Venda Concluída!</h2>
        <p class="text-gray-400 mb-1">Venda <strong class="text-white">#<?= $vendaSucesso['id'] ?></strong> registrada com sucesso.</p>
        <p class="text-green-400 font-display text-2xl font-bold mb-6">R$ <?= $vendaSucesso['total'] ?></p>
        <div class="flex gap-3 justify-center">
            <a href="/oficina_ac/impressao/venda_impressao.php?id=<?= $vendaSucesso['id'] ?>" target="_blank"
               class="flex items-center gap-2 px-6 py-3 rounded-xl font-semibold text-white text-sm"
               style="background:linear-gradient(135deg,#1e40af,#2563eb);">
                🖨️ Imprimir Recibo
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
