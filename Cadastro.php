<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/cadastro.css">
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
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <h2 class="text-center mb-4">Crie sua conta</h2>
                        <form id="cadastroForm">
                            <div id="alertMessage" class="alert" style="display: none;"></div>
                            <div class="mb-3">
                                <label for="name" class="form-label">Nome Completo</label>
                                <input type="text" class="form-control" id="name" placeholder="Digite seu nome completo" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" placeholder="Digite seu email" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Senha</label>
                                <input type="password" class="form-control" id="password" minlength="6" placeholder="Mínimo de 6 caracteres" required>
                            </div>
                            <div class="mb-3">
                                <label for="confirm-password" class="form-label">Confirmar Senha</label>
                                <input type="password" class="form-control" id="confirm-password" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Cadastrar</button>
                            </div>
                        </form>
                        <hr class="my-4">
                        <p class="text-center">Já tem uma conta? <a href="Login.php">Faça login</a></p>
                    </div>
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
        document.getElementById('cadastroForm').addEventListener('submit', function(event) {
            event.preventDefault(); // Impede o envio padrão do formulário
            
            // Pega os valores dos campos do formulário
            const name = document.getElementById('name').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            const alertMessage = document.getElementById('alertMessage');

            // Limpa mensagens de erro antigas
            alertMessage.style.display = 'none';

            // Validação de senha no lado do cliente (frontend)
            if (password !== confirmPassword) {
                alertMessage.textContent = 'As senhas não coincidem.';
                alertMessage.className = 'alert alert-danger';
                alertMessage.style.display = 'block';
                return; // Para a execução se as senhas não baterem
            }

            // Usa a função 'fetch' para enviar os dados para a nossa API PHP
            fetch('api/processa_cadastro.php', {
                method: 'POST', // Método de envio
                headers: {
                    'Content-Type': 'application/json' // Avisa que estamos enviando JSON
                },
                // Converte os dados do formulário para o formato JSON
                body: JSON.stringify({ 
                    nome: name, 
                    email: email, 
                    senha: password 
                })
            })
            .then(response => response.json()) // Converte a resposta do PHP para um objeto JavaScript
            .then(data => {
                // 'data' é o objeto que o PHP enviou de volta
                if (data.success) {
                    // Se o PHP disse que o cadastro foi um sucesso
                    alertMessage.textContent = 'Cadastro realizado com sucesso! Redirecionando para o login...';
                    alertMessage.className = 'alert alert-success';
                    alertMessage.style.display = 'block';
                    
                    // Espera 2 segundos e redireciona para a página de login
                    setTimeout(() => {
                        window.location.href = 'Login.php';
                    }, 2000);
                } else {
                    // Se o PHP disse que falhou (ex: e-mail já existe)
                    alertMessage.textContent = data.message;
                    alertMessage.className = 'alert alert-danger';
                    alertMessage.style.display = 'block';
                }
            })
            .catch(error => {
                // Se houver um erro de rede/comunicação
                console.error('Erro na requisição:', error);
                alertMessage.textContent = 'Ocorreu um erro de comunicação. Tente novamente.';
                alertMessage.className = 'alert alert-danger';
                alertMessage.style.display = 'block';
            });
        });
    </script>
</body>
</html>