<?php
session_start();
require_once 'conexao.php';
header('Content-Type: application/json');

// Garante que o carrinho exista na sessão
if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

// Usamos $_REQUEST para aceitar tanto GET quanto POST para a 'action'
$action = $_REQUEST['action'] ?? 'get'; 
$data = json_decode(file_get_contents('php://input'), true);

switch ($action) {

    // AÇÃO 'add' (ESTAVA FALTANDO)
    case 'add':
        $itemId = $data['id'] ?? null;
        if (!$itemId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID do item ausente.']);
            exit;
        }
        
        // Busca o item no banco para garantir que o preço e nome estão corretos
        $stmt = $pdo->prepare("SELECT id, nome, preco_venda FROM cardapio WHERE id = ? AND disponivel = 1");
        $stmt->execute([$itemId]);
        $itemDB = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$itemDB) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Item não encontrado ou indisponível.']);
            exit;
        }
    
        // Adiciona ou incrementa o item no carrinho da sessão
        if (isset($_SESSION['carrinho'][$itemId])) {
            $_SESSION['carrinho'][$itemId]['quantidade']++;
        } else {
            $_SESSION['carrinho'][$itemId] = [
                'id' => $itemDB['id'],
                'nome' => $itemDB['nome'],
                'preco' => $itemDB['preco_venda'],
                'quantidade' => 1
            ];
        }
        echo json_encode(['success' => true, 'message' => 'Item adicionado ao carrinho!']);
        break;

    case 'get':
        // Simplesmente retorna os itens do carrinho como um array
        echo json_encode(array_values($_SESSION['carrinho']));
        break;

    case 'update':
        $itemId = $data['id'] ?? null;
        $quantidade = $data['quantidade'] ?? 0;

        if ($itemId && isset($_SESSION['carrinho'][$itemId])) {
            if ($quantidade > 0) {
                $_SESSION['carrinho'][$itemId]['quantidade'] = $quantidade;
                echo json_encode(['success' => true]);
            } else {
                unset($_SESSION['carrinho'][$itemId]);
                echo json_encode(['success' => true, 'removed' => true]);
            }
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Item inválido.']);
        }
        break;

    case 'remove':
        $itemId = $data['id'] ?? null;
        if ($itemId && isset($_SESSION['carrinho'][$itemId])) {
            unset($_SESSION['carrinho'][$itemId]);
        }
        echo json_encode(['success' => true]);
        break;

    default:
        http_response_code(400);
        // Esta é a mensagem de erro que você viu
        echo json_encode(['success' => false, 'message' => 'Ação inválida.']); 
        break;
}
?>