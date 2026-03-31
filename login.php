<?php
// login.php - Tela de login
require_once 'config/session.php';
require_once 'config/database.php';

// Se já está logado, vai para dashboard
if (autenticado()) {
    header('Location: /oficina_ac/pages/dashboard.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || empty($senha)) {
        $erro = 'Preencha todos os campos.';
    } else {
        $conn = conectar();
        $stmt = $conn->prepare('SELECT id, nome, senha FROM usuarios WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $usuario = $res->fetch_assoc();
        $stmt->close();
        $conn->close();

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            header('Location: /oficina_ac/pages/dashboard.php');
            exit;
        } else {
            $erro = 'E-mail ou senha incorretos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - OficinaAC</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f0f4f8; }
        .font-display { font-family: 'Rajdhani', sans-serif; }
        .login-card { background: #ffffff; border: 1px solid #e2e8f0; box-shadow: 0 4px 24px rgba(0,0,0,0.08); }
        input {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #1e293b;
            transition: border-color 0.2s;
        }
        input:focus { border-color: #2563eb; outline: none; box-shadow: 0 0 0 2px rgba(37,99,235,0.15); }
        input::placeholder { color: #94a3b8; }
        label { color: #475569; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="login-card rounded-2xl p-8 w-full max-w-md relative z-10">
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl mb-4 text-3xl" style="background:linear-gradient(135deg,#1e40af,#2563eb);">❄️</div>
            <h1 class="font-display text-4xl font-bold tracking-wider" style="color:#1e293b;">OFICINA<span class="text-blue-600">AC</span></h1>
            <p class="text-slate-500 text-sm mt-1">Sistema de Controle de Estoque</p>
        </div>

        <?php if ($erro): ?>
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            ⚠️ <?= htmlspecialchars($erro) ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1.5">E-mail</label>
                <input type="email" name="email" placeholder="admin@oficina.com"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    class="w-full px-4 py-3 rounded-lg text-sm" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1.5">Senha</label>
                <input type="password" name="senha" placeholder="••••••••"
                    class="w-full px-4 py-3 rounded-lg text-sm" required>
            </div>
            <button type="submit"
                class="w-full py-3 rounded-lg font-semibold text-white text-sm mt-2 transition-all duration-200"
                style="background:linear-gradient(135deg,#1e40af,#2563eb);"
                onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                ENTRAR NO SISTEMA
            </button>
        </form>

        <p class="text-center text-xs text-slate-400 mt-6">
            Login padrão: admin@oficina.com / admin123
        </p>
    </div>
</body>
</html>
