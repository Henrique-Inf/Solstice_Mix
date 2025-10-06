<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Solstice Mix</title>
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
                        <h2 class="text-center mb-4">Login</h2>
                        <form id="loginForm">
                            <div class="mb-3">
                                <label for="loginUser" class="form-label">Login / Email</label>
                                <input type="text" class="form-control" id="loginUser" placeholder="Digite seu login, email ou 'admin'" required>
                            </div>
                            <div class="mb-3">
                                <label for="loginPassword" class="form-label">Senha</label>
                                <input type="password" class="form-control" id="loginPassword" placeholder="Digite 'admin' ou sua senha" required>
                            </div>
                            <div id="errorMessage" class="alert alert-danger" style="display: none;"></div>
                            <button type="submit" class="btn btn-primary w-100 py-2">Entrar</button>
                        </form>
                        <div class="text-center mt-3">
                            <a href="esqueci_senha.php">Esqueci minha senha</a>
                        </div>
                        <hr class="my-4">
                        <p class="text-center">Não tem uma conta? <a href="Cadastro.php">Cadastre-se</a></p>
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
    document.getElementById('loginForm').addEventListener('submit', function(event) {
        event.preventDefault(); 
        
        const userOrEmail = document.getElementById('loginUser').value;
        const pass = document.getElementById('loginPassword').value;
        const errorMessage = document.getElementById('errorMessage');
        errorMessage.style.display = 'none';

        fetch('api/processa_login.php', { // A action=login é o padrão agora
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ 
                login: userOrEmail, 
                senha: pass 
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Se a primeira etapa for um sucesso, redireciona para a página correta
                // que pode ser a de verificação 2FA ou o destino final.
                window.location.href = data.redirect;
            } else {
                errorMessage.textContent = data.message;
                errorMessage.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Erro na requisição:', error);
            errorMessage.textContent = 'Ocorreu um erro de comunicação. Tente novamente.';
            errorMessage.style.display = 'block';
        });
    });
</script>
</body>
</html>