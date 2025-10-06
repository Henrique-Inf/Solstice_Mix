<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Senha - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <main class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body p-5">
                        <h2 class="text-center mb-4">Crie uma Nova Senha</h2>
                        <form id="resetForm">
                            <div class="mb-3">
                                <label for="code" class="form-label">Código de 6 dígitos</label>
                                <input type="text" class="form-control" id="code" name="code" required maxlength="6">
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Nova Senha</label>
                                <input type="password" class="form-control" id="password" required minlength="6">
                            </div>
                            <div class="mb-3">
                                <label for="confirmPassword" class="form-label">Confirmar Nova Senha</label>
                                <input type="password" class="form-control" id="confirmPassword" required>
                            </div>
                            <div id="message" class="alert" style="display: none;"></div>
                            <button type="submit" class="btn btn-primary w-100">Salvar Nova Senha</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script>
        document.getElementById('resetForm').addEventListener('submit', async function(event) {
            event.preventDefault();
            const code = document.getElementById('code').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const messageDiv = document.getElementById('message');

            if (password !== confirmPassword) {
                messageDiv.className = 'alert alert-danger';
                messageDiv.textContent = 'As senhas não coincidem.';
                messageDiv.style.display = 'block';
                return;
            }

            try {
                 const response = await fetch('api/redefinir_senha_api.php?action=reset_password', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ code: code, senha: password })
                });
                const result = await response.json();

                if(result.success) {
                    messageDiv.className = 'alert alert-success';
                    messageDiv.textContent = 'Senha redefinida com sucesso! Redirecionando para o login...';
                    setTimeout(() => window.location.href = 'Login.php', 3000);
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