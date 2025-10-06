// checkout.js - Lógica para a página de finalização de compra

document.addEventListener('DOMContentLoaded', () => {
    // Redireciona se o carrinho estiver vazio
    const cart = JSON.parse(localStorage.getItem('carrinho')) || [];
    if (cart.length === 0 && !window.location.href.includes('obrigado.php')) {
        alert("Seu carrinho está vazio!");
        window.location.href = 'Cardápio.php';
        return;
    }

    // Mapeamento de elementos
    const elements = {
        confirmOrderBtn: document.getElementById('confirm-order-btn'),
        addressForm: document.getElementById('address-form'),
        deliveryOptions: document.querySelectorAll('input[name="deliveryOption"]'),
        addressSection: document.getElementById('address-section'),
        pickupSection: document.getElementById('pickup-section'),
        savedAddressesContainer: document.getElementById('saved-addresses-container'),
        addressFormTitle: document.getElementById('address-form-title'),
        summaryItems: document.getElementById('summary-items'),
        checkoutAlert: document.getElementById('checkout-alert'),
        cepInput: document.getElementById('cep'),
        ruaInput: document.getElementById('rua'),
        numeroInput: document.getElementById('numero'),
        bairroInput: document.getElementById('bairro')
    };

    // Adiciona ouvintes de eventos
    elements.deliveryOptions.forEach(option => {
        option.addEventListener('change', handleDeliveryOptionChange);
    });
    if(elements.addressForm) elements.addressForm.addEventListener('submit', handleAddAddress);
    if(elements.confirmOrderBtn) elements.confirmOrderBtn.addEventListener('click', handleConfirmOrder);

    // Funções de inicialização
    handleDeliveryOptionChange();
    loadUserSpecificContent();
});

function handleDeliveryOptionChange() {
    setupVisualSections();
    updateOrderSummary();
}

function setupVisualSections() {
    const isPickup = document.querySelector('input[name="deliveryOption"][value="pickup"]').checked;
    document.getElementById('address-section').style.display = isPickup ? 'none' : 'block';
    document.getElementById('pickup-section').style.display = isPickup ? 'block' : 'none';
}

function loadUserSpecificContent() {
    const savedAddressesContainer = document.getElementById('saved-addresses-container');
    const addressFormTitle = document.getElementById('address-form-title');

    if (!isUserLoggedIn()) {
        savedAddressesContainer.style.display = 'none';
        return;
    }

    savedAddressesContainer.style.display = 'block';
    const addresses = getUserAddresses();

    if (addresses && addresses.length > 0) {
        let addressesHTML = '<h5 class="h6 mb-3">Selecione um endereço salvo:</h5>';
        addresses.forEach((addr, index) => {
            addressesHTML += `
                <div class="form-check border rounded p-3 mb-2">
                    <input class="form-check-input" type="radio" name="savedAddress" id="addr-${index}" value="${index}" ${index === 0 ? 'checked' : ''}>
                    <label class="form-check-label w-100" for="addr-${index}">
                        <strong>${addr.rua}, ${addr.numero}</strong><br>
                        <small>${addr.bairro} - CEP: ${addr.cep}</small>
                    </label>
                </div>`;
        });
        savedAddressesContainer.innerHTML = addressesHTML;
        addressFormTitle.innerText = 'Ou adicione um novo endereço';
    } else {
        savedAddressesContainer.innerHTML = '<p class="text-muted small">Nenhum endereço salvo. Adicione um novo abaixo.</p>';
        addressFormTitle.innerText = 'Adicionar novo endereço';
    }
}

function handleAddAddress(event) {
    event.preventDefault();

    if (!isUserLoggedIn()) {
        alert('Você precisa estar logado para salvar um novo endereço.');
        return;
    }

    const newAddress = {
        cep: document.getElementById('cep').value.trim(),
        rua: document.getElementById('rua').value.trim(),
        numero: document.getElementById('numero').value.trim(),
        bairro: document.getElementById('bairro').value.trim(),
    };

    if (!newAddress.rua || !newAddress.numero) {
        alert('Por favor, preencha pelo menos a rua e o número.');
        return;
    }

    addUserAddress(newAddress);
    loadUserSpecificContent(); // Atualiza a lista de endereços na tela
    document.getElementById('address-form').reset();
}

