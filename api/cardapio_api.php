<?php
require_once 'conexao.php';
header('Content-Type: application/json');

try {
    // Seleciona todos os itens do cardápio que estão marcados como 'disponivel = 1'
    // E ordena por categoria e depois por nome para uma exibição organizada
    $stmt = $pdo->query("SELECT id, nome, descricao, preco_venda, categoria, imagem_url FROM cardapio WHERE disponivel = 1 ORDER BY categoria, nome");
    
    $cardapio = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($cardapio);

} catch (PDOException $e) {
    http_response_code(500); // Erro interno do servidor
    echo json_encode(['success' => false, 'message' => 'Erro ao buscar o cardápio: ' . $e->getMessage()]);
}
?>