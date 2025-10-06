<?php
session_start();
// Se o usuário não passou pela primeira etapa do login, redireciona para a página de login
if (!isset($_SESSION['2fa_user_id']) || !isset($_SESSION['2fa_user_type'])) {
    header('Location: Login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificação de Login - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <main class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body p-5">
                        <h2 class="text-center mb-4">Verificação em Duas Etapas</h2>
                        <p class="text-center text-muted mb-4">Enviamos um código de 6 dígitos para o seu e-mail. Por favor, insira-o abaixo para continuar.</p>
                        <form id="verifyForm">
                            <div class="mb-3">
                                <label for="login_code" class="form-label">Código de Verificação</label>
                                <input type="text" class="form-control" id="login_code" placeholder="Digite o código de 6 dígitos" required maxlength="6">
                            </div>
                            <div id="message" class="alert" style="display: none;"></div>
                            <button type="submit" class="btn btn-primary w-100 py-2">Verificar e Entrar</button>
                        </form>
                         <div class="text-center mt-3">
                            <a href="Login.php">Voltar para o login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script>
        document.getElementById('verifyForm').addEventListener('submit', async function(event) {
            event.preventDefault();
            const code = document.getElementById('login_code').value;
            const messageDiv = document.getElementById('message');
            messageDiv.style.display = 'none';

            try {
                const response = await fetch('api/processa_login.php?action=verify_2fa', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ code: code })
                });

                const result = await response.json();

                if (result.success) {
                    messageDiv.className = 'alert alert-success';
                    messageDiv.textContent = 'Verificação bem-sucedida! Redirecionando...';
                    messageDiv.style.display = 'block';
                    // Redireciona para a página de destino final (dashboard ou index)
                    setTimeout(() => {
                        window.location.href = result.redirect;
                    }, 1500);
                } else {
                    messageDiv.className = 'alert alert-danger';
                    messageDiv.textContent = result.message;
                    messageDiv.style.display = 'block';
                }
            } catch (error) {
                messageDiv.className = 'alert alert-danger';
                messageDiv.textContent = 'Erro de comunicação com o servidor.';
                messageDiv.style.display = 'block';
            }
        });
    </script>
</body>
</html>