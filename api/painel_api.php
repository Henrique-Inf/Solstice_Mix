<?php
require_once 'conexao.php';
session_start();
header('Content-Type: application/json');

// 1. VERIFICAÇÃO DE LOGIN
if (!isset($_SESSION['usuario_logado']) || !in_array($_SESSION['tipo_usuario'], ['admin', 'colaborador'])) {
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'message' => 'Acesso negado.']);
    exit();
}

// Função para verificar permissão, usada internamente pela API
function temPermissaoAPI($modulo, $acao) {
    if ($_SESSION['tipo_usuario'] === 'admin') return true;
    $permissoes = $_SESSION['permissoes'] ?? [];
    return in_array("{$modulo}_{$acao}", $permissoes);
}

// 2. DEFINIÇÃO DAS VARIÁVEIS DE ENTRADA
$module = $_REQUEST['module'] ?? '';
$action = $_REQUEST['action'] ?? 'get';
$postData = $_POST;

// 3. ROTEAMENTO PARA A FUNÇÃO DO MÓDULO CORRETO
try {
    if ($module === 'dashboard') {
        handleDashboardModule($pdo, $action, $postData);
    } elseif ($module === 'cardapio') {
        handleCardapioModule($pdo, $action, $postData);
    } elseif ($module === 'pedidos') {
        handlePedidosModule($pdo, $action, $postData);
    } elseif ($module === 'clientes') {
        handleClientesModule($pdo, $action, $postData);
    } elseif ($module === 'estoque') {
        handleEstoqueModule($pdo, $action, $postData);
    } elseif ($module === 'colaboradores') {
        handleColaboradoresModule($pdo, $action, $postData);
    } elseif ($module === 'financeiro') {
        handleFinanceiroModule($pdo, $action, $postData);
    } elseif ($module === 'cupons') {
        handleCuponsModule($pdo, $action, $postData);
    } elseif ($module === 'analytics') { 
        handleAnalyticsModule($pdo, $action, $postData);
    } elseif ($module === 'configuracoes') { // NOVO MÓDULO DE CONFIGURAÇÕES
        handleConfiguracoesModule($pdo, $action, $postData);
    } else {
        http_response_code(400); // Bad Request
        echo json_encode(['success' => false, 'message' => "Módulo '{$module}' não está configurado."]);
    }
} catch (PDOException $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['success' => false, 'message' => 'Erro de banco de dados: ' . $e->getMessage()]);
}

// NOVA FUNÇÃO PARA O MÓDULO DE CONFIGURAÇÕES
function handleConfiguracoesModule($pdo, $action, $postData) {
    if (!temPermissaoAPI('configuracoes', 'ver')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para acessar este módulo.']);
        exit();
    }
    
    switch ($action) {
        case 'get':
            $stmt = $pdo->query("SELECT chave, valor FROM configuracoes");
            $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            echo json_encode(['success' => true, 'data' => $configs]);
            break;
        
        case 'save':
            if (!temPermissaoAPI('configuracoes', 'editar')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Você não tem permissão para salvar as configurações.']);
                exit();
            }
            
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("INSERT INTO configuracoes (chave, valor) VALUES (:chave, :valor) ON DUPLICATE KEY UPDATE valor = :valor");
                foreach($postData as $chave => $valor) {
                    $stmt->execute([':chave' => $chave, ':valor' => trim($valor)]);
                }
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Configurações salvas com sucesso!']);
            } catch (Exception $e) {
                $pdo->rollBack();
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Erro ao salvar as configurações: ' . $e->getMessage()]);
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Ação inválida para o módulo de configurações.']);
            break;
    }
}


