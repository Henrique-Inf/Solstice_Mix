// Aguarda o carregamento completo da página para iniciar
document.addEventListener('DOMContentLoaded', () => {
    // Mapeia os links da sidebar para as funções que devem ser executadas
    const sectionHandlers = {
        '#dashboard': DashboardModule.init,
        '#pedidos': PedidosModule.init,
        '#cardapio': CardapioModule.init,
        '#estoque': EstoqueModule.init,
        '#clientes': ClientesModule.init,
        '#financeiro': FinanceiroModule.init,
        '#analytics': AnalyticsModule.init,
        '#colaboradores': ColaboradoresModule.init,
        '#cupons': CuponsModule.init,
        '#configuracoes': ConfiguracoesModule.init, // NOVO MÓDULO DE CONFIGURAÇÕES
    };

    // Adiciona o evento de clique a todos os links da sidebar
    document.querySelectorAll('.sidebar .nav-link[href^="#"]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const sectionId = link.getAttribute('href');

            document.querySelectorAll('.content-section').forEach(sec => sec.style.display = 'none');
            document.querySelectorAll('.sidebar .nav-link').forEach(l => l.classList.remove('active'));

            const sectionElement = document.querySelector(sectionId);
            if (sectionElement) {
                sectionElement.style.display = 'block';
                link.classList.add('active');

                if (sectionHandlers[sectionId]) {
                    sectionHandlers[sectionId]();
                }
            }
        });
    });

    // Clica no Dashboard por padrão ao carregar a página
    if (document.querySelector('.sidebar a.nav-link[href="#dashboard"]')) {
        document.querySelector('.sidebar a.nav-link[href="#dashboard"]').click();
    }
});

/**
 * Função auxiliar para verificar permissões do usuário no JavaScript.
 * As variáveis USER_TYPE e USER_PERMISSIONS são injetadas pelo PHP no arquivo teste.php.
 * @param {string} module - O nome do módulo (ex: 'cardapio').
 * @param {string} action - A ação a ser verificada (ex: 'editar').
 * @returns {boolean} - Retorna true se o usuário tiver permissão, senão false.
 */
function hasPermission(module, action) {
    if (USER_TYPE === 'admin') return true;
    return USER_PERMISSIONS.includes(`${module}_${action}`);
}

const formatCurrency = (value) => `R$ ${parseFloat(value).toFixed(2).replace('.', ',')}`;

// MÓDULO DA DASHBOARD
const DashboardModule = (() => {
    let salesChart = null;
    const elements = {
        kpiSalesToday: document.getElementById('kpi-sales-today'),
        kpiPendingOrders: document.getElementById('kpi-pending-orders'),
        kpiNewCustomers: document.getElementById('kpi-new-customers'),
        chartCanvas: document.getElementById('salesChart'),
        recentOrdersContainer: document.getElementById('recent-orders-container')
    };
    const init = () => { fetchData(); };
    const fetchData = async () => {
        try {
            const response = await fetch('api/painel_api.php?module=dashboard&action=get');
            if (!response.ok) throw new Error('Falha ao carregar dados da dashboard.');
            const data = await response.json();
            if (data.success) {
                renderKPIs(data.kpis);
                renderChart(data.salesChartData);
                renderRecentOrders(data.recentOrders);
            } else {
                 throw new Error(data.message || 'Erro desconhecido na API.');
            }
        } catch (error) {
            console.error("Erro ao buscar dados da dashboard:", error);
            elements.recentOrdersContainer.innerHTML = `<p class="text-danger">Erro ao carregar a dashboard.</p>`;
        }
    };
    const renderKPIs = (kpis) => {
        elements.kpiSalesToday.textContent = formatCurrency(kpis.salesToday);
        elements.kpiPendingOrders.textContent = kpis.pendingOrders;
        elements.kpiNewCustomers.textContent = kpis.newCustomers;
    };
    const renderChart = (chartData) => {
        if (salesChart) { salesChart.destroy(); }
        const labels = chartData.map(d => new Date(d.dia + 'T00:00:00-03:00').toLocaleDateString('pt-BR', { weekday: 'short', day: '2-digit' }));
        const data = chartData.map(d => d.total_dia);
        salesChart = new Chart(elements.chartCanvas, {
            type: 'bar',
            data: { labels, datasets: [{ label: 'Vendas', data, backgroundColor: '#6f4c3e', borderColor: '#5a3c30', borderWidth: 1 }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } }, plugins: { legend: { display: false } } }
        });
    };
    const renderRecentOrders = (orders) => {
        if (orders.length === 0) {
            elements.recentOrdersContainer.innerHTML = '<p class="text-center text-muted mt-3">Nenhum pedido recente.</p>';
            return;
        }
        const statusColors = { 'Pendente': 'warning', 'Em Preparo': 'primary', 'Pronto': 'info', 'Finalizado': 'success', 'Cancelado': 'danger' };
        const table = `<table class="table table-sm table-borderless table-hover"><tbody>
                    ${orders.map(order => `<tr>
                            <td><strong>#${order.id}</strong><br><small>${order.cliente_nome}</small></td>
                            <td class="text-end">
                                <span class="badge bg-${statusColors[order.status] || 'secondary'}">${order.status}</span><br>
                                <strong class="text-success">${formatCurrency(order.valor_total)}</strong>
                            </td>
                        </tr>`).join('')}
                </tbody></table>`;
        elements.recentOrdersContainer.innerHTML = table;
    };
    return { init };
})();

