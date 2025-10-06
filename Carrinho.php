<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrinho de Compras - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/carrinho.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="Index.php"><i class="fas fa-coffee me-2"></i>Solstice Mix</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto"></ul>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <div class="row">
            <div class="col-lg-8">
                <h2 class="mb-4"><i class="fas fa-shopping-cart me-2"></i>Seu Carrinho</h2>
                <div id="cart-items">
                    <p class="text-center">Carregando itens do carrinho...</p>
                </div>
                <div id="empty-cart-message" class="text-center p-5 bg-light rounded shadow-sm" style="display: none;">
                    <h3>Seu carrinho está vazio!</h3>
                    <p class="text-muted">Adicione itens do nosso cardápio para vê-los aqui.</p>
                    <a href="Cardápio.php" class="btn btn-checkout mt-3">Ver Cardápio</a>
                </div>
            </div>
            <div class="col-lg-4" id="summary-container" style="display: none;">
                <div class="cart-summary">
                    <h4 class="mb-4">Resumo do Pedido</h4>
                    <div class="d-flex justify-content-between mb-2"><span>Subtotal (<span id="item-count">0</span> itens)</span><span>R$ <span id="subtotal">0,00</span></span></div>
                    <div class="d-flex justify-content-between mb-3"><span>Taxa de Entrega</span><span>R$ <span id="delivery-fee">5,00</span></span></div>
                    <hr>
                    <div class="d-flex justify-content-between mb-4 h5"><strong>Total</strong><strong>R$ <span id="total">5,00</span></strong></div>
                    <a href="Checkout.php" class="btn btn-checkout w-100">Ir para o Pagamento</a>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/auth.js"></script>
    <script>
        const TAXA_ENTREGA = 5.00;

        document.addEventListener('DOMContentLoaded', renderizarCarrinho);

        function formatPrice(value) {
            // Garante que o valor é um número antes de formatar
            return Number(value).toFixed(2).replace('.', ',');
        }

        async function renderizarCarrinho() {
            const response = await fetch('api/carrinho_api.php?action=get');
            const carrinho = await response.json();

            const cartContainer = document.getElementById('cart-items');
            const emptyCartMessage = document.getElementById('empty-cart-message');
            const summaryContainer = document.getElementById('summary-container');
            
            if (!carrinho || carrinho.length === 0) {
                cartContainer.innerHTML = '';
                emptyCartMessage.style.display = 'block';
                summaryContainer.style.display = 'none';
                return;
            }

            emptyCartMessage.style.display = 'none';
            summaryContainer.style.display = 'block';
            
            let totalItems = 0;
            let subtotal = 0;
            
            cartContainer.innerHTML = carrinho.map(item => {
                const itemTotal = item.quantidade * item.preco;
                totalItems += item.quantidade;
                subtotal += itemTotal;
                return `
                    <div class="cart-item d-flex justify-content-between align-items-center">
                        <div class="flex-grow-1 me-3">
                            <h5 class="mb-1">${item.nome}</h5>
                            <small class="text-muted">R$ ${formatPrice(item.preco)} / un.</small>
                        </div>
                        <div class="d-flex align-items-center">
                            <button class="quantity-btn" onclick="atualizarQuantidade(${item.id}, ${item.quantidade - 1})">-</button>
                            <input type="number" class="quantity-input" value="${item.quantidade}" min="1" readonly>
                            <button class="quantity-btn" onclick="atualizarQuantidade(${item.id}, ${item.quantidade + 1})">+</button>
                            <strong class="mx-3" style="width: 80px; text-align: right;">R$ ${formatPrice(itemTotal)}</strong>
                            <button class="btn btn-sm btn-outline-danger remove-item ms-2" onclick="removerItem(${item.id})"><i class="fas fa-trash-alt"></i></button>
                        </div>
                    </div>`;
            }).join('');

            document.getElementById('item-count').textContent = totalItems;
            document.getElementById('subtotal').textContent = formatPrice(subtotal);
            document.getElementById('delivery-fee').textContent = formatPrice(TAXA_ENTREGA);
            const totalFinal = subtotal > 0 ? subtotal + TAXA_ENTREGA : 0;
            document.getElementById('total').textContent = formatPrice(totalFinal);
        }

        async function atualizarQuantidade(itemId, novaQuantidade) {
            await fetch('api/carrinho_api.php?action=update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: itemId, quantidade: novaQuantidade })
            });
            renderizarCarrinho(); // Re-renderiza o carrinho com os novos dados
        }

        async function removerItem(itemId) {
            await fetch('api/carrinho_api.php?action=remove', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: itemId })
            });
            renderizarCarrinho(); // Re-renderiza o carrinho
        }
    </script>
</body>
</html>