function handleAnalyticsModule($pdo, $action, $postData) {
    if (!temPermissaoAPI('financeiro', 'ver')) { // Reutilizando a permissão de financeiro
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para acessar este módulo.']);
        exit();
    }

    if ($action === 'get') {
        // Produtos mais vendidos
        $stmt_produtos = $pdo->query("
            SELECT c.nome, SUM(ip.quantidade) as total_vendido
            FROM itens_pedido ip
            JOIN cardapio c ON ip.cardapio_id = c.id
            GROUP BY c.nome
            ORDER BY total_vendido DESC
            LIMIT 10
        ");
        $produtos_mais_vendidos = $stmt_produtos->fetchAll(PDO::FETCH_ASSOC);

        // Horários de pico
        $stmt_horarios = $pdo->query("
            SELECT HOUR(data_pedido) as hora, COUNT(id) as total_pedidos
            FROM pedidos
            GROUP BY hora
            ORDER BY hora ASC
        ");
        $horarios_pico = $stmt_horarios->fetchAll(PDO::FETCH_ASSOC);

        // Valor médio por pedido
        $stmt_avg = $pdo->query("SELECT AVG(valor_total) as valor_medio FROM pedidos WHERE status = 'Finalizado'");
        $valor_medio_pedido = $stmt_avg->fetchColumn() ?: 0;

        // Clientes mais fiéis
        $stmt_clientes = $pdo->query("
            SELECT u.nome, COUNT(p.id) as total_pedidos, SUM(p.valor_total) as valor_gasto
            FROM pedidos p
            JOIN usuarios u ON p.usuario_id = u.id
            WHERE p.status = 'Finalizado'
            GROUP BY u.nome
            ORDER BY valor_gasto DESC
            LIMIT 10
        ");
        $clientes_fieis = $stmt_clientes->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'bestSellingProducts' => $produtos_mais_vendidos,
            'peakHours' => $horarios_pico,
            'averageOrderValue' => (float)$valor_medio_pedido,
            'loyalCustomers' => $clientes_fieis
        ]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida para o módulo de análises.']);
    }
}

// 4. FUNÇÃO PARA O MÓDULO DASHBOARD
function handleDashboardModule($pdo, $action, $postData) {
     switch ($action) {
        case 'get':
            $stmt_vendas_hoje = $pdo->query("SELECT SUM(valor_total) FROM pedidos WHERE DATE(data_pedido) = CURDATE()");
            $vendas_hoje = $stmt_vendas_hoje->fetchColumn() ?: 0;
            $stmt_pendentes = $pdo->query("SELECT COUNT(id) FROM pedidos WHERE status = 'Pendente'");
            $pedidos_pendentes = $stmt_pendentes->fetchColumn() ?: 0;
            $stmt_clientes = $pdo->query("SELECT COUNT(id) FROM usuarios WHERE MONTH(data_cadastro) = MONTH(CURDATE()) AND YEAR(data_cadastro) = YEAR(CURDATE())");
            $novos_clientes = $stmt_clientes->fetchColumn() ?: 0;
            $stmt_chart = $pdo->query("SELECT DATE(data_pedido) as dia, SUM(valor_total) as total_dia FROM pedidos WHERE data_pedido >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(data_pedido) ORDER BY dia ASC");
            $vendas_7_dias = $stmt_chart->fetchAll(PDO::FETCH_ASSOC);
            $stmt_pedidos = $pdo->query("SELECT p.id, COALESCE(u.nome, 'Visitante') as cliente_nome, p.valor_total, p.status FROM pedidos p LEFT JOIN usuarios u ON p.usuario_id = u.id ORDER BY p.data_pedido DESC LIMIT 5");
            $ultimos_pedidos = $stmt_pedidos->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'kpis' => ['salesToday' => (float)$vendas_hoje, 'pendingOrders' => (int)$pedidos_pendentes, 'newCustomers' => (int)$novos_clientes], 'salesChartData' => $vendas_7_dias, 'recentOrders' => $ultimos_pedidos]);
            break;
        default:
             http_response_code(400);
             echo json_encode(['success' => false, 'message' => 'Ação inválida para o módulo dashboard.']);
             break;
    }
}

// 5. FUNÇÃO PARA O MÓDULO CLIENTES
function handleClientesModule($pdo, $action, $postData) {
    if (!temPermissaoAPI('clientes', 'ver')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para acessar este módulo.']);
        exit();
    }
    switch ($action) {
        case 'get':
            $stmt = $pdo->query("SELECT id, nome, email, data_cadastro FROM usuarios ORDER BY data_cadastro DESC");
            $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($clientes);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Ação inválida para o módulo de clientes.']);
            break;
    }
}

