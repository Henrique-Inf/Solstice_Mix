<?php
session_start();
require_once 'conexao.php';
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';
$data = json_decode(file_get_contents('php://input'), true);

switch ($action) {
    case 'place_order':
        $carrinho = $_SESSION['carrinho'] ?? [];
        if (empty($carrinho)) {
            echo json_encode(['success' => false, 'message' => 'Seu carrinho está vazio.']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $subtotal = 0;
            foreach ($carrinho as $item) {
                $subtotal += $item['preco'] * $item['quantidade'];
            }
            
            // Calcula o desconto se um cupom estiver aplicado na sessão
            $desconto = 0;
            if (isset($_SESSION['cupom'])) {
                $cupom = $_SESSION['cupom'];
                if ($cupom['tipo_desconto'] == 'percentual') {
                    $desconto = ($subtotal * $cupom['valor']) / 100;
                } else {
                    $desconto = $cupom['valor'];
                }
            }
            
            $valor_total = max(0, $subtotal - $desconto + ($data['taxa_entrega'] ?? 0));
            
            $stmt = $pdo->prepare(
                "INSERT INTO pedidos (usuario_id, valor_total, taxa_entrega, metodo_pagamento, status, cupom_utilizado, valor_desconto) VALUES (:usuario_id, :valor_total, :taxa_entrega, :metodo_pagamento, 'Pendente', :cupom, :desconto)"
            );
            
            $stmt->execute([
                ':usuario_id'       => $_SESSION['usuario_id'] ?? null,
                ':valor_total'      => $valor_total,
                ':taxa_entrega'     => $data['taxa_entrega'] ?? 0,
                ':metodo_pagamento' => $data['metodo_pagamento'],
                ':cupom'            => $_SESSION['cupom']['codigo'] ?? null,
                ':desconto'         => $desconto
            ]);
            $pedido_id = $pdo->lastInsertId();

            $stmt_item = $pdo->prepare("INSERT INTO itens_pedido (pedido_id, cardapio_id, quantidade, preco_unitario) VALUES (?, ?, ?, ?)");
            foreach ($carrinho as $item) {
                $stmt_item->execute([$pedido_id, $item['id'], $item['quantidade'], $item['preco']]);
            }
            
            // Limpa carrinho e cupom após o pedido
            $_SESSION['carrinho'] = [];
            unset($_SESSION['cupom']);
            $_SESSION['ultimo_pedido_id'] = $pedido_id;
            $pdo->commit();
            echo json_encode(['success' => true, 'pedido_id' => $pedido_id]);

        } catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro ao processar pedido: ' . $e->getMessage()]);
        }
        break;

    case 'add_endereco':
        if (!isset($_SESSION['usuario_id'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Você precisa estar logado para adicionar um endereço.']);
            exit;
        }
        $rua = $data['rua'] ?? '';
        $numero = $data['numero'] ?? '';
        if (empty($rua) || empty($numero)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Rua e número são obrigatórios.']);
            exit;
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO enderecos (usuario_id, cep, rua, numero, bairro) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['usuario_id'], $data['cep'] ?? null, $rua, $numero, $data['bairro'] ?? null]);
            echo json_encode(['success' => true, 'message' => 'Endereço salvo com sucesso!']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro ao salvar o endereço no banco de dados.']);
        }
        break;

    case 'get_data':
        $response = [
            'carrinho' => array_values($_SESSION['carrinho'] ?? []),
            'enderecos' => [],
            'logado' => false,
            'cupom' => $_SESSION['cupom'] ?? null
        ];
        if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] === true) {
            $response['logado'] = true;
            $stmt = $pdo->prepare("SELECT * FROM enderecos WHERE usuario_id = ?");
            $stmt->execute([$_SESSION['usuario_id']]);
            $response['enderecos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        echo json_encode($response);
        break;

    case 'apply_coupon':
        $codigo = strtoupper(trim($data['codigo_cupom'] ?? ''));
        if (empty($codigo)) {
            unset($_SESSION['cupom']); // Permite remover o cupom
            echo json_encode(['success' => true, 'message' => 'Cupom removido.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM cupons WHERE codigo = ? AND ativo = 1 AND (data_validade IS NULL OR data_validade >= CURDATE())");
        $stmt->execute([$codigo]);
        $cupom = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cupom) {
            $_SESSION['cupom'] = $cupom;
            echo json_encode(['success' => true, 'message' => 'Cupom aplicado com sucesso!', 'cupom' => $cupom]);
        } else {
            unset($_SESSION['cupom']);
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cupom inválido ou expirado.']);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação de checkout inválida.']);
        break;
}
?>