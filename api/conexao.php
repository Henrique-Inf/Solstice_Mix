<?php
// api/conexao.php

// Variáveis para conexão
$servidor = "localhost";
$usuario = "root";
$senha = "";
$banco = "solstice_mix"; // Certifique-se que o nome do banco está correto

// Tratamento de erro
try {
    // Cria a conexão usando PDO
    $pdo = new PDO("mysql:dbname=$banco;host=$servidor;charset=utf8", $usuario, $senha);
    
    // Configura o PDO para lançar exceções em caso de erro
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    // Em caso de erro na conexão, encerra o script e exibe uma mensagem genérica.
    // Isso evita expor detalhes sensíveis do erro.
    die("Erro ao conectar com o banco de dados: " . $e->getMessage());
}
?>