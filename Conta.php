<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minha Conta - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/conta.css">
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

    <main class="container my-5">
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title mb-4">Detalhes da Conta</h4>
                        <p class="mb-2"><strong>Nome:</strong> <span id="user-name">Carregando...</span></p>
                        <p><strong>Email:</strong> <span id="user-email">Carregando...</span></p>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <h4>Histórico de Pedidos</h4>
                <div id="order-history-container">
                    <p>Carregando histórico...</p>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-dark text-white py-4 mt-auto">
        <div class="container text-center">
            <p class="mb-0">&copy; 2025 Solstice Mix. Todos os direitos reservados.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/auth.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const sessionResponse = await fetch('api/verifica_sessao.php');
            const session = await sessionResponse.json();

            if (!session.logado || session.tipo !== 'cliente') {
                window.location.href = 'Login.php';
                return;
            }

            document.getElementById('user-name').textContent = session.nome;
            // Assumindo que o e-mail não vem na sessão, você pode adicionar uma chamada à API para buscá-lo se necessário
            document.getElementById('user-email').textContent = 'Email não disponível'; 

            displayOrderHistory();
        });

        async function displayOrderHistory() {
            const historyContainer = document.getElementById('order-history-container');
            
            try {
                const response = await fetch('api/pedido_api.php?action=get_history');
                const result = await response.json();

                if (!result.success || result.pedidos.length === 0) {
                    historyContainer.innerHTML = '<div class="card card-body text-center"><p class="mb-0">Você ainda não fez nenhum pedido.</p></div>';
                    return;
                }
                
                let historyHTML = '';
                result.pedidos.forEach(order => {
                    const orderDate = new Date(order.data_pedido).toLocaleDateString('pt-BR', { day: '2-digit', month: 'long', year: 'numeric' });
                    const statusColors = { Pendente: 'warning', 'Em Preparo': 'primary', Pronto: 'info', Finalizado: 'success', Cancelado: 'danger' };
                    
                    // Botão de acompanhamento condicional
                    let trackButton = '';
                    if (order.status !== 'Finalizado' && order.status !== 'Cancelado') {
                        trackButton = `<a href="status_pedido.php?id=${order.id}" class="btn btn-sm btn-primary" style="background-color: #6f4c3e;">Acompanhar</a>`;
                    }

                    historyHTML += `
                        <div class="card order-card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>Pedido #${String(order.id).padStart(6, '0')}</strong>
                                    <br><small>${orderDate}</small>
                                </div>
                                <span class="badge bg-${statusColors[order.status] || 'dark'}">${order.status}</span>
                            </div>
                            <div class="card-body">
                                <p class="mb-1"><strong>Itens:</strong> ${order.itens}</p>
                                <hr>
                                <div class="d-flex justify-content-end align-items-center">
                                    ${trackButton}
                                    <p class="h5 mb-0 ms-3">Total: R$ ${parseFloat(order.valor_total).toFixed(2).replace('.', ',')}</p>
                                </div>
                            </div>
                        </div>
                    `;
                });

                historyContainer.innerHTML = historyHTML;

            } catch(error) {
                historyContainer.innerHTML = '<div class="alert alert-danger">Ocorreu um erro ao buscar seu histórico de pedidos.</div>';
                console.error("Erro ao buscar histórico:", error);
            }
        }
    </script>
</body>
</html>