// 6. FUNÇÃO PARA O MÓDULO DE ESTOQUE (CORRIGIDO)
function handleEstoqueModule($pdo, $action, $postData) {
    if (!temPermissaoAPI('estoque', 'ver')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para acessar este módulo.']);
        exit();
    }

    switch ($action) {
        case 'get':
            // CORREÇÃO: Alterado de 'produtos' para 'estoque'
            $stmt = $pdo->query("SELECT * FROM estoque ORDER BY item ASC");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'save':
        case 'delete':
        case 'add_to_menu':
            if (!temPermissaoAPI('estoque', 'editar')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Você não tem permissão para gerenciar o estoque.']);
                exit();
            }
            if ($action === 'save') {
                $id = $postData['id'] ?? null;
                // CORREÇÃO: campo 'nome' para 'item'
                $item_nome = trim($postData['item'] ?? '');
                if (empty($item_nome)) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'O nome do produto é obrigatório.']); return; }

                if (empty($id)) {
                    // CORREÇÃO: Alterado de 'produtos' para 'estoque' e campos correspondentes
                    $sql = "INSERT INTO estoque (item, categoria, quantidade, custo_unitario, data_validade) VALUES (?, ?, ?, ?, ?)";
                    $params = [$item_nome, $postData['categoria'], $postData['quantidade'] ?? 0, $postData['custo_unitario'] ?? 0, $postData['data_validade'] ?: null];
                } else {
                    // CORREÇÃO: Alterado de 'produtos' para 'estoque' e campos correspondentes
                    $sql = "UPDATE estoque SET item=?, categoria=?, quantidade=?, custo_unitario=?, data_validade=? WHERE id=?";
                    $params = [$item_nome, $postData['categoria'], $postData['quantidade'] ?? 0, $postData['custo_unitario'] ?? 0, $postData['data_validade'] ?: null, $id];
                }
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                echo json_encode(['success' => true]);
            }
            else if ($action === 'delete') {
                $id = $postData['id'] ?? null;
                if ($id) {
                    // CORREÇÃO: Alterado de 'produtos' para 'estoque'
                    $stmt = $pdo->prepare("DELETE FROM estoque WHERE id = ?");
                    $stmt->execute([$id]);
                    echo json_encode(['success' => true]);
                } else { http_response_code(400); echo json_encode(['success' => false, 'message' => 'ID do produto não fornecido.']); }
            }
            else if ($action === 'add_to_menu') {
                $id = $postData['id'] ?? null;
                $preco_venda = $postData['preco_venda'] ?? 0;
                if (!$id || !$preco_venda) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'ID do produto e preço de venda são obrigatórios.']); return; }

                // CORREÇÃO: Alterado de 'produtos' para 'estoque'
                $stmt_prod = $pdo->prepare("SELECT * FROM estoque WHERE id = ?");
                $stmt_prod->execute([$id]);
                $produto = $stmt_prod->fetch(PDO::FETCH_ASSOC);
                if (!$produto) { http_response_code(404); echo json_encode(['success' => false, 'message' => 'Produto não encontrado no estoque.']); return; }

                // CORREÇÃO: Usando 'item' do estoque como 'nome' no cardápio
                $stmt_insert = $pdo->prepare("INSERT INTO cardapio (nome, descricao, preco_venda, custo_item, categoria, tipo, produto_id, disponivel) VALUES (?, ?, ?, ?, ?, 'produto', ?, 1)");
                $stmt_insert->execute([$produto['item'], $produto['categoria'], $preco_venda, $produto['custo_unitario'], 'Outros', $id]);
                echo json_encode(['success' => true, 'message' => 'Produto adicionado ao cardápio com sucesso!']);
            }
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Ação inválida para o módulo de estoque.']);
            break;
    }
}


