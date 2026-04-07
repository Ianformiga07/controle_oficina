-- --------------------------------------------------------
-- Servidor:                     127.0.0.1
-- Versão do servidor:           8.4.3 - MySQL Community Server - GPL
-- OS do Servidor:               Win64
-- HeidiSQL Versão:              12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Copiando dados para a tabela oficina_ac.clientes: ~1 rows (aproximadamente)
INSERT IGNORE INTO `clientes` (`id`, `nome`, `cpf_cnpj`, `telefone`, `email`, `endereco`, `cidade`, `observacao`, `criado_em`) VALUES
	(1, 'Ian Leandro Cardoso Formiga', '044.263.301-73', '63992863557', 'formigaian@gmail.com', 'Quadra ARSE 51 Alameda 9', 'Palmas', '', '2026-03-30 21:45:38');

-- Copiando dados para a tabela oficina_ac.itens_orcamento: ~3 rows (aproximadamente)
INSERT IGNORE INTO `itens_orcamento` (`id`, `orcamento_id`, `peca_id`, `quantidade`, `valor_unitario`, `subtotal`) VALUES
	(1, 1, 3, 3, 120.00, 360.00),
	(2, 2, 9, 1, 130.00, 130.00),
	(3, 2, 7, 1, 165.00, 165.00);

-- Copiando dados para a tabela oficina_ac.itens_venda: ~2 rows (aproximadamente)
INSERT IGNORE INTO `itens_venda` (`id`, `venda_id`, `peca_id`, `quantidade`, `valor_unitario`, `subtotal`) VALUES
	(1, 1, 1, 1, 520.00, 520.00),
	(2, 2, 6, 1, 380.00, 380.00);

-- Copiando dados para a tabela oficina_ac.movimentacoes: ~3 rows (aproximadamente)
INSERT IGNORE INTO `movimentacoes` (`id`, `peca_id`, `tipo`, `quantidade`, `observacao`, `usuario_id`, `criado_em`) VALUES
	(1, 1, 'saida', 1, 'Venda #1', 1, '2026-03-30 21:45:55'),
	(2, 1, 'saida', 1, '', 1, '2026-03-30 21:47:02'),
	(3, 6, 'saida', 1, 'Venda #2', 1, '2026-04-04 03:50:26');

-- Copiando dados para a tabela oficina_ac.orcamentos: ~2 rows (aproximadamente)
INSERT IGNORE INTO `orcamentos` (`id`, `cliente`, `total`, `observacao`, `usuario_id`, `criado_em`) VALUES
	(1, 'Ian Leandro Cardoso Formiga', 360.00, 'dfsfsdf', 1, '2026-03-30 21:46:19'),
	(2, 'Ian Leandro Cardoso Formiga', 295.00, '', 1, '2026-04-04 03:45:03');

-- Copiando dados para a tabela oficina_ac.pecas: ~9 rows (aproximadamente)
INSERT IGNORE INTO `pecas` (`id`, `nome`, `codigo`, `descricao`, `quantidade`, `estoque_minimo`, `valor_compra`, `valor_venda`, `criado_em`) VALUES
	(1, 'Compressor Sanden 508', 'COMP-001', 'Compressor universal para sistemas automotivos', 6, 3, 320.00, 520.00, '2026-03-30 21:45:14'),
	(2, 'Filtro Secador Universal', 'FILT-001', 'Filtro secador para sistemas R134a', 25, 10, 45.00, 85.00, '2026-03-30 21:45:14'),
	(3, 'Válvula de Expansão TXV', 'VALV-001', 'Válvula termostática de expansão', 12, 5, 68.00, 120.00, '2026-03-30 21:45:14'),
	(4, 'Gás Refrigerante R134a 750g', 'GAS-001', 'Gás refrigerante R134a lata 750g', 40, 15, 38.00, 65.00, '2026-03-30 21:45:14'),
	(5, 'Evaporador Monza/Kadett', 'EVAP-001', 'Evaporador original para Monza e Kadett', 6, 2, 180.00, 295.00, '2026-03-30 21:45:14'),
	(6, 'Condensador Universal 60x30', 'COND-001', 'Condensador universal alumínio 60x30cm', 5, 3, 220.00, 380.00, '2026-03-30 21:45:14'),
	(7, 'Mangueira Alta Pressão Kit', 'MANG-001', 'Kit mangueiras alta e baixa pressão', 15, 5, 95.00, 165.00, '2026-03-30 21:45:14'),
	(8, 'O-Ring Kit Completo', 'ORING-001', 'Kit anéis de vedação para AC automotivo', 50, 20, 12.00, 28.00, '2026-03-30 21:45:14'),
	(9, 'Filtro de oleo', 'FIL-001', '', 50, 5, 85.00, 130.00, '2026-04-04 03:44:18');

-- Copiando dados para a tabela oficina_ac.usuarios: ~2 rows (aproximadamente)
INSERT IGNORE INTO `usuarios` (`id`, `nome`, `email`, `senha`, `perfil`, `criado_em`) VALUES
	(1, 'Administrador', 'admin@oficina.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2026-03-30 21:45:14'),
	(2, 'Ian Leandro Cardoso Formiga', 'formigaian@gmail.com', '$2y$10$a8lpipAEIXjAPrDLn7Ahde/lLigSID6Q4yPXubbjP5ya6p4aXQmEG', '', '2026-04-04 03:43:20'),
	(3, 'Idemar Leandro Furmiga', 'iformiga06@gmail.com', '$2y$10$O65som7i3mprtjMAGacHG.qUgH..P7yug79pRECnQZpEBCyL0J5q2', 'vendedor', '2026-04-04 04:10:21');

-- Copiando dados para a tabela oficina_ac.vendas: ~2 rows (aproximadamente)
INSERT IGNORE INTO `vendas` (`id`, `cliente`, `total`, `usuario_id`, `criado_em`) VALUES
	(1, 'Ian Leandro Cardoso Formiga', 520.00, 1, '2026-03-30 21:45:55'),
	(2, 'Ian Leandro Cardoso Formiga', 380.00, 1, '2026-04-04 03:50:26');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
