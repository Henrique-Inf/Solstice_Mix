<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cardápio - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/cardapio.css">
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
        <h1 class="text-center mb-5 category-title" style="font-size: 3rem;">Nosso Cardápio</h1>
        <div id="cardapioContainer">
            <p class="text-center">Carregando nosso delicioso cardápio...</p>
        </div>
    </main>
    
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">&copy; 2025 Solstice Mix. Todos os direitos reservados.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/auth.js"></script>
    <script>
        // Função executada quando a página termina de carregar
        document.addEventListener('DOMContentLoaded', () => {
            carregarCardapio();
        });

        // Função para buscar os dados da API e montar o HTML do cardápio
        async function carregarCardapio() {
            const container = document.getElementById('cardapioContainer');
            
            try {
                // Chama a nossa API PHP para buscar os itens
                const response = await fetch('api/cardapio_api.php');
                const cardapioItens = await response.json();

                if (!cardapioItens || cardapioItens.length === 0) {
                    container.innerHTML = '<p class="text-center">Nenhum item disponível no momento. Volte em breve!</p>';
                    return;
                }

                // Agrupa os itens por categoria
                const categorias = cardapioItens.reduce((acc, item) => {
                    (acc[item.categoria] = acc[item.categoria] || []).push(item);
                    return acc;
                }, {});

                // Limpa o container antes de adicionar os novos itens
                container.innerHTML = '';

                // Renderiza cada categoria e seus itens
                for (const categoriaNome in categorias) {
                    const section = document.createElement('section');
                    section.className = 'category-section mb-5';

                    const title = document.createElement('h2');
                    title.className = 'category-title';
                    title.textContent = categoriaNome;
                    section.appendChild(title);

                    const categoryGrid = document.createElement('div');
                    categoryGrid.className = 'category-grid';

                    categorias[categoriaNome].forEach(item => {
                        const card = document.createElement('div');
                        card.className = 'menu-card';
                        
                        card.innerHTML = `
                            <img src="${item.imagem_url || 'Imagenspri/cp.jpg'}" alt="${item.nome}" class="menu-card-img">
                            <div class="menu-card-body">
                                <h3 class="menu-card-title">${item.nome}</h3>
                                <p class="menu-card-description">${item.descricao}</p>
                                <div class="menu-card-footer">
                                    <span class="menu-card-price">R$ ${parseFloat(item.preco_venda).toFixed(2).replace('.', ',')}</span>
                                    <button class="btn-add-cart" data-item-id="${item.id}">
                                        <i class="fas fa-cart-plus"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                        
                        categoryGrid.appendChild(card);
                    });

                    section.appendChild(categoryGrid);
                    container.appendChild(section);
                }
                
                // Adiciona o evento de clique a TODOS os botões de adicionar ao carrinho de uma só vez
                container.querySelectorAll('.btn-add-cart').forEach(button => {
                    button.addEventListener('click', (e) => {
                        const itemId = e.currentTarget.dataset.itemId;
                        adicionarAoCarrinho(itemId, e.currentTarget);
                    });
                });

            } catch (error) {
                console.error('Erro ao carregar o cardápio:', error);
                container.innerHTML = '<p class="text-center text-danger">Ocorreu um erro ao carregar o cardápio. Tente novamente mais tarde.</p>';
            }
        }

        // Função para adicionar um item ao carrinho via API
        async function adicionarAoCarrinho(itemId, botao) {
            const originalIcon = botao.innerHTML;
            
            try {
                // Chama a API do carrinho para adicionar o item
                const response = await fetch('api/carrinho_api.php?action=add', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: itemId })
                });

                const result = await response.json();

                if (result.success) {
                    // Animação de sucesso no botão
                    botao.innerHTML = '<i class="fas fa-check"></i>';
                    botao.classList.add('added');
                    setTimeout(() => {
                        botao.innerHTML = originalIcon;
                        botao.classList.remove('added');
                    }, 1500);
                } else {
                    alert(result.message || 'Não foi possível adicionar o item.');
                }

            } catch (error) {
                console.error('Erro ao adicionar ao carrinho:', error);
                alert('Ocorreu um erro de comunicação.');
            }
        }
    </script>
</body>
</html>