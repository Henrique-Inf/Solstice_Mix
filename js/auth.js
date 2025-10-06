// auth.js - Gerenciador de Sessão e Navbar (Versão com PHP)

// A função principal que é chamada assim que a página carrega
document.addEventListener('DOMContentLoaded', () => {
    updateNavbar();
});

// Esta função agora busca o status do login do servidor (PHP)
async function updateNavbar() {
    const navbarNav = document.querySelector('.navbar-nav');
    if (!navbarNav) return; // Se não houver navbar na página, não faz nada

    let sessionStatus = { logado: false }; // Padrão: usuário deslogado
    try {
        // Usa fetch para chamar nossa API que verifica a sessão
        const response = await fetch('api/verifica_sessao.php');
        sessionStatus = await response.json();
    } catch (error) {
        console.error("Erro ao verificar a sessão:", error);
        // Mantém o status de deslogado se houver erro de comunicação
    }

    // Pega o nome da página atual (ex: Index.php)
    let currentPage = window.location.pathname.split('/').pop() || 'Index.php';

    // Função auxiliar para criar os links da navbar
    const createNavLink = (href, text, iconClass = '') => {
        const li = document.createElement('li');
        li.className = 'nav-item';
        const a = document.createElement('a');
        a.className = 'nav-link';
        if (href === currentPage) {
            a.classList.add('active');
        }
        a.href = href;
        if (iconClass) {
            a.innerHTML = `<i class="${iconClass}"></i>`;
            if (text) a.innerHTML += ` ${text}`;
        } else {
            a.textContent = text;
        }
        li.appendChild(a);
        return li;
    };

    navbarNav.innerHTML = ''; // Limpa a navbar antes de reconstruir

    // Links Padrão (aparecem para todos)
    navbarNav.appendChild(createNavLink('Index.php', 'Início'));
    navbarNav.appendChild(createNavLink('Cardápio.php', 'Cardápio'));

    if (sessionStatus.logado) {
        // --- SE O USUÁRIO ESTIVER LOGADO ---
        const userType = sessionStatus.tipo;
        const userName = sessionStatus.nome.split(' ')[0]; // Pega só o primeiro nome

        if (userType === 'admin' || userType === 'colaborador') {
            // Links para Admin/Colaborador
            navbarNav.appendChild(createNavLink('teste.php', 'Painel Admin'));
            const welcomeLi = document.createElement('li');
            welcomeLi.innerHTML = `<a class="nav-link" href="#">Olá, ${userName}</a>`;
            navbarNav.appendChild(welcomeLi);
        } else if (userType === 'cliente') {
            // Links para Cliente
            navbarNav.appendChild(createNavLink('Carrinho.php', '', 'fa-solid fa-cart-shopping'));
             const dropdownLi = document.createElement('li');
             dropdownLi.className = 'nav-item dropdown';
             dropdownLi.innerHTML = `
                 <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                     Olá, ${userName}
                 </a>
                 <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                     <li><a class="dropdown-item" href="Conta.php">Minha Conta</a></li>
                     <li><hr class="dropdown-divider"></li>
                     <li><a class="dropdown-item" id="logoutButton" href="#">Sair</a></li>
                 </ul>`;
             navbarNav.appendChild(dropdownLi);
        }
        
        // Botão de Sair (para Admin/Colaborador que não têm dropdown)
         if (userType === 'admin' || userType === 'colaborador') {
              const logoutLi = createNavLink('#', 'Sair');
              logoutLi.firstElementChild.id = 'logoutButton';
              navbarNav.appendChild(logoutLi);
         }

    } else {
        // --- SE O USUÁRIO ESTIVER DESLOGADO ---
        navbarNav.appendChild(createNavLink('Login.php', 'Login'));
        navbarNav.appendChild(createNavLink('Carrinho.php', '', 'fa-solid fa-cart-shopping'));
    }

    // Adiciona o evento de clique ao botão de logout, se ele existir
    const logoutButton = document.getElementById('logoutButton');
    if (logoutButton) {
        logoutButton.addEventListener('click', (event) => {
            event.preventDefault();
            // Simplesmente redireciona para uma página de logout que destrói a sessão
            window.location.href = 'logout.php';
        });
    }
}