// MÓDULO DE GERENCIAMENTO DE PEDIDOS
const PedidosModule = (() => {
    const container = document.getElementById('listaPedidos');
    const canEdit = hasPermission('pedidos', 'editar');
    const init = () => {
        if (!container) return;
        if (canEdit) { container.addEventListener('click', handleContainerClick); }
        fetchData();
    };
    const fetchData = async () => {
        container.innerHTML = `<p>Carregando pedidos...</p>`;
        try {
            const response = await fetch('api/painel_api.php?module=pedidos&action=get');
            if (!response.ok) throw new Error('Falha ao carregar dados dos pedidos.');
            const pedidos = await response.json();
            render(pedidos);
        } catch (error) {
            console.error("Erro ao buscar pedidos:", error);
            container.innerHTML = `<p class="text-danger">Erro ao carregar os pedidos.</p>`;
        }
    };
    const render = (pedidos) => {
        if (!pedidos || pedidos.length === 0) {
            container.innerHTML = '<p>Nenhum pedido encontrado.</p>';
            return;
        }
        const statusOptions = ['Pendente', 'Em Preparo', 'Pronto', 'Finalizado', 'Cancelado'];
        const statusColors = { 'Pendente': 'warning', 'Em Preparo': 'primary', 'Pronto': 'info', 'Finalizado': 'success', 'Cancelado': 'danger' };
        container.innerHTML = pedidos.map(pedido => {
            const data = new Date(pedido.data_pedido).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
            const statusColor = statusColors[pedido.status] || 'secondary';
            let cardFooter = '';
            if (canEdit) {
                const selectOptions = statusOptions.map(opt => `<option value="${opt}" ${pedido.status === opt ? 'selected' : ''}>${opt}</option>`).join('');
                cardFooter = `<div class="card-footer bg-light"><div class="d-flex align-items-center">
                        <select class="form-select form-select-sm me-2" data-pedido-id="${pedido.pedido_id}">${selectOptions}</select>
                        <button class="btn btn-sm btn-primary btn-update-status" data-pedido-id="${pedido.pedido_id}">Salvar</button>
                    </div></div>`;
            }
            return `<div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <strong>Pedido #${String(pedido.pedido_id).padStart(5, '0')}</strong>
                        <span class="badge bg-${statusColor}">${pedido.status}</span>
                    </div>
                    <div class="card-body">
                        <p class="card-text mb-1"><strong>Cliente:</strong> ${pedido.cliente_nome}</p>
                        <p class="card-text mb-2"><small class="text-muted">Data: ${data}</small></p>
                        <hr class="my-2"><p class="card-text mb-1"><strong>Itens:</strong></p>
                        <div class="fs-6">${pedido.itens}</div>
                        <hr class="my-2"><h5 class="text-end">Total: ${formatCurrency(pedido.valor_total)}</h5>
                    </div>
                    ${cardFooter}
                </div>`;
        }).join('');
    };
    const handleContainerClick = (e) => {
        const updateButton = e.target.closest('.btn-update-status');
        if (updateButton) {
            const pedidoId = updateButton.dataset.pedidoId;
            const selectElement = container.querySelector(`select[data-pedido-id="${pedidoId}"]`);
            handleUpdateStatus(pedidoId, selectElement.value);
        }
    };
    const handleUpdateStatus = async (pedidoId, novoStatus) => {
        const formData = new FormData();
        formData.append('pedido_id', pedidoId);
        formData.append('novo_status', novoStatus);
        try {
            const response = await fetch('api/painel_api.php?module=pedidos&action=update_status', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) { fetchData(); }
            else { alert(`Erro ao atualizar o status: ${result.message}`); }
        } catch (error) {
            console.error('Erro de comunicação:', error);
            alert('Ocorreu um erro de comunicação ao tentar atualizar o status.');
        }
    };
    return { init };
})();

