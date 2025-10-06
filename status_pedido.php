<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status do Pedido - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/conta.css">
    <style>
        /* Estilos para a timeline de status */
        .timeline {
            list-style: none;
            padding: 0;
            position: relative;
        }
        .timeline:before {
            content: '';
            position: absolute;
            top: 0;
            bottom: 0;
            left: 40px;
            width: 4px;
            background: #e9ecef;
            border-radius: 2px;
        }
        .timeline-item {
            margin-bottom: 20px;
            position: relative;
            padding-left: 60px;
        }
        .timeline-icon {
            position: absolute;
            left: 25px;
            top: 0;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #adb5bd;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
        }
        .timeline-item.active .timeline-icon {
            background: #6f4c3e; /* Cor primária */
        }
        .timeline-item.active h5 {
            color: #6f4c3e;
            font-weight: bold;
        }
    </style>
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
        <div id="status-container" class="row justify-content-center">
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
        let pedidoId;
        let refreshInterval;

        document.addEventListener('DOMContentLoaded', () => {
            const params = new URLSearchParams(window.location.search);
            pedidoId = params.get('id');

            if (pedidoId) {
                carregarStatusPedido(pedidoId);
                refreshInterval = setInterval(() => carregarStatusPedido(pedidoId), 10000);
            } else {
                exibirErro("O número do pedido não foi fornecido.");
            }
        });

        async function carregarStatusPedido(id) {
            try {
                const response = await fetch(`api/pedido_api.php?action=get_by_id&id=${id}`);
                const result = await response.json();

                if (response.ok && result.success) {
                    renderizarPedido(result.pedido);
                    if (result.pedido.status === 'Finalizado' || result.pedido.status === 'Cancelado') {
                        clearInterval(refreshInterval);
                    }
                } else {
                    throw new Error(result.message || 'Pedido não encontrado.');
                }
            } catch (error) {
                exibirErro("Não conseguimos encontrar o seu pedido. Verifique o número e tente novamente.");
                console.error('Erro ao buscar pedido:', error);
                clearInterval(refreshInterval);
            }
        }

        function renderizarPedido(pedido) {
            const container = document.getElementById('status-container');
            const orderDate = new Date(pedido.data_pedido).toLocaleDateString('pt-BR', { day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
            
            const statusList = ['Pendente', 'Em Preparo', 'Pronto', 'Finalizado'];
            const statusIcons = {
                'Pendente': 'fas fa-receipt',
                'Em Preparo': 'fas fa-blender',
                'Pronto': 'fas fa-bell',
                'Finalizado': 'fas fa-check-circle',
                'Cancelado': 'fas fa-times-circle'
            };

            const currentStatusIndex = statusList.indexOf(pedido.status);
            
            let timelineHTML = '';
            if (pedido.status === 'Cancelado') {
                timelineHTML = `
                    <div class="timeline-item active">
                        <div class="timeline-icon bg-danger"><i class="${statusIcons['Cancelado']}"></i></div>
                        <h5>Pedido Cancelado</h5>
                        <p class="text-muted">Este pedido foi cancelado.</p>
                    </div>`;
            } else {
                statusList.forEach((status, index) => {
                    const isActive = index <= currentStatusIndex;
                    timelineHTML += `
                        <div class="timeline-item ${isActive ? 'active' : ''}">
                            <div class="timeline-icon"><i class="${statusIcons[status]}"></i></div>
                            <h5>${status}</h5>
                            <p class="text-muted">${getFraseStatus(status, isActive)}</p>
                        </div>`;
                });
            }

            container.innerHTML = `
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="mb-0">Pedido #${String(pedido.id).padStart(6, '0')}</h4>
                                <small class="text-muted">Realizado em: ${orderDate}</small>
                            </div>
                            <span id="status-badge" class="badge bg-${getStatusColor(pedido.status)} fs-6">${pedido.status}</span>
                        </div>
                        <div class="card-body">
                            <h5 class="mb-3">Acompanhe seu pedido:</h5>
                            <ul class="timeline">${timelineHTML}</ul>
                            <hr>
                            <p class="mb-2"><strong>Itens do Pedido:</strong></p>
                            <ul class="list-unstyled"><li>${pedido.itens}</li></ul>
                            <hr>
                            <div class="text-end">
                                <h5 class="mb-0">Total: R$ ${parseFloat(pedido.valor_total).toFixed(2).replace('.', ',')}</h5>
                            </div>
                        </div>
                        <div class="card-footer text-center">
                            <a href="Conta.php" class="btn btn-secondary">Voltar para Meus Pedidos</a>
                        </div>
                    </div>
                </div>`;
        }

        function getFraseStatus(status, isActive) {
            if (!isActive) return 'Aguardando...';
            switch(status) {
                case 'Pendente': return 'Recebemos o seu pedido!';
                case 'Em Preparo': return 'Seu pedido já está sendo preparado.';
                case 'Pronto': return 'Seu pedido está pronto para retirada ou saiu para entrega!';
                case 'Finalizado': return 'Seu pedido foi concluído. Obrigado!';
                default: return '';
            }
        }
        
        function getStatusColor(status) {
            const statusColors = { Pendente: 'warning', 'Em Preparo': 'primary', Pronto: 'info', Finalizado: 'success', Cancelado: 'danger' };
            return statusColors[status] || 'dark';
        }

        function exibirErro(mensagem) {
             document.getElementById('status-container').innerHTML = `
                <div class="col-md-8 text-center">
                    <div class="card card-body">
                        <h2 class='text-danger'>Ops!</h2>
                        <p class='lead'>${mensagem}</p>
                        <a href="Conta.php" class="btn btn-primary mt-3" style="background-color: #6f4c3e;">Voltar para Meus Pedidos</a>
                    </div>
                </div>`;
        }
    </script>
</body>
</html>