function updateOrderSummary() {
    const summaryItems = document.getElementById('summary-items');
    const cart = JSON.parse(localStorage.getItem('carrinho')) || [];
    let summaryHTML = '';
    let subtotal = 0;

    cart.forEach(item => {
        subtotal += item.preco * item.quantidade;
        summaryHTML += `
            <li class="list-group-item d-flex justify-content-between">
                <span>${item.nome} (x${item.quantidade})</span>
                <strong>R$ ${(item.preco * item.quantidade).toFixed(2)}</strong>
            </li>`;
    });

    summaryHTML += `
        <li class="list-group-item d-flex justify-content-between">
            <span>Subtotal</span>
            <span>R$ ${subtotal.toFixed(2)}</span>
        </li>`;

    let deliveryFee = 0;
    if (document.querySelector('input[name="deliveryOption"][value="delivery"]').checked) {
        deliveryFee = 5.00;
        summaryHTML += `
            <li class="list-group-item d-flex justify-content-between">
                <span>Taxa de Entrega</span>
                <span>R$ ${deliveryFee.toFixed(2)}</span>
            </li>`;
    }

    const total = subtotal + deliveryFee;
    summaryHTML += `
        <li class="list-group-item d-flex justify-content-between h5 mt-2">
            <strong>Total</strong>
            <strong>R$ ${total.toFixed(2)}</strong>
        </li>`;

    summaryItems.innerHTML = summaryHTML;
}

function handleConfirmOrder() {
    const alertDiv = document.getElementById('checkout-alert');
    alertDiv.style.display = 'none';

    const isDelivery = document.querySelector('input[name="deliveryOption"][value="delivery"]').checked;
    if (isDelivery) {
        const hasSelectedSavedAddress = document.querySelector('input[name="savedAddress"]:checked');
        const isNewAddressFilled = document.getElementById('rua').value.trim() !== '' && document.getElementById('numero').value.trim() !== '';
        
        // Se estiver logado, precisa de um endereço salvo OU um novo preenchido
        if (isUserLoggedIn()) {
            if (!hasSelectedSavedAddress && !isNewAddressFilled) {
                 alertDiv.textContent = 'Por favor, selecione um endereço salvo ou preencha um novo para a entrega.';
                 alertDiv.style.display = 'block';
                 return;
            }
        // Se não estiver logado, precisa preencher um novo endereço
        } else { 
            if (!isNewAddressFilled) {
                alertDiv.textContent = 'Por favor, preencha seu endereço para a entrega.';
                alertDiv.style.display = 'block';
                return;
            }
        }
    }
    
    // Processamento do pedido
    const cart = JSON.parse(localStorage.getItem('carrinho'));
    const menu = JSON.parse(localStorage.getItem('cardapio')) || [];
    const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;
    const currentUser = getCurrentUser();
    const saleId = Date.now();

    let subtotal = 0;
    let totalCost = 0;
    
    cart.forEach(item => {
        subtotal += item.preco * item.quantidade;
        const menuItem = menu.find(p => p.id === item.id); // Busca por ID é mais seguro
        if (menuItem && menuItem.custo) {
            totalCost += menuItem.custo * item.quantidade;
        }
    });

    const deliveryFee = isDelivery ? 5.00 : 0;
    const total = subtotal + deliveryFee;

    const saleTransaction = {
        type: 'sale',
        id: 'VENDA-' + saleId,
        date: new Date().toISOString(),
        amount: total,
        paymentMethod: paymentMethod,
        items: cart,
        deliveryFee: deliveryFee,
        userEmail: currentUser ? currentUser.email : 'convidado',
        status: 'Pendente' // Status inicial do pedido
    };
    
    const costTransaction = {
        type: 'expense',
        id: 'CUSTO-' + saleId,
        date: new Date().toISOString(),
        amount: -Math.abs(totalCost),
        description: `Custo dos produtos da Venda #${saleId}`,
        category: 'CMV' // Custo de Mercadoria Vendida
    };

    const transactions = JSON.parse(localStorage.getItem('transactions')) || [];
    transactions.push(saleTransaction);
    if(totalCost > 0) { // Só adiciona transação de custo se houver custo
        transactions.push(costTransaction);
    }
    localStorage.setItem('transactions', JSON.stringify(transactions));

    localStorage.removeItem('carrinho');
    window.location.href = 'obrigado.php';
}