// MÓDULO DE GERENCIAMENTO DO CARDÁPIO
const CardapioModule = (() => {
    const elements = {
        container: document.getElementById('listaItensCardapio'),
        formContainer: document.getElementById('formularioCardapioContainer'),
        form: document.getElementById('formCardapio'),
        searchInput: document.getElementById('pesquisaCardapio'),
        categoryDatalist: document.getElementById('categorias-list'),
        formTitle: document.getElementById('formTituloCardapio'),
        btnNewItem: document.getElementById('btnNovoItemCardapio'),
        btnCancel: document.getElementById('btnCancelarCardapio')
    };
    const canEdit = hasPermission('cardapio', 'editar');
    let allItems = [];
    const init = () => {
        if (!elements.container) return;
        addEventListeners();
        fetchData();
    };
    const addEventListeners = () => {
        if (elements.btnNewItem) elements.btnNewItem.addEventListener('click', () => showForm());
        if (elements.btnCancel) elements.btnCancel.addEventListener('click', hideForm);
        if (elements.form) elements.form.addEventListener('submit', handleFormSubmit);
        if (elements.searchInput) elements.searchInput.addEventListener('input', handleSearch);
        if (canEdit) {
            elements.container.addEventListener('click', (e) => {
                const editButton = e.target.closest('.btn-edit');
                if (editButton) {
                    const item = allItems.find(i => i.id == editButton.dataset.id);
                    showForm(item);
                }
                const deleteButton = e.target.closest('.btn-delete');
                if (deleteButton) { handleDeleteItem(deleteButton.dataset.id); }
            });
        }
    };
    const fetchData = async () => {
        elements.container.innerHTML = `<p>Carregando cardápio...</p>`;
        try {
            const [itemsRes, categoriesRes] = await Promise.all([
                fetch('api/painel_api.php?module=cardapio&action=get'),
                fetch('api/painel_api.php?module=cardapio&action=get_categories')
            ]);
             if (!itemsRes.ok || !categoriesRes.ok) throw new Error('Falha ao carregar dados do cardápio.');
            allItems = await itemsRes.json();
            const categories = await categoriesRes.json();
            render(allItems);
            updateCategoryDatalist(categories);
        } catch (error) {
            elements.container.innerHTML = `<p class="text-danger">Erro ao carregar o cardápio.</p>`;
        }
    };
    const render = (items) => {
        if (items.length === 0) {
            elements.container.innerHTML = '<p>Nenhum item encontrado.</p>';
            return;
        }
        elements.container.innerHTML = items.map(item => {
            const actionButtons = canEdit ? `<div><button class="btn btn-sm btn-outline-primary btn-edit" data-id="${item.id}">Editar</button> <button class="btn btn-sm btn-outline-danger btn-delete" data-id="${item.id}">Excluir</button></div>` : '';
            return `<div class="card"><div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h5 class="card-title">${item.nome}</h5>
                        <span class="badge ${item.disponivel == 1 ? 'bg-success' : 'bg-secondary'}">${item.disponivel == 1 ? 'Disponível' : 'Oculto'}</span>
                    </div>
                    <h6 class="card-subtitle mb-2 text-muted">${item.categoria || 'Sem categoria'}</h6>
                    <p class="fw-bold mb-2">${formatCurrency(item.preco_venda || 0)}</p>
                    ${actionButtons}
                </div></div>`;
        }).join('');
    };
    const updateCategoryDatalist = (categories) => {
        if (elements.categoryDatalist) {
             elements.categoryDatalist.innerHTML = categories.map(cat => `<option value="${cat}"></option>`).join('');
        }
    };
    const showForm = (item = null) => {
        if (!canEdit || !elements.formContainer) return;
        elements.form.reset();
        elements.formTitle.textContent = item ? 'Editar Item' : 'Adicionar Novo Item';
        if (item) {
            Object.keys(item).forEach(key => {
                const input = elements.form.querySelector(`[name="${key}"]`);
                if (input) {
                    if (input.type === 'checkbox') input.checked = (item[key] == 1);
                    else input.value = item[key];
                }
            });
        } else {
            elements.form.querySelector('[name="disponivel"]').checked = true;
        }
        elements.formContainer.style.display = 'block';
        elements.form.scrollIntoView({ behavior: 'smooth' });
    };
    const hideForm = () => { if(elements.formContainer) elements.formContainer.style.display = 'none'; };
    const handleFormSubmit = async (e) => {
        e.preventDefault();
        try {
            const response = await fetch('api/painel_api.php?module=cardapio&action=save', { method: 'POST', body: new FormData(elements.form) });
            const result = await response.json();
            if (result.success) {
                hideForm();
                fetchData();
            } else { alert(`Erro: ${result.message}`); }
        } catch (error) { alert('Ocorreu um erro de comunicação.'); }
    };
    const handleDeleteItem = async (itemId) => {
        if (!confirm('Tem certeza que deseja excluir este item?')) return;
        const formData = new FormData();
        formData.append('id', itemId);
        try {
            const response = await fetch('api/painel_api.php?module=cardapio&action=delete', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) { fetchData(); }
            else { alert(`Erro: ${result.message}`); }
        } catch (error) { alert('Ocorreu um erro de comunicação.'); }
    };
    const handleSearch = (e) => {
        const term = e.target.value.toLowerCase();
        const filteredItems = allItems.filter(item =>
            item.nome.toLowerCase().includes(term) ||
            (item.categoria && item.categoria.toLowerCase().includes(term))
        );
        render(filteredItems);
    };
    return { init };
})();

