<?php
// Inicia a sessão para poder ler os dados dela
session_start();

// Define o cabeçalho da resposta como JSON
header('Content-Type: application/json');

// Verifica se a sessão contém as informações que guardamos no login
if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] === true) {
    // Se sim, envia os dados do usuário de volta para o JavaScript
    echo json_encode([
        'logado' => true,
        'nome' => $_SESSION['usuario_nome'],
        'tipo' => $_SESSION['tipo_usuario'] // 'admin', 'colaborador' ou 'cliente'
    ]);
} else {
    // Se não, informa que não há ninguém logado
    echo json_encode(['logado' => false]);
}
?>