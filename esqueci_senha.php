<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/login.css">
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
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body p-5">
                        <h2 class="text-center mb-4">Recuperar Senha</h2>
                        <p class="text-center text-muted mb-4">Digite seu e-mail ou login e enviaremos um código de 6 dígitos para redefinir sua senha.</p>
                        <form id="recoverForm">
                            <div class="mb-3">
                                <label for="loginOrEmail" class="form-label">Login ou Email</label>
                                <input type="text" class="form-control" id="loginOrEmail" placeholder="Digite seu login ou email" required>
                            </div>
                            <div id="message" class="alert" style="display: none;"></div>
                            <button type="submit" class="btn btn-primary w-100 py-2">Enviar Código de Recuperação</button>
                        </form>
                        <hr class="my-4">
                        <p class="text-center">Lembrou a senha? <a href="Login.php">Faça login</a></p>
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
        document.getElementById('recoverForm').addEventListener('submit', async function(event) {
            event.preventDefault();
            const loginOrEmail = document.getElementById('loginOrEmail').value;
            const messageDiv = document.getElementById('message');
            
            try {
                const response = await fetch('api/redefinir_senha_api.php?action=request_reset', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ login: loginOrEmail })
                });

                const result = await response.json();

                if (result.success) {
                    messageDiv.className = 'alert alert-success';
                    messageDiv.textContent = result.message; // Exibe a mensagem de sucesso da API
                    // Redireciona para a página de redefinição
                    setTimeout(() => {
                         window.location.href = `redefinir_senha.php?email=${encodeURIComponent(loginOrEmail)}`;
                    }, 2000);
                } else {
                    messageDiv.className = 'alert alert-danger';
                    messageDiv.textContent = result.message;
                }
                messageDiv.style.display = 'block';

            } catch (error) {
                messageDiv.className = 'alert alert-danger';
                messageDiv.textContent = 'Erro de comunicação com o servidor.';
                messageDiv.style.display = 'block';
            }
        });
    </script>
</body>
</html>