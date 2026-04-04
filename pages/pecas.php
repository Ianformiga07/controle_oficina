<?php
// pecas.php - Cadastro e listagem de peças
require_once '../config/session.php';
require_once '../config/database.php';
requerLogin();

$conn = conectar();
$tituloPagina = 'Peças';
$acao = $_GET['acao'] ?? 'listar';
$id = intval($_GET['id'] ?? 0);

// --- EXCLUIR ---
if ($acao === 'excluir' && $id > 0) {
    // Verifica se tem movimentações
    $res = $conn->query("SELECT COUNT(*) as c FROM movimentacoes WHERE peca_id = $id");
    if ($res->fetch_assoc()['c'] > 0) {
        setMensagem('erro', 'Não é possível excluir: peça possui movimentações registradas.');
    } else {
        $conn->query("DELETE FROM pecas WHERE id = $id");
        setMensagem('sucesso', 'Peça excluída com sucesso.');
    }
    header('Location: /oficina_ac/pages/pecas.php');
    exit;
}

// --- SALVAR (novo ou editar) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome       = trim($_POST['nome'] ?? '');
    $codigo     = trim($_POST['codigo'] ?? '');
    $descricao  = trim($_POST['descricao'] ?? '');
    $quantidade = intval($_POST['quantidade'] ?? 0);
    $estoque_minimo = intval($_POST['estoque_minimo'] ?? 5);
    $val_compra = floatval(str_replace(',', '.', $_POST['valor_compra'] ?? 0));
    $val_venda  = floatval(str_replace(',', '.', $_POST['valor_venda'] ?? 0));
    $peca_id    = intval($_POST['peca_id'] ?? 0);

    if (empty($nome) || empty($codigo)) {
        setMensagem('erro', 'Nome e código são obrigatórios.');
    } else {
        if ($peca_id > 0) {
            // Atualizar
            $stmt = $conn->prepare('UPDATE pecas SET nome=?,codigo=?,descricao=?,quantidade=?,estoque_minimo=?,valor_compra=?,valor_venda=? WHERE id=?');
            $stmt->bind_param('sssiiidi', $nome, $codigo, $descricao, $quantidade, $estoque_minimo, $val_compra, $val_venda, $peca_id);
            $stmt->execute();
            setMensagem('sucesso', 'Peça atualizada com sucesso.');
        } else {
            // Inserir
            $stmt = $conn->prepare('INSERT INTO pecas (nome,codigo,descricao,quantidade,estoque_minimo,valor_compra,valor_venda) VALUES (?,?,?,?,?,?,?)');
            $stmt->bind_param('sssiiid', $nome, $codigo, $descricao, $quantidade, $estoque_minimo, $val_compra, $val_venda);
            if (!$stmt->execute()) {
                setMensagem('erro', 'Código já cadastrado ou erro ao salvar.');
            } else {
                setMensagem('sucesso', 'Peça cadastrada com sucesso!');
            }
        }
        $stmt->close();
        header('Location: /oficina_ac/pages/pecas.php');
        exit;
    }
}

// --- CARREGAR PARA EDIÇÃO ---
$pecaEdit = null;
if ($acao === 'editar' && $id > 0) {
    $res = $conn->query("SELECT * FROM pecas WHERE id = $id");
    $pecaEdit = $res->fetch_assoc();
}

// --- BUSCA ---
$busca = trim($_GET['busca'] ?? '');
$sql = 'SELECT * FROM pecas';
if ($busca) {
    $b = $conn->real_escape_string($busca);
    $sql .= " WHERE nome LIKE '%$b%' OR codigo LIKE '%$b%'";
}
$sql .= ' ORDER BY nome ASC';
$pecas = $conn->query($sql);

include '../includes/header.php';
?>