// MÓDULO DE GERENCIAMENTO DE ESTOQUE (CORRIGIDO)
const EstoqueModule = (() => {
    let allProducts = [];
    const canEdit = hasPermission('estoque', 'editar');
    const elements = {
        container: document.getElementById('listaEstoque'),
        formContainer: document.getElementById('formularioEstoqueContainer'),
        form: document.getElementById('formEstoque'),
        formTitle: document.getElementById('formTituloEstoque'),
        searchInput: document.getElementById('pesquisaEstoque'),
        btnNew: document.getElementById('btnNovoProduto'),
        btnCancel: document.getElementById('btnCancelarEstoque')
    };

    const init = () => {
        if (!elements.container) return;
        addEventListeners();
        fetchData();
    };

    const addEventListeners = () => {
        if (elements.btnNew) elements.btnNew.addEventListener('click', () => showForm());
        if (elements.btnCancel) elements.btnCancel.addEventListener('click', hideForm);
        if (elements.searchInput) elements.searchInput.addEventListener('input', handleSearch);

        if(canEdit) {
            if (elements.form) elements.form.addEventListener('submit', handleFormSubmit);
            elements.container.addEventListener('click', (e) => {
                const editButton = e.target.closest('.btn-edit');
                if (editButton) {
                    const item = allProducts.find(p => p.id == editButton.dataset.id);
                    showForm(item);
                }
                const deleteButton = e.target.closest('.btn-delete');
                if (deleteButton) { handleDeleteItem(deleteButton.dataset.id); }

                const addToMenuButton = e.target.closest('.btn-add-to-menu');
                if(addToMenuButton) { handleAddToMenu(addToMenuButton.dataset.id); }
            });
        }
    };

    const fetchData = async () => {
        elements.container.innerHTML = '<p>Carregando estoque...</p>';
        try {
            const response = await fetch('api/painel_api.php?module=estoque&action=get');
            if (!response.ok) throw new Error('Falha ao carregar o estoque.');
            allProducts = await response.json();
            render(allProducts);
        } catch (error) {
            elements.container.innerHTML = `<p class="text-danger">Erro ao carregar o estoque.</p>`;
        }
    };

    const render = (products) => {
        if (products.length === 0) {
            elements.container.innerHTML = '<p>Nenhum produto encontrado no estoque.</p>';
            return;
        }
        elements.container.innerHTML = products.map(p => {
             const actionButtons = canEdit ? `<div class="mt-3 d-flex gap-2">
                    <button class="btn btn-sm btn-outline-success btn-add-to-menu" data-id="${p.id}"><i class="fas fa-plus"></i> Cardápio</button>
                    <button class="btn btn-sm btn-outline-primary btn-edit" data-id="${p.id}">Editar</button>
                    <button class="btn btn-sm btn-outline-danger btn-delete" data-id="${p.id}">Excluir</button>
                </div>` : '';
            // CORREÇÃO: trocado p.nome por p.item
            return `<div class="card"><div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h5 class="card-title">${p.item}</h5>
                        <span class="badge bg-info text-dark">${p.quantidade} un.</span>
                    </div>
                    <h6 class="card-subtitle mb-2 text-muted">${p.categoria || 'Sem categoria'}</h6>
                    <p class="fw-bold mb-0">Custo: ${formatCurrency(p.custo_unitario || 0)}</p>
                    <small class="text-muted">Validade: ${p.data_validade ? new Date(p.data_validade + 'T00:00:00-03:00').toLocaleDateString('pt-BR') : 'N/D'}</small>
                    ${actionButtons}
                </div></div>`;
        }).join('');
    };

    const showForm = (item = null) => {
        if (!canEdit || !elements.formContainer) return;
        elements.form.reset();
        elements.formTitle.textContent = item ? 'Editar Produto' : 'Adicionar Novo Produto';
        if (item) {
            Object.keys(item).forEach(key => {
                const input = elements.form.querySelector(`[name="${key}"]`);
                if (input) input.value = item[key];
            });
        }
        elements.formContainer.style.display = 'block';
        elements.form.scrollIntoView({ behavior: 'smooth' });
    };

    const hideForm = () => { if(elements.formContainer) elements.formContainer.style.display = 'none'; };

    const handleFormSubmit = async (e) => {
        e.preventDefault();
        try {
            const response = await fetch('api/painel_api.php?module=estoque&action=save', { method: 'POST', body: new FormData(elements.form) });
            const result = await response.json();
            if (result.success) { hideForm(); fetchData(); }
            else { alert(`Erro: ${result.message}`); }
        } catch (error) { alert('Ocorreu um erro de comunicação.'); }
    };

    const handleDeleteItem = async (itemId) => {
        if (!confirm('Tem certeza que deseja excluir este produto do estoque?')) return;
        const formData = new FormData();
        formData.append('id', itemId);
        try {
            const response = await fetch('api/painel_api.php?module=estoque&action=delete', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) { fetchData(); }
            else { alert(`Erro: ${result.message}`); }
        } catch (error) { alert('Ocorreu um erro de comunicação.'); }
    };

    const handleAddToMenu = async (itemId) => {
        const product = allProducts.find(p => p.id == itemId);
        // CORREÇÃO: trocado product.nome por product.item
        const sellPrice = prompt(`Defina o preço de venda para "${product.item}":\n(Custo: ${formatCurrency(product.custo_unitario)})`, (product.custo_unitario * 2).toFixed(2));
        if (sellPrice === null || isNaN(parseFloat(sellPrice)) || parseFloat(sellPrice) <= 0) {
            alert("Preço de venda inválido.");
            return;
        }
        const formData = new FormData();
        formData.append('id', itemId);
        formData.append('preco_venda', sellPrice);
         try {
            const response = await fetch('api/painel_api.php?module=estoque&action=add_to_menu', { method: 'POST', body: formData });
            const result = await response.json();
            alert(result.message);
        } catch (error) { alert('Ocorreu um erro de comunicação.'); }
    };

    const handleSearch = (e) => {
        const term = e.target.value.toLowerCase();
        // CORREÇÃO: trocado p.nome por p.item
        const filtered = allProducts.filter(p => p.item.toLowerCase().includes(term) || (p.categoria && p.categoria.toLowerCase().includes(term)));
        render(filtered);
    };

    return { init };
})();

// MÓDULO DE GERENCIAMENTO DE CLIENTES
const ClientesModule = (() => {
    let allClients = [];
    const elements = {
        container: document.getElementById('listaClientes'),
        searchInput: document.getElementById('pesquisaClientes')
    };
    const init = () => {
        if (!elements.container) return;
        elements.searchInput.addEventListener('input', handleSearch);
        fetchData();
    };
    const fetchData = async () => {
        elements.container.innerHTML = '<p>Carregando clientes...</p>';
        try {
            const response = await fetch('api/painel_api.php?module=clientes&action=get');
            if (!response.ok) throw new Error('Falha ao carregar dados dos clientes.');
            allClients = await response.json();
            render(allClients);
        } catch (error) {
            console.error("Erro ao buscar clientes:", error);
            elements.container.innerHTML = `<p class="text-danger">Erro ao carregar os clientes.</p>`;
        }
    };
    const render = (clients) => {
        if (clients.length === 0) {
            elements.container.innerHTML = '<p>Nenhum cliente encontrado.</p>';
            return;
        }
        const tableHTML = `<table class="table table-hover align-middle">
                <thead><tr><th>ID</th><th>Nome</th><th>Email</th><th>Data de Cadastro</th></tr></thead>
                <tbody>
                    ${clients.map(c => `<tr>
                            <td>${c.id}</td>
                            <td>${c.nome}</td>
                            <td>${c.email}</td>
                            <td>${new Date(c.data_cadastro).toLocaleDateString('pt-BR')}</td>
                        </tr>`).join('')}
                </tbody></table>`;
        elements.container.innerHTML = tableHTML;
    };
    const handleSearch = (e) => {
        const term = e.target.value.toLowerCase();
        const filteredClients = allClients.filter(client =>
            client.nome.toLowerCase().includes(term) ||
            client.email.toLowerCase().includes(term)
        );
        render(filteredClients);
    };
    return { init };
})();