// 7. FUNÇÃO PARA O MÓDULO FINANCEIRO
function handleFinanceiroModule($pdo, $action, $postData) {
    if (!temPermissaoAPI('financeiro', 'ver')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para acessar este módulo.']);
        exit();
    }
    
    switch ($action) {
        case 'get':
            $stmt_receita = $pdo->query("SELECT SUM(valor_total) as total FROM pedidos WHERE data_pedido >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
            $receita = $stmt_receita->fetchColumn() ?: 0;
            $stmt_despesas = $pdo->query("SELECT SUM(valor) as total FROM despesas WHERE data_despesa >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
            $despesas = $stmt_despesas->fetchColumn() ?: 0;
            $stmt_chart = $pdo->query("SELECT DATE(data_pedido) as dia, SUM(valor_total) as total_dia FROM pedidos WHERE data_pedido >= DATE_SUB(NOW(), INTERVAL 15 DAY) GROUP BY DATE(data_pedido) ORDER BY dia ASC");
            $chart_data = $stmt_chart->fetchAll(PDO::FETCH_ASSOC);
            $sql_transactions = "(SELECT 'Receita' as tipo, p.id, u.nome as detalhes, p.valor_total as valor, p.data_pedido as data FROM pedidos p LEFT JOIN usuarios u ON p.usuario_id = u.id) UNION ALL (SELECT 'Despesa' as tipo, id, descricao as detalhes, -valor as valor, data_despesa as data FROM despesas) ORDER BY data DESC LIMIT 50";
            $stmt_trans = $pdo->query($sql_transactions);
            $transactions = $stmt_trans->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'summary' => ['revenue' => (float)$receita, 'expenses' => (float)$despesas, 'profit' => (float)($receita - $despesas)], 'chartData' => $chart_data, 'transactions' => $transactions]);
            break;
        case 'add_expense':
             if (!temPermissaoAPI('financeiro', 'editar')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Você não tem permissão para adicionar despesas.']);
                exit();
            }
            $descricao = trim($postData['descricao'] ?? '');
            $valor = $postData['valor'] ?? 0;
            $data_despesa = $postData['data_despesa'] ?? null;
            if (empty($descricao) || empty($valor) || empty($data_despesa)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Todos os campos são obrigatórios.']);
                return;
            }
            $stmt = $pdo->prepare("INSERT INTO despesas (descricao, valor, data_despesa, categoria) VALUES (?, ?, ?, ?)");
            $stmt->execute([$descricao, $valor, $data_despesa, $postData['categoria'] ?? null]);
            echo json_encode(['success' => true]);
            break;
        default:
             http_response_code(400);
             echo json_encode(['success' => false, 'message' => 'Ação inválida para o módulo financeiro.']);
             break;
    }
}

// 8. FUNÇÃO PARA O MÓDULO DE COLABORADORES
function handleColaboradoresModule($pdo, $action, $postData) {
    if (!temPermissaoAPI('colaboradores', 'ver')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para acessar este módulo.']);
        exit();
    }
    
    switch($action) {
        case 'get':
            $stmt_colabs = $pdo->query("SELECT id, nome, cargo, login FROM colaboradores");
            $colaboradores = $stmt_colabs->fetchAll(PDO::FETCH_ASSOC);
            $stmt_perms = $pdo->query("SELECT colaborador_id, permissao FROM permissoes_colaboradores");
            $permissoes = $stmt_perms->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
            foreach($colaboradores as &$colab) {
                $colab['permissoes'] = $permissoes[$colab['id']] ?? [];
            }
            echo json_encode($colaboradores);
            break;
        case 'save':
        case 'delete':
            if (!temPermissaoAPI('colaboradores', 'editar')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Você não tem permissão para gerenciar colaboradores.']);
                exit();
            }
            if ($action === 'save') {
                 $id = $postData['id'] ?? null;
                $nome = trim($postData['nome'] ?? '');
                $login = trim($postData['login'] ?? '');
                $senha = $postData['senha'] ?? '';
                $permissoes = $postData['permissoes'] ?? [];

                if (empty($nome) || empty($login)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Nome e Login são obrigatórios.']);
                    return;
                }
                if (empty($id) && strlen($senha) < 4) {
                     http_response_code(400);
                     echo json_encode(['success' => false, 'message' => 'A senha para um novo colaborador deve ter no mínimo 4 caracteres.']);
                     return;
                }
                 if (!empty($id) && !empty($senha) && strlen($senha) < 4) {
                     http_response_code(400);
                     echo json_encode(['success' => false, 'message' => 'A nova senha deve ter no mínimo 4 caracteres.']);
                     return;
                }

                $pdo->beginTransaction();
                try {
                    if (empty($id)) {
                        $sql = "INSERT INTO colaboradores (nome, cargo, login, senha) VALUES (?, ?, ?, ?)";
                        $params = [$nome, $postData['cargo'], $login, $senha];
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                        $id = $pdo->lastInsertId();
                    } else {
                        if (!empty($senha)) {
                            $sql = "UPDATE colaboradores SET nome=?, cargo=?, login=?, senha=? WHERE id=?";
                            $params = [$nome, $postData['cargo'], $login, $senha, $id];
                        } else {
                            $sql = "UPDATE colaboradores SET nome=?, cargo=?, login=? WHERE id=?";
                            $params = [$nome, $postData['cargo'], $login, $id];
                        }
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                    }

                    $stmt_delete = $pdo->prepare("DELETE FROM permissoes_colaboradores WHERE colaborador_id = ?");
                    $stmt_delete->execute([$id]);

                    if (!empty($permissoes)) {
                        $stmt_insert = $pdo->prepare("INSERT INTO permissoes_colaboradores (colaborador_id, permissao) VALUES (?, ?)");
                        foreach ($permissoes as $p) {
                            $stmt_insert->execute([$id, $p]);
                        }
                    }
                    $pdo->commit();
                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    $pdo->rollBack();
                    if ($e->errorInfo[1] == 1062) { http_response_code(409); echo json_encode(['success' => false, 'message' => 'Este login já está em uso.']); } 
                    else { http_response_code(500); echo json_encode(['success' => false, 'message' => 'Erro no servidor: ' . $e->getMessage()]); }
                }
            } 
            else if ($action === 'delete') {
                 $id = $postData['id'] ?? null;
                 if ($id) {
                    if ($id == 1) { http_response_code(403); echo json_encode(['success' => false, 'message' => 'O admin principal não pode ser excluído.']); return; }
                    $pdo->beginTransaction();
                    try {
                        $pdo->prepare("DELETE FROM permissoes_colaboradores WHERE colaborador_id = ?")->execute([$id]);
                        $pdo->prepare("DELETE FROM colaboradores WHERE id = ?")->execute([$id]);
                        $pdo->commit();
                        echo json_encode(['success' => true]);
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        http_response_code(500);
                        echo json_encode(['success' => false, 'message' => 'Erro ao excluir: ' . $e->getMessage()]);
                    }
                 } else { http_response_code(400); echo json_encode(['success' => false, 'message' => 'ID do colaborador não fornecido.']); }
            }
            break;
        default:
             http_response_code(400);
             echo json_encode(['success' => false, 'message' => 'Ação inválida para o módulo de colaboradores.']);
             break;
    }
}