<!-- Formulário -->
<div class="card rounded-xl p-6 mb-6">
    <h2 class="font-display text-lg font-bold text-slate-800 mb-4">
        <?= $pecaEdit ? '<i class="fa-solid fa-pen"></i> Editar Peça' : '<i class="fa-solid fa-plus"></i> Nova Peça' ?>
    </h2>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <input type="hidden" name="peca_id" value="<?= $pecaEdit['id'] ?? 0 ?>">
        <div>
            <label class="block text-xs text-slate-500 mb-1">Nome da Peça *</label>
            <input type="text" name="nome" value="<?= htmlspecialchars($pecaEdit['nome'] ?? '') ?>"
                class="w-full px-3 py-2 rounded-lg text-sm" placeholder="Ex: Compressor Sanden 508" required>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Código *</label>
            <input type="text" name="codigo" value="<?= htmlspecialchars($pecaEdit['codigo'] ?? '') ?>"
                class="w-full px-3 py-2 rounded-lg text-sm" placeholder="Ex: COMP-001" required>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Quantidade Inicial</label>
            <input type="number" name="quantidade" value="<?= $pecaEdit['quantidade'] ?? 0 ?>"
                class="w-full px-3 py-2 rounded-lg text-sm" min="0">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Estoque Mínimo</label>
            <input type="number" name="estoque_minimo" value="<?= $pecaEdit['estoque_minimo'] ?? 5 ?>"
                class="w-full px-3 py-2 rounded-lg text-sm" min="0">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Valor de Compra (R$)</label>
            <input type="number" name="valor_compra" value="<?= $pecaEdit['valor_compra'] ?? '' ?>"
                class="w-full px-3 py-2 rounded-lg text-sm" step="0.01" min="0" placeholder="0.00">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Valor de Venda (R$)</label>
            <input type="number" name="valor_venda" value="<?= $pecaEdit['valor_venda'] ?? '' ?>"
                class="w-full px-3 py-2 rounded-lg text-sm" step="0.01" min="0" placeholder="0.00">
        </div>
        <div class="md:col-span-2 lg:col-span-3">
            <label class="block text-xs text-slate-500 mb-1">Descrição</label>
            <textarea name="descricao" rows="2" class="w-full px-3 py-2 rounded-lg text-sm" placeholder="Descrição opcional..."><?= htmlspecialchars($pecaEdit['descricao'] ?? '') ?></textarea>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="btn-primary px-6 py-2 rounded-lg text-sm font-semibold text-white">
                <?= $pecaEdit ? 'Atualizar' : 'Cadastrar' ?>
            </button>
            <?php if ($pecaEdit): ?>
            <a href="/oficina_ac/pages/pecas.php" class="px-6 py-2 rounded-lg text-sm font-semibold text-slate-600 hover:text-slate-900" style="background:#f1f5f9; border:1px solid #cbd5e1;">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Busca + Listagem -->
<div class="card rounded-xl overflow-hidden">
    <div class="px-5 py-4 border-b flex items-center justify-between" style="border-color:#d1e3f5;">
        <h2 class="font-display text-lg font-bold text-slate-800">Peças Cadastradas</h2>
        <form method="GET" class="flex gap-2">
            <input type="text" name="busca" value="<?= htmlspecialchars($busca) ?>"
                placeholder="Buscar por nome ou código..." class="px-3 py-1.5 rounded-lg text-sm w-56">
            <button type="submit" class="btn-primary px-4 py-1.5 rounded-lg text-sm text-white">Buscar</button>
        </form>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-slate-500 uppercase tracking-wider">
                <th class="px-5 py-3">Código</th>
                <th class="px-5 py-3">Nome</th>
                <th class="px-5 py-3 text-center">Qtd</th>
                <th class="px-5 py-3 text-center">Mínimo</th>
                <th class="px-5 py-3 text-right">Vl. Compra</th>
                <th class="px-5 py-3 text-right">Vl. Venda</th>
                <th class="px-5 py-3 text-center">Status</th>
                <th class="px-5 py-3 text-center">Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($p = $pecas->fetch_assoc()): ?>
        <tr>
            <td class="px-5 py-3 font-mono text-slate-500 text-xs"><?= htmlspecialchars($p['codigo']) ?></td>
            <td class="px-5 py-3 text-slate-700 font-medium"><?= htmlspecialchars($p['nome']) ?></td>
            <td class="px-5 py-3 text-center font-bold <?= $p['quantidade'] == 0 ? 'text-red-400' : ($p['quantidade'] <= $p['estoque_minimo'] ? 'text-yellow-400' : 'text-slate-800') ?>">
                <?= $p['quantidade'] ?>
            </td>
            <td class="px-5 py-3 text-center text-slate-500"><?= $p['estoque_minimo'] ?></td>
            <td class="px-5 py-3 text-right text-slate-500"><?= formatarDinheiro($p['valor_compra']) ?></td>
            <td class="px-5 py-3 text-right text-green-400 font-medium"><?= formatarDinheiro($p['valor_venda']) ?></td>
            <td class="px-5 py-3 text-center">
                <?php if ($p['quantidade'] == 0): ?>
                <span class="px-2 py-0.5 rounded text-xs bg-red-100 text-red-700">Sem estoque</span>
                <?php elseif ($p['quantidade'] <= $p['estoque_minimo']): ?>
                <span class="px-2 py-0.5 rounded text-xs bg-yellow-100 text-yellow-700 badge-low">Estoque baixo</span>
                <?php else: ?>
                <span class="px-2 py-0.5 rounded text-xs bg-green-100 text-green-700">OK</span>
                <?php endif; ?>
            </td>
            <td class="px-5 py-3 text-center">
                <a href="?acao=editar&id=<?= $p['id'] ?>" class="text-blue-600 hover:text-blue-800 text-xs mr-3"><i class="fa-solid fa-pen"></i> Editar</a>
                <a href="?acao=excluir&id=<?= $p['id'] ?>" class="text-red-500 hover:text-red-700 text-xs"
                   onclick="return confirm('Excluir esta peça?')"><i class="fa-solid fa-trash"></i> Excluir</a>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