// MÓDULO DE GERENCIamento FINANCEIRO
const FinanceiroModule = (() => {
    let revenueChart = null;
    const canEdit = hasPermission('financeiro', 'editar');
    const elements = {
        summaryRevenue: document.getElementById('summary-revenue'),
        summaryExpenses: document.getElementById('summary-expenses'),
        summaryProfit: document.getElementById('summary-profit'),
        chartCanvas: document.getElementById('revenueChart'),
        transactionsContainer: document.getElementById('transactions-container'),
        expenseForm: document.getElementById('expense-form'),
        reportForm: document.getElementById('report-form')
    };

    const handleGenerateReport = (e) => {
        e.preventDefault();
        const startDate = elements.reportForm.querySelector('[name="inicio"]').value;
        const endDate = elements.reportForm.querySelector('[name="fim"]').value;

        if (startDate && endDate) {
            const reportUrl = `api/relatorio_financeiro.php?inicio=${startDate}&fim=${endDate}`;
            // ALTERADO: Abre o relatório na mesma aba
            window.location.href = reportUrl;
        } else {
            alert('Por favor, selecione a data de início e de fim.');
        }
    };

    const init = () => {
        if (canEdit && elements.expenseForm) { elements.expenseForm.addEventListener('submit', handleAddExpense); }
        if (elements.reportForm) { elements.reportForm.addEventListener('submit', handleGenerateReport); }
        fetchData();
    };

    const fetchData = async () => {
        try {
            const response = await fetch('api/painel_api.php?module=financeiro&action=get');
            if (!response.ok) throw new Error('Falha ao carregar dados financeiros.');
            const data = await response.json();
            if (data.success) {
                renderSummary(data.summary);
                renderChart(data.chartData);
                renderTransactions(data.transactions);
            } else {
                throw new Error(data.message || 'Erro desconhecido na API.');
            }
        } catch (error) {
            console.error("Erro ao buscar dados financeiros:", error);
            elements.transactionsContainer.innerHTML = `<p class="text-danger">Erro ao carregar dados financeiros.</p>`;
        }
    };
    const renderSummary = (summary) => {
        elements.summaryRevenue.textContent = formatCurrency(summary.revenue);
        elements.summaryExpenses.textContent = formatCurrency(summary.expenses);
        elements.summaryProfit.textContent = formatCurrency(summary.profit);
    };
    const renderChart = (chartData) => {
        if (revenueChart) { revenueChart.destroy(); }
        const labels = chartData.map(d => new Date(d.dia + 'T00:00:00-03:00').toLocaleDateString('pt-BR'));
        const data = chartData.map(d => d.total_dia);
        revenueChart = new Chart(elements.chartCanvas, {
            type: 'line',
            data: { labels, datasets: [{ label: 'Receita Diária', data, borderColor: '#6f4c3e', borderWidth: 2, fill: false, tension: 0.1 }] },
            options: { responsive: true, maintainAspectRatio: false }
        });
    };
    const renderTransactions = (transactions) => {
        if (transactions.length === 0) {
            elements.transactionsContainer.innerHTML = '<p>Nenhuma transação recente encontrada.</p>';
            return;
        }
        const table = `<table class="table table-sm table-hover">
                <thead><tr><th>Tipo</th><th>Data</th><th>Detalhes</th><th class="text-end">Valor</th></tr></thead>
                <tbody>
                    ${transactions.map(t => `<tr>
                            <td><span class="badge bg-${t.tipo === 'Receita' ? 'success' : 'danger'}">${t.tipo}</span></td>
                            <td>${new Date(t.data).toLocaleString('pt-BR')}</td>
                            <td>${t.tipo === 'Receita' ? `Pedido de ${t.detalhes || 'Cliente'}` : t.detalhes}</td>
                            <td class="text-end ${parseFloat(t.valor) >= 0 ? 'text-success' : 'text-danger'}">${formatCurrency(Math.abs(t.valor))}</td>
                        </tr>`).join('')}
                </tbody></table>`;
        elements.transactionsContainer.innerHTML = table;
    };
    const handleAddExpense = async (e) => {
        e.preventDefault();
        const formData = new FormData(elements.expenseForm);
        try {
            const response = await fetch('api/painel_api.php?module=financeiro&action=add_expense', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                elements.expenseForm.reset();
                fetchData();
            } else { alert(`Erro: ${result.message}`); }
        } catch (error) { alert('Ocorreu um erro de comunicação.'); }
    };
    return { init };
})();

