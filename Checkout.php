<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Pedido - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/checkout.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark"><div class="container"><a class="navbar-brand" href="Index.php"><i class="fas fa-coffee me-2"></i>Solstice Mix</a><button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button><div class="collapse navbar-collapse" id="navbarNav"><ul class="navbar-nav ms-auto"></ul></div></div></nav>

    <main class="container my-5">
        <div class="row g-5">
            <div class="col-lg-7">
                <h2 class="mb-4">Detalhes do Pedido</h2>
                <h4 class="h5">1. Opção de Entrega</h4>
                <div class="card p-3 mb-4">
                    <div class="form-check"><input type="radio" id="delivery" name="deliveryOption" class="form-check-input" value="delivery" checked><label class="form-check-label w-100" for="delivery">Receber em casa</label></div>
                    <hr class="my-2">
                    <div class="form-check"><input type="radio" id="pickup" name="deliveryOption" class="form-check-input" value="pickup"><label class="form-check-label w-100" for="pickup">Retirar no local</label></div>
                </div>
                <div id="address-section">
                    <h4 class="h5">2. Endereço de Entrega</h4>
                    <div id="saved-addresses-container" class="mb-3"></div>
                    <div class="card p-3">
                        <h5 class="h6 mb-3" id="address-form-title">Adicionar novo endereço</h5>
                        <form id="address-form" class="row g-3">
                            <div class="col-md-6"><label for="cep" class="form-label">CEP</label><input type="text" id="cep" class="form-control"></div>
                            <div class="col-md-6"><label for="rua" class="form-label">Rua</label><input type="text" id="rua" class="form-control" required></div>
                            <div class="col-md-4"><label for="numero" class="form-label">Número</label><input type="text" id="numero" class="form-control" required></div>
                            <div class="col-md-8"><label for="bairro" class="form-label">Bairro</label><input type="text" id="bairro" class="form-control"></div>
                            <div class="col-12"><button type="submit" class="btn btn-secondary btn-sm">Salvar Endereço</button></div>
                        </form>
                    </div>
                </div>
                <div id="pickup-section" class="card p-3" style="display: none;"><h4 class="h5">2. Detalhes da Retirada</h4><p class="mb-1">Endereço:</p><p><strong>Rua Fictícia, 123 - Centro</strong></p></div>
                <hr class="my-4">
                <h4 class="h5">3. Forma de Pagamento</h4>
                <div class="card p-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="paymentMethod" id="paymentCard" value="Cartao" checked><label class="form-check-label" for="paymentCard">Cartão (na entrega/retirada)</label></div>
                    <hr class="my-2">
                    <div class="form-check"><input class="form-check-input" type="radio" name="paymentMethod" id="paymentMoney" value="Dinheiro"><label class="form-check-label" for="paymentMoney">Dinheiro</label></div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card shadow-sm"><div class="card-body">
                    <h4 class="card-title h5 mb-4">Resumo da Compra</h4>
                    
                    <div class="input-group mb-3">
                        <input type="text" id="coupon-code" class="form-control" placeholder="Código do cupom">
                        <button class="btn btn-outline-secondary" type="button" id="apply-coupon-btn">Aplicar</button>
                    </div>

                    <ul id="summary-items" class="list-group list-group-flush"></ul>
                    <div id="checkout-alert" class="alert mt-3" style="display: none;"></div>
                    <button id="confirm-order-btn" class="btn btn-primary w-100 mt-3">Confirmar Pedido</button>
                </div></div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/auth.js"></script>
    <script>
        let isUserLoggedIn = false;
        let TAXA_ENTREGA = 5.00;
        let initialData = {};

        document.addEventListener('DOMContentLoaded', async () => {
            const response = await fetch('api/checkout_api.php?action=get_data');
            initialData = await response.json();
            
            isUserLoggedIn = initialData.logado;

            if (initialData.carrinho.length === 0) {
                alert("Seu carrinho está vazio!");
                window.location.href = 'Cardapio.php';
                return;
            }

            renderizarEnderecos(initialData.enderecos);
            renderizarResumo(initialData);
            setupEventListeners();
        });

        function setupEventListeners() {
            document.querySelectorAll('input[name="deliveryOption"]').forEach(el => el.addEventListener('change', handleDeliveryChange));
            document.getElementById('address-form').addEventListener('submit', handleAddAddress);
            document.getElementById('confirm-order-btn').addEventListener('click', handleConfirmOrder);
            document.getElementById('apply-coupon-btn').addEventListener('click', handleApplyCoupon);
            handleDeliveryChange();
        }

        async function handleDeliveryChange() {
            const isDelivery = document.getElementById('delivery').checked;
            document.getElementById('address-section').style.display = isDelivery ? 'block' : 'none';
            document.getElementById('pickup-section').style.display = isDelivery ? 'none' : 'block';
            TAXA_ENTREGA = isDelivery ? 5.00 : 0.00;
            const data = await fetch('api/checkout_api.php?action=get_data').then(res => res.json());
            renderizarResumo(data);
        }

        function renderizarEnderecos(enderecos) {
            const container = document.getElementById('saved-addresses-container');
            const formTitle = document.getElementById('address-form-title');

            if (!isUserLoggedIn) {
                document.getElementById('address-form-title').textContent = 'Endereço de Entrega';
                container.style.display = 'none';
                return;
            }

            if (enderecos && enderecos.length > 0) {
                container.innerHTML = enderecos.map((addr, index) => `
                    <div class="form-check border rounded p-3 mb-2">
                        <input class="form-check-input" type="radio" name="savedAddress" id="addr-${index}" value="${addr.id}" ${index === 0 ? 'checked' : ''}>
                        <label class="form-check-label w-100" for="addr-${index}">
                            <strong>${addr.rua}, ${addr.numero}</strong><br>
                            <small>${addr.bairro} - CEP: ${addr.cep}</small>
                        </label>
                    </div>`).join('');
                formTitle.textContent = 'Ou adicione um novo endereço';
            } else {
                container.innerHTML = '<p class="text-muted small">Nenhum endereço salvo.</p>';
                formTitle.textContent = 'Adicionar novo endereço';
            }
        }
        
        async function handleAddAddress(event) {
            event.preventDefault();
            if(!isUserLoggedIn) {
                alert('Você precisa fazer login para salvar um endereço.');
                window.location.href = 'Login.php';
                return;
            }

            const newAddress = {
                rua: document.getElementById('rua').value.trim(),
                numero: document.getElementById('numero').value.trim(),
                bairro: document.getElementById('bairro').value.trim(),
                cep: document.getElementById('cep').value.trim(),
            };

            const response = await fetch('api/checkout_api.php?action=add_endereco', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(newAddress)
            });

            const result = await response.json();
            if(!response.ok) {
                alert(result.message || 'Ocorreu um erro ao salvar.');
                return;
            }

            const data = await fetch('api/checkout_api.php?action=get_data').then(res => res.json());
            renderizarEnderecos(data.enderecos);
            event.target.reset();
        }

        function renderizarResumo(data) {
            const { carrinho, cupom } = data;
            const summaryItems = document.getElementById('summary-items');
            let subtotal = 0;
            summaryItems.innerHTML = carrinho.map(item => {
                subtotal += item.preco * item.quantidade;
                return `<li class="list-group-item d-flex justify-content-between"><span>${item.nome} (x${item.quantidade})</span><strong>R$ ${Number(item.preco * item.quantidade).toFixed(2)}</strong></li>`;
            }).join('');
            
            summaryItems.innerHTML += `<li class="list-group-item d-flex justify-content-between"><span>Subtotal</span><span>R$ ${subtotal.toFixed(2)}</span></li>`;

            let desconto = 0;
            if (cupom && cupom.codigo) {
                if (cupom.tipo_desconto === 'percentual') {
                    desconto = (subtotal * cupom.valor) / 100;
                } else {
                    desconto = parseFloat(cupom.valor);
                }
                summaryItems.innerHTML += `<li class="list-group-item d-flex justify-content-between text-success"><span>Desconto (${cupom.codigo})</span><strong>- R$ ${desconto.toFixed(2)}</strong></li>`;
            }

            summaryItems.innerHTML += `<li class="list-group-item d-flex justify-content-between"><span>Taxa de Entrega</span><span>R$ ${TAXA_ENTREGA.toFixed(2)}</span></li>`;

            const total = Math.max(0, subtotal - desconto + TAXA_ENTREGA);
            summaryItems.innerHTML += `<li class="list-group-item d-flex justify-content-between h5 mt-2"><strong>Total</strong><strong>R$ ${total.toFixed(2)}</strong></li>`;
        }
        
        async function handleApplyCoupon() {
            const codigo = document.getElementById('coupon-code').value;
            const alertDiv = document.getElementById('checkout-alert');
            
            const response = await fetch('api/checkout_api.php?action=apply_coupon', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codigo_cupom: codigo })
            });

            const result = await response.json();
            alertDiv.textContent = result.message;
            alertDiv.className = result.success ? 'alert alert-success' : 'alert alert-danger';
            alertDiv.style.display = 'block';

            const data = await fetch('api/checkout_api.php?action=get_data').then(res => res.json());
            renderizarResumo(data);
        }

        async function handleConfirmOrder() {
            const orderData = {
                taxa_entrega: TAXA_ENTREGA,
                metodo_pagamento: document.querySelector('input[name="paymentMethod"]:checked').value,
            };

            const response = await fetch('api/checkout_api.php?action=place_order', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderData)
            });
            const result = await response.json();
            if (result.success) {
                window.location.href = 'obrigado.php';
            } else {
                document.getElementById('checkout-alert').textContent = result.message;
                document.getElementById('checkout-alert').style.display = 'block';
            }
        }
    </script>
</body>
</html>