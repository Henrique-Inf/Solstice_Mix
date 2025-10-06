<?php
// PRI/api/pedido_api.php
session_start();
require_once 'conexao.php';
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? null;
$user_id = $_SESSION['usuario_id'] ?? null;

try {
    if ($action === 'get_history' && $user_id) {
        // Busca todos os pedidos do usuário logado
        $stmt = $pdo->prepare(
            "SELECT 
                p.id, 
                p.valor_total, 
                p.status, 
                p.data_pedido, 
                GROUP_CONCAT(CONCAT(ip.quantidade, 'x ', c.nome) SEPARATOR ', ') AS itens 
             FROM pedidos p 
             LEFT JOIN itens_pedido ip ON p.id = ip.pedido_id 
             LEFT JOIN cardapio c ON ip.cardapio_id = c.id 
             WHERE p.usuario_id = ? 
             GROUP BY p.id 
             ORDER BY p.data_pedido DESC"
        );
        $stmt->execute([$user_id]);
        $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'pedidos' => $pedidos]);

    } elseif ($action === 'get_by_id') {
        // Busca um pedido específico pelo ID, sem precisar estar logado
        $pedido_id = $_GET['id'] ?? null;
        if (!$pedido_id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID do pedido não fornecido.']);
            exit;
        }

        $stmt = $pdo->prepare(
             "SELECT 
                p.id, 
                p.valor_total, 
                p.status, 
                p.data_pedido,
                p.metodo_pagamento,
                p.taxa_entrega,
                COALESCE(u.nome, 'Visitante') as cliente_nome,
                GROUP_CONCAT(CONCAT(ip.quantidade, 'x ', c.nome) SEPARATOR '</li><li>') AS itens 
             FROM pedidos p 
             LEFT JOIN itens_pedido ip ON p.id = ip.pedido_id 
             LEFT JOIN cardapio c ON ip.cardapio_id = c.id 
             LEFT JOIN usuarios u ON p.usuario_id = u.id
             WHERE p.id = ? 
             GROUP BY p.id"
        );
        $stmt->execute([$pedido_id]);
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($pedido) {
            echo json_encode(['success' => true, 'pedido' => $pedido]);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Pedido não encontrado.']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de banco de dados: ' . $e->getMessage()]);
}
?>