// 9. FUNÇÃO DEDICADA PARA O MÓDULO CARDÁPIO
function handleCardapioModule($pdo, $action, $postData) {
    if (!temPermissaoAPI('cardapio', 'ver')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para acessar este módulo.']);
        exit();
    }
    switch ($action) {
        case 'get':
        case 'get_categories':
            if ($action === 'get') {
                $stmt = $pdo->query("SELECT * FROM cardapio ORDER BY categoria, nome");
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            } else {
                $stmt = $pdo->query("SELECT DISTINCT categoria FROM cardapio WHERE categoria IS NOT NULL AND categoria != '' ORDER BY categoria");
                echo json_encode($stmt->fetchAll(PDO::FETCH_COLUMN));
            }
            break;
        case 'save':
        case 'delete':
            if (!temPermissaoAPI('cardapio', 'editar')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Você não tem permissão para gerenciar o cardápio.']);
                exit();
            }
            if ($action === 'save') {
                 $id = $postData['id'] ?? null;
                $nome = trim($postData['nome'] ?? '');
                if (empty($nome)) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'O nome do item é obrigatório.']); return; }
                if (empty($id)) {
                    $sql = "INSERT INTO cardapio (nome, descricao, preco_venda, custo_item, categoria, imagem_url, disponivel) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $params = [$nome, $postData['descricao'], $postData['preco_venda'] ?? 0, $postData['custo_item'] ?? null, $postData['categoria'], $postData['imagem_url'], isset($postData['disponivel']) ? 1 : 0];
                } else {
                    $sql = "UPDATE cardapio SET nome=?, descricao=?, preco_venda=?, custo_item=?, categoria=?, imagem_url=?, disponivel=? WHERE id=?";
                    $params = [$nome, $postData['descricao'], $postData['preco_venda'] ?? 0, $postData['custo_item'] ?? null, $postData['categoria'], $postData['imagem_url'], isset($postData['disponivel']) ? 1 : 0, $id];
                }
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                echo json_encode(['success' => true]);
            }
            else if ($action === 'delete') {
                 $id = $postData['id'] ?? null;
                if ($id) {
                    $stmt = $pdo->prepare("DELETE FROM cardapio WHERE id = ?");
                    $stmt->execute([$id]);
                    echo json_encode(['success' => true]);
                } else { http_response_code(400); echo json_encode(['success' => false, 'message' => 'ID do item não fornecido.']); }
            }
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Ação inválida para o módulo cardápio.']);
            break;
    }
}

