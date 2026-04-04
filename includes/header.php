<?php
// includes/header.php - Cabeçalho e menu de navegação
$paginaAtual = basename($_SERVER['PHP_SELF'], '.php');

require_once __DIR__ . '/../config/database.php';
$_conn_hdr = conectar();
$_estBaixo   = $_conn_hdr->query('SELECT COUNT(*) as c FROM pecas WHERE quantidade <= estoque_minimo')->fetch_assoc()['c'];
$_semEstoque = $_conn_hdr->query('SELECT COUNT(*) as c FROM pecas WHERE quantidade = 0')->fetch_assoc()['c'];
$_conn_hdr->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OficinaAC — <?= htmlspecialchars($tituloPagina ?? 'Sistema') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #eef4fb; color: #1e293b; }
        .font-display { font-family: 'Rajdhani', sans-serif; }

        /* Sidebar */
        .sidebar { background: #ffffff; border-right: 1px solid #d1e3f5; }
        .sidebar-logo-area { border-bottom: 1px solid #d1e3f5; }
        .nav-section-label { color: #94afc8; }

        .nav-link { color: #5a7896; transition: all 0.2s; border-left: 3px solid transparent; }
        .nav-link:hover { border-left-color: #2196f3; background: rgba(33,150,243,0.07); color: #1565c0; }
        .nav-link.active { border-left-color: #1976d2; background: rgba(25,118,210,0.10); color: #1565c0; font-weight: 600; }
        .nav-link i { width: 16px; text-align: center; }

        /* Cards */
        .card { background: #ffffff; border: 1px solid #d1e3f5; box-shadow: 0 1px 4px rgba(25,100,200,0.06); }

        /* Topbar */
        .topbar { background: #ffffff; border-bottom: 1px solid #d1e3f5; }

        /* Alertas sidebar */
        .alert-sem-estoque { background: #fef2f2; border: 1px solid #fca5a5; }
        .alert-sem-estoque span { color: #dc2626; }
        .alert-estoque-baixo { background: #fffbeb; border: 1px solid #fcd34d; }
        .alert-estoque-baixo span { color: #d97706; }

        /* Badges pulsantes */
        .badge-low { animation: pulse-anim 2s infinite; }
        @keyframes pulse-anim { 0%,100%{opacity:1} 50%{opacity:.55} }

        /* Botões */
        .btn-primary { background: #1976d2; color: #fff; transition: background 0.2s; }
        .btn-primary:hover { background: #1565c0; }
        .btn-danger { background: #dc2626; color: #fff; transition: background 0.2s; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-success { background: #16a34a; color: #fff; transition: background 0.2s; }
        .btn-success:hover { background: #15803d; }
        .btn-secondary { background: #e2eef9; color: #1565c0; border: 1px solid #b8d4ee; transition: background 0.2s; }
        .btn-secondary:hover { background: #cde0f4; }

        /* Inputs */
        input, select, textarea {
            background: #f4f9ff !important;
            border: 1px solid #c0d8ef !important;
            color: #1e293b !important;
        }
        input:focus, select:focus, textarea:focus {
            border-color: #1976d2 !important;
            outline: none !important;
            box-shadow: 0 0 0 2px rgba(25,118,210,0.15) !important;
        }
        input::placeholder, textarea::placeholder { color: #94afc8 !important; }

        /* Tabela */
        table { border-collapse: collapse; width: 100%; }
        thead th { background: #e8f1fb; color: #1565c0; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; }
        tbody tr { border-bottom: 1px solid #e2eef9; transition: background 0.15s; }
        tbody tr:hover { background: #f0f7ff; }
        tbody td { color: #334e68; }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: #eef4fb; }
        ::-webkit-scrollbar-thumb { background: #90b8e0; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #1976d2; }

        /* User info área */
        .user-area { border-top: 1px solid #d1e3f5; background: #f4f9ff; }
        .user-avatar { background: linear-gradient(135deg, #1565c0, #1976d2); }

        /* Flash messages */
        .flash-sucesso { background: #f0fdf4; border: 1px solid #86efac; color: #166534; }
        .flash-erro { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; }

        /* Ícone de snowflake no logo */
        .logo-icon { background: linear-gradient(135deg, #1565c0, #1976d2); color: #ffffff; }
    </style>
</head>
<body class="min-h-screen flex">

<!-- SIDEBAR -->
<aside class="sidebar w-64 min-h-screen flex-shrink-0 flex flex-col">
    <!-- Logo -->
    <div class="sidebar-logo-area p-5">
        <a href="/oficina_ac/pages/dashboard.php" class="flex items-center gap-3">
            <div class="logo-icon w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-snowflake text-lg"></i>
            </div>
            <div>
                <div class="font-display text-xl font-bold tracking-wider leading-none" style="color:#1565c0;">
                    OFICINA<span style="color:#1976d2;">AC</span>
                </div>
                <div class="text-xs mt-0.5" style="color:#94afc8;">Controle de Estoque</div>
            </div>
        </a>
    </div>

    <!-- Alertas de estoque no menu -->
    <?php if ($_semEstoque > 0): ?>
    <a href="/oficina_ac/pages/pecas.php" class="alert-sem-estoque mx-3 mt-3 px-3 py-2 rounded-lg flex items-center gap-2 badge-low">
        <i class="fa-solid fa-circle-xmark text-red-500 text-sm"></i>
        <span class="text-xs font-medium"><?= $_semEstoque ?> peça<?= $_semEstoque>1?'s':'' ?> SEM estoque</span>
    </a>
    <?php endif; ?>
    <?php if ($_estBaixo > 0): ?>
    <a href="/oficina_ac/pages/relatorios.php" class="alert-estoque-baixo mx-3 mt-1 px-3 py-2 rounded-lg flex items-center gap-2">
        <i class="fa-solid fa-triangle-exclamation text-amber-500 text-sm"></i>
        <span class="text-xs font-medium text-amber-700"><?= $_estBaixo ?> peça<?= $_estBaixo>1?'s':'' ?> estoque baixo</span>
    </a>
    <?php endif; ?>

    <!-- Nav -->
    <nav class="flex-1 p-4 space-y-0.5 overflow-y-auto">
        <p class="nav-section-label text-xs uppercase tracking-widest mb-2 mt-1 px-3 font-semibold">Principal</p>
        <a href="/oficina_ac/pages/dashboard.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='dashboard'?'active':'' ?>">
            <i class="fa-solid fa-gauge-high"></i> Dashboard
        </a>

        <p class="nav-section-label text-xs uppercase tracking-widest mb-2 mt-4 px-3 font-semibold">Estoque</p>
        <a href="/oficina_ac/pages/pecas.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='pecas'?'active':'' ?>">
            <i class="fa-solid fa-screwdriver-wrench"></i> Peças
        </a>
        <a href="/oficina_ac/pages/movimentacoes.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='movimentacoes'?'active':'' ?>">
            <i class="fa-solid fa-boxes-stacked"></i> Movimentações
        </a>
        <a href="/oficina_ac/pages/historico.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='historico'?'active':'' ?>">
            <i class="fa-solid fa-clock-rotate-left"></i> Histórico
        </a>

        <p class="nav-section-label text-xs uppercase tracking-widest mb-2 mt-4 px-3 font-semibold">Comercial</p>
        <a href="/oficina_ac/pages/clientes.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='clientes'?'active':'' ?>">
            <i class="fa-solid fa-users"></i> Clientes
        </a>
        <a href="/oficina_ac/pages/vendas.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='vendas'?'active':'' ?>">
            <i class="fa-solid fa-cash-register"></i> Vendas
        </a>
        <a href="/oficina_ac/pages/orcamentos.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='orcamentos'?'active':'' ?>">
            <i class="fa-solid fa-file-invoice-dollar"></i> Orçamentos
        </a>

        <p class="nav-section-label text-xs uppercase tracking-widest mb-2 mt-4 px-3 font-semibold">Gerencial</p>
        <a href="/oficina_ac/pages/relatorios.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='relatorios'?'active':'' ?>">
            <i class="fa-solid fa-chart-line"></i> Relatórios
        </a>
        <?php if (isAdmin()): ?>
        <a href="/oficina_ac/pages/usuarios.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='usuarios'?'active':'' ?>">
            <i class="fa-solid fa-user-gear"></i> Usuários
        </a>
        <?php endif; ?>
    </nav>

    <!-- User info + logout -->
    <div class="user-area p-4">
        <div class="flex items-center gap-3">
            <div class="user-avatar w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold text-slate-800 flex-shrink-0">
                <?= strtoupper(substr($_SESSION['usuario_nome'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-sm font-medium truncate" style="color:#1e293b;"><?= htmlspecialchars($_SESSION['usuario_nome'] ?? 'Usuário') ?></div>
                <div class="text-xs font-semibold mt-0.5">
                    <?php if (isAdmin()): ?>
                    <span style="color:#1976d2;"><i class="fa-solid fa-shield-halved mr-0.5"></i> Administrador</span>
                    <?php else: ?>
                    <span style="color:#15803d;"><i class="fa-solid fa-tag mr-0.5"></i> Vendedor</span>
                    <?php endif; ?>
                </div>
            </div>
            <a href="/oficina_ac/logout.php" title="Sair do sistema"
               class="hover:text-red-500 transition-colors p-1.5 rounded"
               style="color:#94afc8;"
               onclick="return confirm('Deseja sair do sistema?')">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>

<!-- CONTEÚDO PRINCIPAL -->
<main class="flex-1 flex flex-col min-h-screen overflow-x-hidden">
    <!-- Topbar -->
    <header class="topbar px-8 py-4 flex items-center justify-between sticky top-0 z-10">
        <h1 class="font-display text-2xl font-bold tracking-wide" style="color:#1565c0;">
            <?= htmlspecialchars($tituloPagina ?? 'Dashboard') ?>
        </h1>
        <div class="flex items-center gap-4">
            <span class="text-sm hidden md:block" style="color:#94afc8;">
                <i class="fa-regular fa-calendar me-1"></i><?= date('d/m/Y — H:i') ?>
            </span>
            <a href="/oficina_ac/pages/vendas.php"
               class="btn-primary text-xs px-3 py-1.5 rounded-lg font-medium hidden md:inline-flex items-center gap-1.5">
                <i class="fa-solid fa-plus"></i> Nova Venda
            </a>
        </div>
    </header>

    <!-- Mensagem flash -->
    <?php
    $msg = getMensagem();
    if ($msg):
    ?>
    <div class="mx-8 mt-4 px-4 py-3 rounded-lg text-sm font-medium flex items-center gap-2
        <?= $msg['tipo']=='sucesso' ? 'flash-sucesso' : 'flash-erro' ?>">
        <i class="fa-solid <?= $msg['tipo']=='sucesso' ? 'fa-circle-check text-green-500' : 'fa-circle-xmark text-red-500' ?>"></i>
        <?= htmlspecialchars($msg['texto']) ?>
    </div>
    <?php endif; ?>

    <div class="flex-1 p-8">
