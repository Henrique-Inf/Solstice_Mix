<?php
// Inicia a sessão no topo da página
session_start();

// Verifica se o usuário está logado e pega o nome dele
$usuario_logado = $_SESSION['usuario_logado'] ?? false;
if ($usuario_logado) {
    // Pega o primeiro nome para uma saudação mais amigável
    $nome_usuario = explode(' ', $_SESSION['usuario_nome'])[0];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/index.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="Index.php">
                <i class="fas fa-coffee me-2"></i>Solstice Mix
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto"></ul>
            </div>
        </div>
    </nav>

    <header class="hero-section text-center py-5">
        <div class="container py-5">
            <?php if ($usuario_logado): ?>
                <h1 class="display-4 fw-bold mb-4">Olá, <?php echo htmlspecialchars($nome_usuario); ?>!</h1>
                <p class="lead mb-5">Que bom te ver por aqui. Pronto para um café?</p>
                <a class="btn btn-primary btn-lg me-3" href="Cardápio.php">Ver Cardápio</a>
                <a class="btn btn-outline-light btn-lg" href="Conta.php">Minha Conta</a>
            <?php else: ?>
                <h1 class="display-4 fw-bold mb-4">Bem-vindo ao Solstice Mix!</h1>
                <p class="lead mb-5">Desfrute do melhor café da cidade em um ambiente aconchegante</p>
                <a class="btn btn-primary btn-lg me-3" href="Cardápio.php">Comprar Agora</a>
                <a id="btn-login" class="btn btn-light btn-lg me-3" href="Login.php">Já sou cadastrado</a>
                <a id="btn-cadastro" class="btn btn-outline-light btn-lg" href="Cadastro.php">Cadastre-se</a>
            <?php endif; ?>
        </div>
    </header>
    <main class="container my-5">
        <section class="row align-items-center mb-5">
            <div class="col-lg-6">
                <h2 class="mb-4">Nossa História</h2>
                <p class="lead">Desde 2010 servindo os melhores grãos de café selecionados das melhores regiões do mundo.</p>
                <p>Nosso café é torrado artesanalmente para garantir o máximo de sabor e aroma em cada xícara.</p>
            </div>
            <div class="col-lg-6">
                <img src="Imagenspri/cafe_ex.jpg" alt="Interior da Cafeteria Solstice Mix" class="img-fluid rounded shadow">
            </div>
        </section>

        <section class="mb-5">
            <h2 class="text-center mb-5">Nossos Destaques</h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="Imagenspri/cafe_especial.webp" class="card-img-top" alt="Café Especial em grãos">
                        <div class="card-body">
                            <h5 class="card-title">Café Especial</h5>
                            <p class="card-text">Grãos selecionados de origem única, com notas de chocolate e frutas vermelhas.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="Imagenspri/cp.jpg" class="card-img-top" alt="Cappuccino Cremoso">
                        <div class="card-body">
                            <h5 class="card-title">Cappuccino Cremoso</h5>
                            <p class="card-text">O equilíbrio perfeito entre espresso, leite vaporizado e uma deliciosa camada de espuma.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="Imagenspri/cr.jpg" class="card-img-top" alt="Croissant Artesanal">
                        <div class="card-body">
                            <h5 class="card-title">Croissant Artesanal</h5>
                            <p class="card-text">Feito diariamente com manteiga de qualidade e massa folhada perfeita.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <h5><i class="fas fa-coffee me-2"></i>Solstice Mix</h5>
                    <p>O melhor café da cidade, feito com paixão e dedicação.</p>
                </div>
                <div class="col-md-4 mb-3">
                    <h5>Horário de Funcionamento</h5>
                    <p>Segunda a Sexta: 7h - 20h<br>Sábado e Domingo: 8h - 22h</p>
                </div>
                <div class="col-md-4 mb-3">
                    <h5>Redes Sociais</h5>
                    <a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="text-white"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
            <hr>
            <p class="text-center mb-0">&copy; 2025 Solstice Mix. Todos os direitos reservados.</p>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>