<?php
// includes/header.php - Cabeçalho e menu de navegação (versão completa)
$paginaAtual = basename($_SERVER['PHP_SELF'], '.php');

// Busca contagem de estoque baixo para o alerta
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
    <style>
        body { font-family: 'Inter', sans-serif; background: #0f1117; }
        .font-display { font-family: 'Rajdhani', sans-serif; }
        .nav-link { transition: all 0.2s; border-left: 3px solid transparent; }
        .nav-link:hover { border-left-color: #3b82f6; background: rgba(59,130,246,0.08); color: #93c5fd; }
        .nav-link.active { border-left-color: #3b82f6; background: rgba(59,130,246,0.13); color: #60a5fa; }
        .card { background: #1a1d27; border: 1px solid #2a2d3a; }
        .badge-low { animation: pulse-anim 2s infinite; }
        @keyframes pulse-anim { 0%,100%{opacity:1} 50%{opacity:.55} }
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: #1a1d27; }
        ::-webkit-scrollbar-thumb { background: #2563eb; border-radius: 3px; }
        .btn-primary { background: #2563eb; transition: background 0.2s; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-danger { background: #dc2626; transition: background 0.2s; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-success { background: #16a34a; transition: background 0.2s; }
        .btn-success:hover { background: #15803d; }
        input, select, textarea {
            background: #0f1117 !important;
            border: 1px solid #2a2d3a !important;
            color: #e2e8f0 !important;
        }
        input:focus, select:focus, textarea:focus {
            border-color: #3b82f6 !important;
            outline: none !important;
            box-shadow: 0 0 0 2px rgba(59,130,246,0.18) !important;
        }
        table { border-collapse: collapse; }
        thead th { background: #12151f; }
        tbody tr { border-bottom: 1px solid #1e2130; transition: background 0.15s; }
        tbody tr:hover { background: #1a1e2c; }
    </style>
</head>
<body class="text-gray-300 min-h-screen flex">

<!-- SIDEBAR -->
<aside class="w-64 min-h-screen flex-shrink-0 flex flex-col" style="background:#12151f; border-right:1px solid #1e2130;">
    <!-- Logo -->
    <div class="p-5 border-b" style="border-color:#1e2130;">
        <a href="/oficina_ac/pages/dashboard.php" class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-xl flex-shrink-0"
                 style="background:linear-gradient(135deg,#1e40af,#2563eb);">❄️</div>
            <div>
                <div class="font-display text-xl font-bold text-white tracking-wider leading-none">
                    OFICINA<span class="text-blue-400">AC</span>
                </div>
                <div class="text-xs text-gray-600 mt-0.5">Controle de Estoque</div>
            </div>
        </a>
    </div>

    <!-- Alertas de estoque no menu -->
    <?php if ($_semEstoque > 0): ?>
    <a href="/oficina_ac/pages/pecas.php" class="mx-3 mt-3 px-3 py-2 rounded-lg flex items-center gap-2 badge-low" style="background:#450a0a; border:1px solid #7f1d1d;">
        <span class="text-base">🚫</span>
        <span class="text-xs text-red-400 font-medium"><?= $_semEstoque ?> peça<?= $_semEstoque>1?'s':'' ?> SEM estoque</span>
    </a>
    <?php endif; ?>
    <?php if ($_estBaixo > 0): ?>
    <a href="/oficina_ac/pages/relatorios.php" class="mx-3 mt-1 px-3 py-2 rounded-lg flex items-center gap-2" style="background:#451a03; border:1px solid #78350f;">
        <span class="text-base">⚠️</span>
        <span class="text-xs text-yellow-400 font-medium"><?= $_estBaixo ?> peça<?= $_estBaixo>1?'s':'' ?> estoque baixo</span>
    </a>
    <?php endif; ?>

    <!-- Nav -->
    <nav class="flex-1 p-4 space-y-0.5 overflow-y-auto">
        <p class="text-xs text-gray-700 uppercase tracking-widest mb-2 mt-1 px-3">Principal</p>
        <a href="/oficina_ac/pages/dashboard.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='dashboard'?'active':'text-gray-500' ?>">
            <span>📊</span> Dashboard
        </a>

        <p class="text-xs text-gray-700 uppercase tracking-widest mb-2 mt-4 px-3">Estoque</p>
        <a href="/oficina_ac/pages/pecas.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='pecas'?'active':'text-gray-500' ?>">
            <span>🔧</span> Peças
        </a>
        <a href="/oficina_ac/pages/movimentacoes.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='movimentacoes'?'active':'text-gray-500' ?>">
            <span>📦</span> Movimentações
        </a>
        <a href="/oficina_ac/pages/historico.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='historico'?'active':'text-gray-500' ?>">
            <span>📋</span> Histórico
        </a>

        <p class="text-xs text-gray-700 uppercase tracking-widest mb-2 mt-4 px-3">Comercial</p>
        <a href="/oficina_ac/pages/clientes.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='clientes'?'active':'text-gray-500' ?>">
            <span>👤</span> Clientes
        </a>
        <a href="/oficina_ac/pages/vendas.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='vendas'?'active':'text-gray-500' ?>">
            <span>💰</span> Vendas
        </a>
        <a href="/oficina_ac/pages/orcamentos.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='orcamentos'?'active':'text-gray-500' ?>">
            <span>📝</span> Orçamentos
        </a>

        <p class="text-xs text-gray-700 uppercase tracking-widest mb-2 mt-4 px-3">Gerencial</p>
        <a href="/oficina_ac/pages/relatorios.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='relatorios'?'active':'text-gray-500' ?>">
            <span>📈</span> Relatórios
        </a>
        <a href="/oficina_ac/pages/usuarios.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm <?= $paginaAtual=='usuarios'?'active':'text-gray-500' ?>">
            <span>👥</span> Usuários
        </a>
    </nav>

    <!-- User info + logout -->
    <div class="p-4 border-t" style="border-color:#1e2130;">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold text-white flex-shrink-0"
                 style="background:linear-gradient(135deg,#1e40af,#2563eb);">
                <?= strtoupper(substr($_SESSION['usuario_nome'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-sm font-medium text-gray-300 truncate"><?= htmlspecialchars($_SESSION['usuario_nome'] ?? 'Usuário') ?></div>
                <div class="text-xs text-gray-600">Administrador</div>
            </div>
            <a href="/oficina_ac/logout.php" title="Sair do sistema"
               class="text-gray-700 hover:text-red-400 transition-colors p-1.5 rounded"
               onclick="return confirm('Deseja sair do sistema?')">🚪</a>
        </div>
    </div>
</aside>

<!-- CONTEÚDO PRINCIPAL -->
<main class="flex-1 flex flex-col min-h-screen overflow-x-hidden">
    <!-- Topbar -->
    <header class="px-8 py-4 border-b flex items-center justify-between sticky top-0 z-10"
            style="background:#12151f; border-color:#1e2130;">
        <h1 class="font-display text-2xl font-bold text-white tracking-wide">
            <?= htmlspecialchars($tituloPagina ?? 'Dashboard') ?>
        </h1>
        <div class="flex items-center gap-4">
            <span class="text-sm text-gray-600 hidden md:block"><?= date('d/m/Y — H:i') ?></span>
            <a href="/oficina_ac/pages/vendas.php"
               class="btn-primary text-xs text-white px-3 py-1.5 rounded-lg font-medium hidden md:inline-flex items-center gap-1">
                + Nova Venda
            </a>
        </div>
    </header>

    <!-- Mensagem flash -->
    <?php
    $msg = getMensagem();
    if ($msg):
    ?>
    <div class="mx-8 mt-4 px-4 py-3 rounded-lg text-sm font-medium flex items-center gap-2
        <?= $msg['tipo']=='sucesso' ? 'bg-green-950 border border-green-800 text-green-300' : 'bg-red-950 border border-red-800 text-red-300' ?>">
        <span><?= $msg['tipo']=='sucesso' ? '✅' : '❌' ?></span>
        <?= htmlspecialchars($msg['texto']) ?>
    </div>
    <?php endif; ?>

    <div class="flex-1 p-8">