// 10. FUNÇÃO PARA O MÓDULO DE PEDIDOS
function handlePedidosModule($pdo, $action, $postData) {
    if (!temPermissaoAPI('pedidos', 'ver')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para acessar este módulo.']);
        exit();
    }
    switch ($action) {
        case 'get':
            $sql = "SELECT p.id AS pedido_id, p.valor_total, p.status, p.data_pedido, COALESCE(u.nome, 'Cliente não identificado') AS cliente_nome, GROUP_CONCAT(CONCAT(ip.quantidade, 'x ', c.nome) SEPARATOR '<br>') AS itens FROM pedidos p LEFT JOIN usuarios u ON p.usuario_id = u.id LEFT JOIN itens_pedido ip ON p.id = ip.pedido_id LEFT JOIN cardapio c ON ip.cardapio_id = c.id GROUP BY p.id ORDER BY p.data_pedido DESC";
            $stmt = $pdo->query($sql);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;
        case 'update_status':
            if (!temPermissaoAPI('pedidos', 'editar')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Você não tem permissão para atualizar status de pedidos.']);
                exit();
            }
            $pedido_id = $postData['pedido_id'] ?? null;
            $novo_status = $postData['novo_status'] ?? null;
            if (empty($pedido_id) || empty($novo_status)) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'ID do pedido e novo status são obrigatórios.']); exit; }
            $stmt = $pdo->prepare("UPDATE pedidos SET status = :novo_status WHERE id = :pedido_id");
            $stmt->execute([':novo_status' => $novo_status, ':pedido_id' => $pedido_id]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Status atualizado com sucesso.']);
            } else {
                echo json_encode(['success' => true, 'message' => 'Nenhuma alteração necessária.']);
            }
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Ação inválida para o módulo de pedidos.']);
            break;
    }
}

// 11. FUNÇÃO PARA O MÓDULO DE CUPONS
function handleCuponsModule($pdo, $action, $postData) {
    if (!temPermissaoAPI('cupons', 'ver')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para acessar este módulo.']);
        exit();
    }

    switch ($action) {
        case 'get':
            $stmt = $pdo->query("SELECT * FROM cupons ORDER BY id DESC");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'save':
        case 'delete':
            if (!temPermissaoAPI('cupons', 'editar')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Você não tem permissão para gerenciar cupons.']);
                exit();
            }

            if ($action === 'save') {
                $id = $postData['id'] ?? null;
                $codigo = strtoupper(trim($postData['codigo'] ?? ''));
                if (empty($codigo) || empty($postData['tipo_desconto']) || empty($postData['valor'])) {
                    http_response_code(400); echo json_encode(['success' => false, 'message' => 'Código, tipo e valor são obrigatórios.']); return;
                }

                if (empty($id)) {
                    $sql = "INSERT INTO cupons (codigo, tipo_desconto, valor, data_validade, ativo) VALUES (?, ?, ?, ?, ?)";
                    $params = [$codigo, $postData['tipo_desconto'], $postData['valor'], $postData['data_validade'] ?: null, isset($postData['ativo']) ? 1 : 0];
                } else {
                    $sql = "UPDATE cupons SET codigo=?, tipo_desconto=?, valor=?, data_validade=?, ativo=? WHERE id=?";
                    $params = [$codigo, $postData['tipo_desconto'], $postData['valor'], $postData['data_validade'] ?: null, isset($postData['ativo']) ? 1 : 0, $id];
                }
                
                try {
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    echo json_encode(['success' => true]);
                } catch (PDOException $e) {
                    // Trata erro de código duplicado
                    if ($e->errorInfo[1] == 1062) {
                        http_response_code(409); // Conflict
                        echo json_encode(['success' => false, 'message' => 'Este código de cupom já existe.']);
                    } else {
                        throw $e; // Relança outras exceções
                    }
                }
            } else if ($action === 'delete') {
                $id = $postData['id'] ?? null;
                if ($id) {
                    $stmt = $pdo->prepare("DELETE FROM cupons WHERE id = ?");
                    $stmt->execute([$id]);
                    echo json_encode(['success' => true]);
                } else {
                    http_response_code(400); echo json_encode(['success' => false, 'message' => 'ID do cupom não fornecido.']);
                }
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Ação inválida para o módulo de cupons.']);
            break;
    }
}
?>