// NOVO MÓDULO DE ANÁLISES
const AnalyticsModule = (() => {
    let peakHoursChart = null;
    const elements = {
        avgOrderValue: document.getElementById('analytics-avg-order'),
        bestSellersContainer: document.getElementById('analytics-best-sellers'),
        loyalCustomersContainer: document.getElementById('analytics-loyal-customers'),
        peakHoursCanvas: document.getElementById('peakHoursChart')
    };

    const init = () => { fetchData(); };

    const fetchData = async () => {
        try {
            const response = await fetch('api/painel_api.php?module=analytics&action=get');
            if (!response.ok) throw new Error('Falha ao carregar dados de análise.');
            const data = await response.json();

            if (data.success) {
                renderAvgOrderValue(data.averageOrderValue);
                renderBestSellers(data.bestSellingProducts);
                renderLoyalCustomers(data.loyalCustomers);
                renderPeakHoursChart(data.peakHours);
            } else {
                throw new Error(data.message || 'Erro ao buscar análises.');
            }
        } catch (error) {
            console.error("Erro ao buscar dados de análise:", error);
            if(elements.bestSellersContainer) elements.bestSellersContainer.innerHTML = `<p class="text-danger">Erro ao carregar as análises.</p>`;
        }
    };

    const renderAvgOrderValue = (value) => {
        if (elements.avgOrderValue) {
            elements.avgOrderValue.textContent = formatCurrency(value);
        }
    };

    const renderBestSellers = (products) => {
        if (!elements.bestSellersContainer) return;
        if (products.length === 0) {
            elements.bestSellersContainer.innerHTML = '<p>Nenhum produto vendido ainda.</p>';
            return;
        }
        const tableHTML = `<table class="table table-hover table-sm">
            <thead><tr><th>Produto</th><th class="text-end">Quantidade Vendida</th></tr></thead>
            <tbody>
                ${products.map(p => `<tr><td>${p.nome}</td><td class="text-end">${p.total_vendido}</td></tr>`).join('')}
            </tbody></table>`;
        elements.bestSellersContainer.innerHTML = tableHTML;
    };
    
    const renderLoyalCustomers = (customers) => {
        if (!elements.loyalCustomersContainer) return;
        if (customers.length === 0) {
            elements.loyalCustomersContainer.innerHTML = '<p>Nenhum cliente realizou pedidos ainda.</p>';
            return;
        }
        const tableHTML = `<table class="table table-hover table-sm">
            <thead><tr><th>Cliente</th><th class="text-end">Pedidos</th><th class="text-end">Valor Gasto</th></tr></thead>
            <tbody>
                ${customers.map(c => `<tr>
                    <td>${c.nome}</td>
                    <td class="text-end">${c.total_pedidos}</td>
                    <td class="text-end">${formatCurrency(c.valor_gasto)}</td>
                </tr>`).join('')}
            </tbody></table>`;
        elements.loyalCustomersContainer.innerHTML = tableHTML;
    };

    const renderPeakHoursChart = (peakHoursData) => {
        if (!elements.peakHoursCanvas) return;
        if (peakHoursChart) { peakHoursChart.destroy(); }
        
        // Prepara os dados para o gráfico (um array de 24 horas, zerado)
        const hours = Array(24).fill(0);
        peakHoursData.forEach(item => {
            hours[item.hora] = item.total_pedidos;
        });

        const labels = Array.from({length: 24}, (_, i) => `${String(i).padStart(2, '0')}:00`);

        peakHoursChart = new Chart(elements.peakHoursCanvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Número de Pedidos',
                    data: hours,
                    backgroundColor: '#6f4c3e',
                    borderColor: '#5a3c30',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
                plugins: { legend: { display: false } }
            }
        });
    };

    return { init };
})();

