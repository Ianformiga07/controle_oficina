<?php
// clientes.php - Cadastro e gerenciamento de clientes
require_once '../config/session.php';
require_once '../config/database.php';
requerLogin();

$conn = conectar();
$tituloPagina = 'Clientes';

// --- EXCLUIR ---
if (isset($_GET['excluir'])) {
    $eid = intval($_GET['excluir']);
    $conn->query("DELETE FROM clientes WHERE id = $eid");
    setMensagem('sucesso', 'Cliente excluído com sucesso.');
    header('Location: /oficina_ac/pages/clientes.php');
    exit;
}

// --- SALVAR / EDITAR ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = intval($_POST['id'] ?? 0);
    $nome     = trim($_POST['nome'] ?? '');
    $cpf_cnpj = trim($_POST['cpf_cnpj'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $cidade   = trim($_POST['cidade'] ?? '');
    $obs      = trim($_POST['observacao'] ?? '');

    if (empty($nome)) {
        setMensagem('erro', 'O nome do cliente é obrigatório.');
        header('Location: /oficina_ac/pages/clientes.php');
        exit;
    }

    if ($id > 0) {
        // Edição
        $stmt = $conn->prepare('UPDATE clientes SET nome=?, cpf_cnpj=?, telefone=?, email=?, endereco=?, cidade=?, observacao=? WHERE id=?');
        $stmt->bind_param('sssssssi', $nome, $cpf_cnpj, $telefone, $email, $endereco, $cidade, $obs, $id);
        $stmt->execute();
        $stmt->close();
        setMensagem('sucesso', 'Cliente atualizado com sucesso!');
    } else {
        // Inserção
        $stmt = $conn->prepare('INSERT INTO clientes (nome, cpf_cnpj, telefone, email, endereco, cidade, observacao) VALUES (?,?,?,?,?,?,?)');
        $stmt->bind_param('sssssss', $nome, $cpf_cnpj, $telefone, $email, $endereco, $cidade, $obs);
        $stmt->execute();
        $stmt->close();
        setMensagem('sucesso', 'Cliente cadastrado com sucesso!');
    }
    header('Location: /oficina_ac/pages/clientes.php');
    exit;
}

// --- BUSCA ---
$busca = trim($_GET['busca'] ?? '');
if ($busca) {
    $b = '%' . $conn->real_escape_string($busca) . '%';
    $clientes = $conn->query("SELECT * FROM clientes WHERE nome LIKE '$b' OR cpf_cnpj LIKE '$b' OR telefone LIKE '$b' ORDER BY nome");
} else {
    $clientes = $conn->query("SELECT * FROM clientes ORDER BY nome");
}

// --- EDITAR (busca dados para preencher form) ---
$editando = null;
if (isset($_GET['editar'])) {
    $eid = intval($_GET['editar']);
    $res = $conn->query("SELECT * FROM clientes WHERE id = $eid");
    $editando = $res->fetch_assoc();
}

include '../includes/header.php';
?>

<div class="flex flex-col gap-6">

    <!-- Form cadastro / edição -->
    <div class="card rounded-xl p-6">
        <h2 class="font-display text-xl font-bold text-slate-800 mb-5">
            <?= $editando ? '<i class="fa-solid fa-pen"></i> Editar Cliente' : '<i class="fa-solid fa-user"></i> Novo Cliente' ?>
        </h2>
        <form method="POST">
            <?php if ($editando): ?>
            <input type="hidden" name="id" value="<?= $editando['id'] ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="lg:col-span-2">
                    <label class="block text-xs text-slate-500 mb-1">Nome Completo *</label>
                    <input type="text" name="nome" required placeholder="Nome do cliente"
                        value="<?= htmlspecialchars($editando['nome'] ?? '') ?>"
                        class="w-full px-3 py-2 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">CPF / CNPJ</label>
                    <input type="text" name="cpf_cnpj" placeholder="000.000.000-00"
                        value="<?= htmlspecialchars($editando['cpf_cnpj'] ?? '') ?>"
                        class="w-full px-3 py-2 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Telefone / WhatsApp</label>
                    <input type="text" name="telefone" placeholder="(63) 99999-9999"
                        value="<?= htmlspecialchars($editando['telefone'] ?? '') ?>"
                        class="w-full px-3 py-2 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">E-mail</label>
                    <input type="email" name="email" placeholder="cliente@email.com"
                        value="<?= htmlspecialchars($editando['email'] ?? '') ?>"
                        class="w-full px-3 py-2 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Cidade</label>
                    <input type="text" name="cidade" placeholder="Palmas - TO"
                        value="<?= htmlspecialchars($editando['cidade'] ?? '') ?>"
                        class="w-full px-3 py-2 rounded-lg text-sm">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-xs text-slate-500 mb-1">Endereço</label>
                    <input type="text" name="endereco" placeholder="Rua, número, bairro..."
                        value="<?= htmlspecialchars($editando['endereco'] ?? '') ?>"
                        class="w-full px-3 py-2 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Observações</label>
                    <input type="text" name="observacao" placeholder="Observações..."
                        value="<?= htmlspecialchars($editando['observacao'] ?? '') ?>"
                        class="w-full px-3 py-2 rounded-lg text-sm">
                </div>
            </div>

            <div class="flex gap-3 mt-5">
                <button type="submit" class="btn-primary text-white px-6 py-2.5 rounded-lg text-sm font-semibold">
                    <?= $editando ? '<i class="fa-solid fa-floppy-disk"></i> Salvar Alterações' : '+ Cadastrar Cliente' ?>
                </button>
                <?php if ($editando): ?>
                <a href="/oficina_ac/pages/clientes.php" class="px-6 py-2.5 rounded-lg text-sm font-semibold text-slate-600 hover:text-slate-900 transition-colors" style="background:#f1f5f9; border:1px solid #cbd5e1;">
                    <i class="fa-solid fa-xmark"></i> Cancelar
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Lista de clientes -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b flex items-center justify-between" style="border-color:#d1e3f5;">
            <h2 class="font-display text-lg font-bold text-slate-800"><i class="fa-solid fa-clipboard-list"></i> Clientes Cadastrados</h2>
            <form method="GET" class="flex gap-2">
                <input type="text" name="busca" value="<?= htmlspecialchars($busca) ?>"
                    placeholder="Buscar por nome, CPF, telefone..."
                    class="px-3 py-1.5 rounded-lg text-sm w-64">
                <button type="submit" class="btn-primary text-white px-4 py-1.5 rounded-lg text-sm"><i class="fa-solid fa-magnifying-glass"></i></button>
                <?php if ($busca): ?>
                <a href="/oficina_ac/pages/clientes.php" class="px-4 py-1.5 rounded-lg text-sm text-slate-600 hover:text-slate-900 transition-colors" style="background:#f1f5f9; border:1px solid #cbd5e1;"><i class="fa-solid fa-xmark"></i></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-3">#</th>
                        <th class="px-6 py-3">Nome</th>
                        <th class="px-6 py-3">CPF/CNPJ</th>
                        <th class="px-6 py-3">Telefone</th>
                        <th class="px-6 py-3">Cidade</th>
                        <th class="px-6 py-3">Cadastro</th>
                        <th class="px-6 py-3 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $total = 0;
                while ($c = $clientes->fetch_assoc()):
                    $total++;
                ?>
                <tr>
                    <td class="px-6 py-3 text-slate-400"><?= $c['id'] ?></td>
                    <td class="px-6 py-3">
                        <div class="font-medium text-slate-700"><?= htmlspecialchars($c['nome']) ?></div>
                        <?php if ($c['email']): ?>
                        <div class="text-xs text-slate-400"><?= htmlspecialchars($c['email']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-3 text-slate-500"><?= htmlspecialchars($c['cpf_cnpj'] ?: '—') ?></td>
                    <td class="px-6 py-3 text-slate-600"><?= htmlspecialchars($c['telefone'] ?: '—') ?></td>
                    <td class="px-6 py-3 text-slate-500"><?= htmlspecialchars($c['cidade'] ?: '—') ?></td>
                    <td class="px-6 py-3 text-slate-500 text-xs"><?= formatarData($c['criado_em']) ?></td>
                    <td class="px-6 py-3 text-right">
                        <a href="?editar=<?= $c['id'] ?>" class="text-blue-600 hover:text-blue-800 mr-3 text-xs font-medium"><i class="fa-solid fa-pen"></i> Editar</a>
                        <a href="?excluir=<?= $c['id'] ?>" class="text-red-500 hover:text-red-700 text-xs font-medium"
                           onclick="return confirm('Excluir cliente <?= htmlspecialchars(addslashes($c['nome'])) ?>?')"><i class="fa-solid fa-trash"></i> Excluir</a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($total === 0): ?>
                <tr><td colspan="7" class="px-6 py-8 text-center text-slate-400">
                    <?= $busca ? 'Nenhum cliente encontrado para "' . htmlspecialchars($busca) . '"' : 'Nenhum cliente cadastrado ainda.' ?>
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total > 0): ?>
        <div class="px-6 py-3 border-t text-xs text-slate-400" style="border-color:#d1e3f5;">
            <?= $total ?> cliente<?= $total != 1 ? 's' : '' ?> encontrado<?= $total != 1 ? 's' : '' ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
