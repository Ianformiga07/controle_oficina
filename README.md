# OficinaAC — Sistema de Controle de Estoque
**Versão 2.0** — Estrutura organizada por pastas

## Estrutura de Pastas

```
oficina_v2/
├── login.php              ← Tela de login
├── logout.php             ← Logout
├── index.php              ← Redireciona para login
├── database.sql           ← Script do banco de dados
│
├── config/
│   ├── database.php       ← Configuração de conexão MySQL
│   └── session.php        ← Funções de sessão e helpers
│
├── includes/
│   ├── header.php         ← Menu lateral + topbar (incluso em todas as pages)
│   └── footer.php         ← Fechamento de tags
│
├── pages/
│   ├── dashboard.php      ← Visão geral e indicadores
│   ├── pecas.php          ← Cadastro de peças / estoque
│   ├── movimentacoes.php  ← Entradas e saídas de estoque
│   ├── historico.php      ← Histórico de movimentações
│   ├── clientes.php       ← Cadastro de clientes ← NOVO
│   ├── vendas.php         ← Registro de vendas
│   ├── orcamentos.php     ← Criação de orçamentos
│   ├── relatorios.php     ← Relatórios gerenciais
│   └── usuarios.php       ← Gerenciamento de usuários
│
├── impressao/
│   ├── venda_impressao.php     ← Recibo de venda para impressão
│   └── orcamento_impressao.php ← Orçamento para impressão
│
└── ajax/
    └── peca_info.php      ← API interna — busca dados de peças
```

## Instalação

1. Copiar a pasta `oficina_v2/` para dentro de `htdocs/` (XAMPP) ou `www/` (WAMP)
2. Renomear para `oficina_ac` se quiser manter os mesmos links
3. Importar o `database.sql` no phpMyAdmin
4. Acessar `http://localhost/oficina_ac/`

## Login Padrão
- **E-mail:** admin@oficina.com
- **Senha:** admin123

## Novidades v2.0
- ✅ Login com cores claras e legíveis
- ✅ Cadastro de clientes (nome, CPF/CNPJ, telefone, e-mail, endereço, cidade)
- ✅ Modal de confirmação ao finalizar venda/orçamento (antes de imprimir)
- ✅ Sistema organizado por pastas: `pages/`, `config/`, `includes/`, `impressao/`, `ajax/`