// MÓDULO DE GERENCIAMENTO DE COLABORADORES
const ColaboradoresModule = (() => {
    const elements = {
        container: document.getElementById('listaColaboradores'),
        formContainer: document.getElementById('formularioColaboradorContainer'),
        form: document.getElementById('formColaborador'),
        formTitle: document.getElementById('formTituloColaborador'),
        btnNew: document.getElementById('btnNovoColaborador'),
        btnCancel: document.getElementById('btnCancelarColaborador'),
        permissionsContainer: document.getElementById('permissoes-container')
    };
    const canEdit = hasPermission('colaboradores', 'editar');
    let allColaboradores = [];
    // CORREÇÃO: Movido PERMISSOES_DISPONIVEIS para fora do módulo para ser acessível globalmente se necessário, ou mantido aqui se for de uso exclusivo.
    const PERMISSOES_DISPONIVEIS = {
        'Pedidos': ['pedidos_ver', 'pedidos_editar'], 'Cardápio': ['cardapio_ver', 'cardapio_editar'],
        'Estoque': ['estoque_ver', 'estoque_editar'], 'Clientes': ['clientes_ver', 'clientes_editar'],
        'Financeiro': ['financeiro_ver', 'financeiro_editar'], 'Colaboradores': ['colaboradores_ver', 'colaboradores_editar'],
        'Cupons': ['cupons_ver', 'cupons_editar'], 'Configurações': ['configuracoes_ver', 'configuracoes_editar'],
    };

    const init = () => {
        if(!elements.container) return;
        addEventListeners();
        if(canEdit) renderPermissionsForm();
        fetchData();
    };
    const addEventListeners = () => {
        if(elements.btnNew) elements.btnNew.addEventListener('click', () => showForm());
        if(elements.btnCancel) elements.btnCancel.addEventListener('click', hideForm);
        if(elements.form) elements.form.addEventListener('submit', handleFormSubmit);
        if(canEdit) {
            elements.container.addEventListener('click', (e) => {
                const editButton = e.target.closest('.btn-edit');
                if (editButton) {
                    const item = allColaboradores.find(c => c.id == editButton.dataset.id);
                    showForm(item);
                }
                const deleteButton = e.target.closest('.btn-delete');
                if (deleteButton) { handleDeleteItem(deleteButton.dataset.id); }
            });
        }
    };
    const fetchData = async () => {
        elements.container.innerHTML = `<p>Carregando colaboradores...</p>`;
        try {
            const response = await fetch('api/painel_api.php?module=colaboradores&action=get');
            if(!response.ok) throw new Error('Falha ao carregar dados.');
            allColaboradores = await response.json();
            render(allColaboradores);
        } catch (error) {
            elements.container.innerHTML = `<p class="text-danger">Erro ao carregar os colaboradores.</p>`;
        }
    };
    const render = (colaboradores) => {
        if (!colaboradores || colaboradores.length === 0) {
            elements.container.innerHTML = '<p>Nenhum colaborador encontrado.</p>';
            return;
        }
        const tableHTML = `<table class="table table-hover align-middle">
                <thead><tr><th>Nome</th><th>Cargo</th><th>Login</th><th>Permissões</th>${canEdit ? '<th>Ações</th>' : ''}</tr></thead>
                <tbody>
                    ${colaboradores.map(c => `<tr>
                            <td>${c.nome}</td><td>${c.cargo || '-'}</td><td>${c.login}</td>
                            <td><small>${c.permissoes.length > 0 ? c.permissoes.join(', ') : 'Nenhuma'}</small></td>
                            ${canEdit ? `<td>
                                <button class="btn btn-sm btn-outline-primary btn-edit" data-id="${c.id}"><i class="fas fa-pencil-alt"></i></button>
                                <button class="btn btn-sm btn-outline-danger btn-delete" data-id="${c.id}" ${c.id == 1 ? 'disabled' : ''}><i class="fas fa-trash"></i></button>
                            </td>` : ''}
                        </tr>`).join('')}
                </tbody></table>`;
        elements.container.innerHTML = tableHTML;
    };
    const renderPermissionsForm = () => {
        if(!elements.permissionsContainer) return;
        let html = '';
        for(const modulo in PERMISSOES_DISPONIVEIS) {
            const [ver, editar] = PERMISSOES_DISPONIVEIS[modulo];
            html += `<div class="col-md-4 mb-3"><strong>${modulo}</strong>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="permissoes[]" value="${ver}" id="${ver}"><label class="form-check-label" for="${ver}">Visualizar</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="permissoes[]" value="${editar}" id="${editar}"><label class="form-check-label" for="${editar}">Editar / Gerenciar</label></div>
                </div>`;
        }
        elements.permissionsContainer.innerHTML = html;
    };
    const showForm = (item = null) => {
        if (!canEdit || !elements.formContainer) return;
        elements.form.reset();
        elements.form.querySelector('[name="senha"]').placeholder = item ? 'Deixe em branco para não alterar' : 'Senha obrigatória';
        elements.formTitle.textContent = item ? `Editando: ${item.nome}` : 'Adicionar Novo Colaborador';
        if (item) {
            Object.keys(item).forEach(key => {
                const input = elements.form.querySelector(`[name="${key}"]`);
                if (input) input.value = item[key];
            });
            item.permissoes.forEach(p => {
                const check = elements.form.querySelector(`input[value="${p}"]`);
                if(check) check.checked = true;
            });
        }
        elements.formContainer.style.display = 'block';
        elements.form.scrollIntoView({ behavior: 'smooth' });
    };
    const hideForm = () => { if(elements.formContainer) elements.formContainer.style.display = 'none'; };
    const handleFormSubmit = async (e) => {
        e.preventDefault();
        try {
            const response = await fetch('api/painel_api.php?module=colaboradores&action=save', { method: 'POST', body: new FormData(elements.form) });
            const result = await response.json();
            if (result.success) { hideForm(); fetchData(); }
            else { alert(`Erro: ${result.message}`); }
        } catch (error) { alert('Ocorreu um erro de comunicação.'); }
    };
    const handleDeleteItem = async (itemId) => {
        if (!confirm('Tem certeza que deseja excluir este colaborador? Esta ação não pode ser desfeita.')) return;
        const formData = new FormData();
        formData.append('id', itemId);
        try {
            const response = await fetch('api/painel_api.php?module=colaboradores&action=delete', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) { fetchData(); }
            else { alert(`Erro: ${result.message}`); }
        } catch (error) { alert('Ocorreu um erro de comunicação.'); }
    };
    return { init };
})();

