<?php
// login.php - Tela de login
require_once 'config/session.php';
require_once 'config/database.php';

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
        $stmt = $conn->prepare('SELECT id, nome, senha, perfil FROM usuarios WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $usuario = $res->fetch_assoc();
        $stmt->close();
        $conn->close();

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_perfil'] = $usuario['perfil'];
            if ($usuario['perfil'] === 'admin') {
                header('Location: /oficina_ac/pages/dashboard.php');
            } else {
                header('Location: /oficina_ac/pages/vendas.php');
            }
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #dbeafe 0%, #eff6ff 50%, #e0f2fe 100%);
            min-height: 100vh;
        }
        .font-display { font-family: 'Rajdhani', sans-serif; }
        .login-card {
            background: #ffffff;
            border: 1px solid #bfdbfe;
            box-shadow: 0 8px 32px rgba(25,118,210,0.12);
        }
        .logo-icon { background: linear-gradient(135deg, #1565c0, #1976d2); }
        input {
            background: #f4f9ff;
            border: 1px solid #bfdbfe;
            color: #1e293b;
            transition: border-color 0.2s;
        }
        input:focus {
            border-color: #1976d2;
            outline: none;
            box-shadow: 0 0 0 3px rgba(25,118,210,0.15);
            background: #ffffff;
        }
        input::placeholder { color: #94afc8; }
        label { color: #334e68; }
        .btn-login {
            background: linear-gradient(135deg, #1565c0, #1976d2);
            transition: opacity 0.2s, transform 0.1s;
        }
        .btn-login:hover { opacity: 0.92; }
        .btn-login:active { transform: scale(0.98); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="login-card rounded-2xl p-8 w-full max-w-md">
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="logo-icon inline-flex items-center justify-center w-16 h-16 rounded-2xl mb-4">
                <i class="fa-solid fa-snowflake text-white text-3xl"></i>
            </div>
            <h1 class="font-display text-4xl font-bold tracking-wider" style="color:#1565c0;">
                OFICINA<span style="color:#1976d2;">AC</span>
            </h1>
            <p class="text-sm mt-1" style="color:#94afc8;">Sistema de Controle de Estoque</p>
        </div>

        <?php if ($erro): ?>
        <div class="mb-4 px-4 py-3 rounded-lg flex items-center gap-2 text-sm"
             style="background:#fef2f2; border:1px solid #fca5a5; color:#991b1b;">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <?= htmlspecialchars($erro) ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1.5">
                    <i class="fa-solid fa-envelope mr-1 text-blue-400"></i> E-mail
                </label>
                <input type="email" name="email" placeholder="admin@oficina.com"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    class="w-full px-4 py-3 rounded-lg text-sm" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1.5">
                    <i class="fa-solid fa-lock mr-1 text-blue-400"></i> Senha
                </label>
                <input type="password" name="senha" placeholder="••••••••"
                    class="w-full px-4 py-3 rounded-lg text-sm" required>
            </div>
            <button type="submit" class="btn-login w-full py-3 rounded-lg font-semibold text-white text-sm mt-2">
                <i class="fa-solid fa-right-to-bracket mr-2"></i>ENTRAR NO SISTEMA
            </button>
        </form>

        <p class="text-center text-xs mt-6" style="color:#94afc8;">
            <i class="fa-solid fa-circle-info mr-1"></i>
            Login padrão: admin@oficina.com / admin123
        </p>
    </div>
</body>
</html>
