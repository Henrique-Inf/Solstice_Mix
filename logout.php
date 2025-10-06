<?php
// Inicia a sessão
session_start();

// Destrói todas as variáveis da sessão
$_SESSION = array();

// Finalmente, destrói a sessão
session_destroy();

// Redireciona o usuário para a página inicial
header("location: Index.php");
exit;
?>