<?php
// usuarios.php - Gerenciamento de usuários do sistema
require_once '../config/session.php';
require_once '../config/database.php';
requerAdmin();

$conn = conectar();
$tituloPagina = 'Usuários';
$acao = $_GET['acao'] ?? 'listar';
$id   = intval($_GET['id'] ?? 0);

// --- EXCLUIR ---
if ($acao === 'excluir' && $id > 0) {
    if ($id === intval($_SESSION['usuario_id'])) {
        setMensagem('erro', 'Você não pode excluir seu próprio usuário.');
    } else {
        $conn->query("DELETE FROM usuarios WHERE id = $id");
        setMensagem('sucesso', 'Usuário excluído com sucesso.');
    }
    header('Location: /oficina_ac/pages/usuarios.php');
    exit;
}

// --- SALVAR ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome    = trim($_POST['nome'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $senha   = $_POST['senha'] ?? '';
    $perfil  = in_array($_POST['perfil'] ?? '', ['admin','vendedor']) ? $_POST['perfil'] : 'vendedor';
    $uid_edit = intval($_POST['usuario_id'] ?? 0);

    if (empty($nome) || empty($email)) {
        setMensagem('erro', 'Nome e e-mail são obrigatórios.');
    } else {
        if ($uid_edit > 0) {
            if (!empty($senha)) {
                $hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE usuarios SET nome=?, email=?, senha=?, perfil=? WHERE id=?');
                $stmt->bind_param('ssssi', $nome, $email, $hash, $perfil, $uid_edit);
            } else {
                $stmt = $conn->prepare('UPDATE usuarios SET nome=?, email=?, perfil=? WHERE id=?');
                $stmt->bind_param('sssi', $nome, $email, $perfil, $uid_edit);
            }
            $stmt->execute();
            setMensagem('sucesso', 'Usuário atualizado com sucesso.');
        } else {
            if (empty($senha)) {
                setMensagem('erro', 'Informe uma senha para o novo usuário.');
            } else {
                $hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO usuarios (nome, email, senha, perfil) VALUES (?,?,?,?)');
                $stmt->bind_param('ssss', $nome, $email, $hash, $perfil);
                if (!$stmt->execute()) {
                    setMensagem('erro', 'E-mail já cadastrado ou erro ao salvar.');
                } else {
                    setMensagem('sucesso', 'Usuário criado com sucesso!');
                }
            }
        }
        if (isset($stmt)) $stmt->close();
        header('Location: /oficina_ac/pages/usuarios.php');
        exit;
    }
}

// --- CARREGAR PARA EDIÇÃO ---
$usuarioEdit = null;
if ($acao === 'editar' && $id > 0) {
    $res = $conn->query("SELECT id, nome, email, perfil, criado_em FROM usuarios WHERE id = $id");
    $usuarioEdit = $res->fetch_assoc();
}

// Lista
$usuarios = $conn->query('SELECT id, nome, email, perfil, criado_em FROM usuarios ORDER BY nome');

