<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Obrigado! - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/navbar.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark"><div class="container"><a class="navbar-brand" href="Index.php"><i class="fas fa-coffee me-2"></i>Solstice Mix</a><button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button><div class="collapse navbar-collapse" id="navbarNav"><ul class="navbar-nav ms-auto"></ul></div></div></nav>
    <main class="container text-center my-5 py-5">
        <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
        <h1 class="display-4 mt-4">Obrigado pelo seu pedido!</h1>
        <p class="lead">Seu pedido foi recebido e está sendo preparado com muito carinho.</p>
        <div class="mt-4">
            <a href="Index.php" class="btn btn-primary" style="background-color: #6f4c3e; border-color: #6f4c3e;">Voltar para a Página Inicial</a>
            
            <?php if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado']): ?>
                <a href="Conta.php" class="btn btn-secondary">Ver Meus Pedidos</a>
            <?php elseif (isset($_SESSION['ultimo_pedido_id'])): ?>
                <a href="status_pedido.php?id=<?php echo $_SESSION['ultimo_pedido_id']; ?>" class="btn btn-secondary">Acompanhar Meu Pedido</a>
            <?php endif; ?>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>