// NOVO MÓDULO DE GERENCIAMENTO DE CUPONS
const CuponsModule = (() => {
    const elements = {
        container: document.getElementById('listaCupons'),
        formContainer: document.getElementById('formularioCupomContainer'),
        form: document.getElementById('formCupom'),
        formTitle: document.getElementById('formTituloCupom'),
        btnNew: document.getElementById('btnNovoCupom'),
        btnCancel: document.getElementById('btnCancelarCupom')
    };
    const canEdit = hasPermission('cupons', 'editar');
    let allCupons = [];

    const init = () => {
        if (!elements.container) return;
        addEventListeners();
        fetchData();
    };

    const addEventListeners = () => {
        if (elements.btnNew) elements.btnNew.addEventListener('click', () => showForm());
        if (elements.btnCancel) elements.btnCancel.addEventListener('click', hideForm);

        if (canEdit) {
            if (elements.form) elements.form.addEventListener('submit', handleFormSubmit);
            elements.container.addEventListener('click', (e) => {
                const editButton = e.target.closest('.btn-edit');
                if (editButton) {
                    const cupom = allCupons.find(c => c.id == editButton.dataset.id);
                    showForm(cupom);
                }
                const deleteButton = e.target.closest('.btn-delete');
                if (deleteButton) { handleDeleteItem(deleteButton.dataset.id); }
            });
        }
    };

    const fetchData = async () => {
        elements.container.innerHTML = '<p>Carregando cupons...</p>';
        try {
            const response = await fetch('api/painel_api.php?module=cupons&action=get');
            if (!response.ok) throw new Error('Falha ao carregar os cupons.');
            allCupons = await response.json();
            render(allCupons);
        } catch (error) {
            elements.container.innerHTML = `<p class="text-danger">Erro ao carregar os cupons.</p>`;
        }
    };

    const render = (cupons) => {
        if (cupons.length === 0) {
            elements.container.innerHTML = '<p>Nenhum cupom encontrado.</p>';
            return;
        }
        const tableHTML = `<table class="table table-hover align-middle">
            <thead><tr><th>Código</th><th>Tipo</th><th>Valor</th><th>Validade</th><th>Status</th>${canEdit ? '<th>Ações</th>' : ''}</tr></thead>
            <tbody>
                ${cupons.map(c => {
                    const desconto = c.tipo_desconto === 'percentual' ? `${c.valor}%` : formatCurrency(c.valor);
                    const validade = c.data_validade ? new Date(c.data_validade + 'T03:00:00Z').toLocaleDateString('pt-BR') : 'Não expira';
                    const status = c.ativo == 1 ? `<span class="badge bg-success">Ativo</span>` : `<span class="badge bg-secondary">Inativo</span>`;
                    const actions = canEdit ? `<td>
                        <button class="btn btn-sm btn-outline-primary btn-edit" data-id="${c.id}"><i class="fas fa-pencil-alt"></i></button>
                        <button class="btn btn-sm btn-outline-danger btn-delete" data-id="${c.id}"><i class="fas fa-trash"></i></button>
                    </td>` : '';

                    return `<tr>
                        <td><strong>${c.codigo}</strong></td>
                        <td>${c.tipo_desconto.charAt(0).toUpperCase() + c.tipo_desconto.slice(1)}</td>
                        <td>${desconto}</td>
                        <td>${validade}</td>
                        <td>${status}</td>
                        ${actions}
                    </tr>`;
                }).join('')}
            </tbody></table>`;
        elements.container.innerHTML = tableHTML;
    };

    const showForm = (cupom = null) => {
        if (!canEdit || !elements.formContainer) return;
        elements.form.reset();
        elements.formTitle.textContent = cupom ? 'Editar Cupom' : 'Adicionar Novo Cupom';
        if (cupom) {
            Object.keys(cupom).forEach(key => {
                const input = elements.form.querySelector(`[name="${key}"]`);
                if (input) {
                    if (input.type === 'checkbox') input.checked = (cupom[key] == 1);
                    else input.value = cupom[key];
                }
            });
        } else {
             elements.form.querySelector('[name="ativo"]').checked = true;
        }
        elements.formContainer.style.display = 'block';
        elements.form.scrollIntoView({ behavior: 'smooth' });
    };

    const hideForm = () => { if (elements.formContainer) elements.formContainer.style.display = 'none'; };

    const handleFormSubmit = async (e) => {
        e.preventDefault();
        try {
            const response = await fetch('api/painel_api.php?module=cupons&action=save', { method: 'POST', body: new FormData(elements.form) });
            const result = await response.json();
            if (result.success) {
                hideForm();
                fetchData();
            } else {
                alert(`Erro: ${result.message}`);
            }
        } catch (error) {
            alert('Ocorreu um erro de comunicação.');
        }
    };

    const handleDeleteItem = async (cupomId) => {
        if (!confirm('Tem certeza que deseja excluir este cupom?')) return;
        const formData = new FormData();
        formData.append('id', cupomId);
        try {
            const response = await fetch('api/painel_api.php?module=cupons&action=delete', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                fetchData();
            } else {
                alert(`Erro: ${result.message}`);
            }
        } catch (error) {
            alert('Ocorreu um erro de comunicação.');
        }
    };

    return { init };
})();

// NOVO MÓDULO DE CONFIGURAÇÕES
const ConfiguracoesModule = (() => {
    const elements = {
        form: document.getElementById('formConfiguracoes')
    };
    const canEdit = hasPermission('configuracoes', 'editar');

    const init = () => {
        if (!elements.form) return;
        if(canEdit) {
            elements.form.addEventListener('submit', handleFormSubmit);
        } else {
            // Desabilita todos os campos se não tiver permissão de edição
            elements.form.querySelectorAll('input, textarea, button').forEach(el => el.disabled = true);
        }
        fetchData();
    };

    const fetchData = async () => {
        try {
            const response = await fetch('api/painel_api.php?module=configuracoes&action=get');
            if (!response.ok) throw new Error('Falha ao carregar as configurações.');
            const result = await response.json();
            if (result.success) {
                populateForm(result.data);
            } else {
                throw new Error(result.message || 'Erro ao buscar configurações.');
            }
        } catch (error) {
            console.error("Erro ao buscar configurações:", error);
            alert('Não foi possível carregar as configurações.');
        }
    };

    const populateForm = (data) => {
        for (const key in data) {
            const input = elements.form.querySelector(`[name="${key}"]`);
            if (input) {
                input.value = data[key];
            }
        }
    };

    const handleFormSubmit = async (e) => {
        e.preventDefault();
        const button = elements.form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = 'Salvando...';

        try {
            const response = await fetch('api/painel_api.php?module=configuracoes&action=save', {
                method: 'POST',
                body: new FormData(elements.form)
            });
            const result = await response.json();
            if (result.success) {
                alert('Configurações salvas com sucesso!');
            } else {
                 alert(`Erro: ${result.message}`);
            }
        } catch (error) {
            alert('Ocorreu um erro de comunicação.');
        } finally {
            button.disabled = false;
            button.textContent = 'Salvar Configurações';
        }
    };

    return { init };
})();