include '../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Formulário -->
    <div class="card rounded-xl p-6">
        <h2 class="font-display text-xl font-bold text-slate-800 mb-5">
            <?= $usuarioEdit ? '<i class="fa-solid fa-pen"></i> Editar Usuário' : '<i class="fa-solid fa-plus"></i> Novo Usuário' ?>
        </h2>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="usuario_id" value="<?= $usuarioEdit['id'] ?? 0 ?>">
            <div>
                <label class="block text-xs text-slate-500 mb-1">Nome Completo *</label>
                <input type="text" name="nome" value="<?= htmlspecialchars($usuarioEdit['nome'] ?? '') ?>"
                    class="w-full px-3 py-2 rounded-lg text-sm" placeholder="Nome do usuário" required>
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">E-mail *</label>
                <input type="email" name="email" value="<?= htmlspecialchars($usuarioEdit['email'] ?? '') ?>"
                    class="w-full px-3 py-2 rounded-lg text-sm" placeholder="email@exemplo.com" required>
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">
                    Senha <?= $usuarioEdit ? '<span class="text-slate-400">(deixe em branco para não alterar)</span>' : '*' ?>
                </label>
                <input type="password" name="senha"
                    class="w-full px-3 py-2 rounded-lg text-sm" placeholder="••••••••"
                    <?= $usuarioEdit ? '' : 'required' ?>>
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">Perfil de Acesso *</label>
                <div class="grid grid-cols-2 gap-3 mt-1">
                    <label class="flex items-center gap-3 px-4 py-3 rounded-lg cursor-pointer border-2 transition-all
                        <?= ($usuarioEdit['perfil'] ?? 'vendedor') === 'admin' ? 'border-blue-500 bg-blue-50' : 'border-slate-200 bg-slate-50 hover:border-blue-300' ?>"
                        onclick="this.parentElement.querySelectorAll('label').forEach(l=>l.classList.remove('border-blue-500','bg-blue-50'));this.classList.add('border-blue-500','bg-blue-50')">
                        <input type="radio" name="perfil" value="admin" class="text-blue-600"
                            <?= ($usuarioEdit['perfil'] ?? 'vendedor') === 'admin' ? 'checked' : '' ?>>
                        <div>
                            <div class="text-sm font-semibold text-slate-700"><i class="fa-solid fa-shield-halved text-blue-500 mr-1"></i> Admin</div>
                            <div class="text-xs text-slate-400">Acesso total ao sistema</div>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 px-4 py-3 rounded-lg cursor-pointer border-2 transition-all
                        <?= ($usuarioEdit['perfil'] ?? 'vendedor') === 'vendedor' ? 'border-green-500 bg-green-50' : 'border-slate-200 bg-slate-50 hover:border-green-300' ?>"
                        onclick="this.parentElement.querySelectorAll('label').forEach(l=>l.classList.remove('border-green-500','bg-green-50','border-blue-500','bg-blue-50'));this.classList.add('border-green-500','bg-green-50')">
                        <input type="radio" name="perfil" value="vendedor" class="text-green-600"
                            <?= ($usuarioEdit['perfil'] ?? 'vendedor') === 'vendedor' ? 'checked' : '' ?>>
                        <div>
                            <div class="text-sm font-semibold text-slate-700"><i class="fa-solid fa-tag text-green-500 mr-1"></i> Vendedor</div>
                            <div class="text-xs text-slate-400">Vendas e orçamentos</div>
                        </div>
                    </label>
                </div>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="btn-primary px-6 py-2 rounded-lg text-sm font-semibold text-white">
                    <?= $usuarioEdit ? 'Atualizar' : 'Criar Usuário' ?>
                </button>
                <?php if ($usuarioEdit): ?>
                <a href="/oficina_ac/pages/usuarios.php" class="px-6 py-2 rounded-lg text-sm font-semibold text-slate-600 hover:text-slate-900" style="background:#f1f5f9; border:1px solid #cbd5e1;">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Lista de usuários -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:#d1e3f5;">
            <h2 class="font-display text-lg font-bold text-slate-800">Usuários Cadastrados</h2>
        </div>
        <div class="divide-y" style="divide-color:#e2eef9;">
        <?php while ($u = $usuarios->fetch_assoc()): ?>
        <div class="flex items-center justify-between px-5 py-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold text-white flex-shrink-0"
                    style="background:linear-gradient(135deg,<?= $u['perfil']==='admin' ? '#1e40af,#2563eb' : '#15803d,#16a34a' ?>);">
                    <?= strtoupper(substr($u['nome'], 0, 1)) ?>
                </div>
                <div>
                    <div class="text-sm font-medium text-slate-700 flex items-center gap-2 flex-wrap">
                        <?= htmlspecialchars($u['nome']) ?>
                        <?php if ($u['id'] == $_SESSION['usuario_id']): ?>
                        <span class="text-xs px-1.5 py-0.5 rounded bg-slate-100 text-slate-500">você</span>
                        <?php endif; ?>
                        <?php if ($u['perfil'] === 'admin'): ?>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 font-semibold">
                            <i class="fa-solid fa-shield-halved mr-0.5"></i> Admin
                        </span>
                        <?php else: ?>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-700 font-semibold">
                            <i class="fa-solid fa-tag mr-0.5"></i> Vendedor
                        </span>
                        <?php endif; ?>
                    </div>
                    <div class="text-xs text-slate-400"><?= htmlspecialchars($u['email']) ?></div>
                </div>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <a href="?acao=editar&id=<?= $u['id'] ?>" class="text-blue-600 hover:text-blue-800"><i class="fa-solid fa-pen"></i> Editar</a>
                <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                <a href="?acao=excluir&id=<?= $u['id'] ?>" class="text-red-500 hover:text-red-700"
                   onclick="return confirm('Excluir este usuário?')"><i class="fa-solid fa-trash"></i> Excluir</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
