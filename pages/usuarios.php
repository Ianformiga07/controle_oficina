<?php
// usuarios.php - Gerenciamento de usuários do sistema
require_once '../config/session.php';
require_once '../config/database.php';
requerLogin();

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
    $uid_edit = intval($_POST['usuario_id'] ?? 0);

    if (empty($nome) || empty($email)) {
        setMensagem('erro', 'Nome e e-mail são obrigatórios.');
    } else {
        if ($uid_edit > 0) {
            // Atualizar
            if (!empty($senha)) {
                $hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE usuarios SET nome=?, email=?, senha=? WHERE id=?');
                $stmt->bind_param('sssi', $nome, $email, $hash, $uid_edit);
            } else {
                $stmt = $conn->prepare('UPDATE usuarios SET nome=?, email=? WHERE id=?');
                $stmt->bind_param('ssi', $nome, $email, $uid_edit);
            }
            $stmt->execute();
            setMensagem('sucesso', 'Usuário atualizado com sucesso.');
        } else {
            // Inserir
            if (empty($senha)) {
                setMensagem('erro', 'Informe uma senha para o novo usuário.');
            } else {
                $hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO usuarios (nome, email, senha) VALUES (?,?,?)');
                $stmt->bind_param('sss', $nome, $email, $hash);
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
    $res = $conn->query("SELECT id, nome, email, criado_em FROM usuarios WHERE id = $id");
    $usuarioEdit = $res->fetch_assoc();
}

// Lista
$usuarios = $conn->query('SELECT id, nome, email, criado_em FROM usuarios ORDER BY nome');

include '../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Formulário -->
    <div class="card rounded-xl p-6">
        <h2 class="font-display text-xl font-bold text-white mb-5">
            <?= $usuarioEdit ? '✏️ Editar Usuário' : '➕ Novo Usuário' ?>
        </h2>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="usuario_id" value="<?= $usuarioEdit['id'] ?? 0 ?>">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Nome Completo *</label>
                <input type="text" name="nome" value="<?= htmlspecialchars($usuarioEdit['nome'] ?? '') ?>"
                    class="w-full px-3 py-2 rounded-lg text-sm" placeholder="Nome do usuário" required>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">E-mail *</label>
                <input type="email" name="email" value="<?= htmlspecialchars($usuarioEdit['email'] ?? '') ?>"
                    class="w-full px-3 py-2 rounded-lg text-sm" placeholder="email@exemplo.com" required>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">
                    Senha <?= $usuarioEdit ? '<span class="text-gray-600">(deixe em branco para não alterar)</span>' : '*' ?>
                </label>
                <input type="password" name="senha"
                    class="w-full px-3 py-2 rounded-lg text-sm" placeholder="••••••••"
                    <?= $usuarioEdit ? '' : 'required' ?>>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="btn-primary px-6 py-2 rounded-lg text-sm font-semibold text-white">
                    <?= $usuarioEdit ? 'Atualizar' : 'Criar Usuário' ?>
                </button>
                <?php if ($usuarioEdit): ?>
                <a href="/oficina_ac/pages/usuarios.php" class="px-6 py-2 rounded-lg text-sm font-semibold text-gray-400 hover:text-white" style="background:#1e2130;">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Lista de usuários -->
    <div class="card rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:#2a2d3a;">
            <h2 class="font-display text-lg font-bold text-white">Usuários Cadastrados</h2>
        </div>
        <div class="divide-y" style="divide-color:#1e2130;">
        <?php while ($u = $usuarios->fetch_assoc()): ?>
        <div class="flex items-center justify-between px-5 py-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold text-white"
                    style="background:linear-gradient(135deg,#1e40af,#2563eb);">
                    <?= strtoupper(substr($u['nome'], 0, 1)) ?>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-200 flex items-center gap-2">
                        <?= htmlspecialchars($u['nome']) ?>
                        <?php if ($u['id'] == $_SESSION['usuario_id']): ?>
                        <span class="text-xs px-1.5 py-0.5 rounded bg-blue-900 text-blue-400">você</span>
                        <?php endif; ?>
                    </div>
                    <div class="text-xs text-gray-600"><?= htmlspecialchars($u['email']) ?></div>
                </div>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <a href="?acao=editar&id=<?= $u['id'] ?>" class="text-blue-400 hover:text-blue-300">✏️ Editar</a>
                <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                <a href="?acao=excluir&id=<?= $u['id'] ?>" class="text-red-400 hover:text-red-300"
                   onclick="return confirm('Excluir este usuário?')">🗑️ Excluir</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
