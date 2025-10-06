<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'conexao.php';

// Inclui os arquivos do PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Carrega as classes do PHPMailer
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? 'login';
$data = json_decode(file_get_contents('php://input'), true);

if ($action === 'login') {
    $login = $data['login'] ?? '';
    $senha_digitada = $data['senha'] ?? '';

    if (empty($login) || empty($senha_digitada)) {
        echo json_encode(['success' => false, 'message' => 'Por favor, preencha o login e a senha.']);
        exit();
    }

    try {
        $usuario = null;
        $tipo_usuario = '';

        // Determina a tabela a ser consultada
        if (!filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $stmt = $pdo->prepare("SELECT * FROM colaboradores WHERE login = :login");
            $tipo_usuario = 'colaboradores';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :login");
            $tipo_usuario = 'usuarios';
        }

        $stmt->bindParam(':login', $login);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        // Se não encontrou como colaborador, tenta como usuário (cliente)
        if (!$usuario && $tipo_usuario === 'colaboradores') {
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :login");
            $stmt->bindParam(':login', $login);
            $stmt->execute();
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            $tipo_usuario = 'usuarios';
        }

        // Verifica a senha usando password_verify
        if ($usuario && password_verify($senha_digitada, $usuario['senha'])) {
            
            // Se for colaborador, login direto
            if ($tipo_usuario === 'colaboradores') {
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_logado'] = true;
                $_SESSION['tipo_usuario'] = ($usuario['login'] === 'admin') ? 'admin' : 'colaborador';
                
                $stmt_perm = $pdo->prepare("SELECT permissao FROM permissoes_colaboradores WHERE colaborador_id = ?");
                $stmt_perm->execute([$usuario['id']]);
                $_SESSION['permissoes'] = $stmt_perm->fetchAll(PDO::FETCH_COLUMN);
                
                echo json_encode(['success' => true, 'redirect' => 'teste.php']);
                exit();
            }

            // Se for cliente, continua com 2FA
            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $code_hash = hash('sha256', $code); // Gera o hash do código
            $expires = date("Y-m-d H:i:s", time() + 300); // 5 minutos

            $sql = "UPDATE usuarios SET login_token = ?, login_expires = ? WHERE id = ?";
            $stmt_update = $pdo->prepare($sql);
            $stmt_update->execute([$code_hash, $expires, $usuario['id']]); // Salva o hash

            $mail = new PHPMailer(true);
            try {
                // ... (configurações do PHPMailer - sem alterações)
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'solsticemix@gmail.com';
                $mail->Password   = 'hfptvkcnyabnvfgj';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port       = 465;
                $mail->CharSet    = 'UTF-8';

                $mail->setFrom('solsticemix@gmail.com', 'Solstice Mix');
                $mail->addAddress($usuario['email'], $usuario['nome']);

                $mail->isHTML(true);
                $mail->Subject = 'Seu código de acesso - Solstice Mix';
                $mail->Body    = "Olá, " . htmlspecialchars($usuario['nome']) . "!<br><br>Use o código a seguir para concluir seu login: <h2>{$code}</h2>Este código expira em 5 minutos.";
                
                $mail->send();

                $_SESSION['2fa_user_id'] = $usuario['id'];
                $_SESSION['2fa_user_type'] = 'usuarios';

                echo json_encode(['success' => true, 'two_factor' => true, 'redirect' => 'verificar_login.php']);

            } catch (Exception $e) {
                error_log("PHPMailer Error: {$mail->ErrorInfo}");
                echo json_encode(['success' => false, 'message' => 'Não foi possível enviar o e-mail de verificação. Tente novamente.']);
            }

        } else {
            echo json_encode(['success' => false, 'message' => 'Login ou senha inválidos.']);
        }

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro no servidor: ' . $e->getMessage()]);
    }

} elseif ($action === 'verify_2fa') {
    $code = $data['code'] ?? '';
    $user_id = $_SESSION['2fa_user_id'] ?? null;
    $user_type = $_SESSION['2fa_user_type'] ?? null;

    if (empty($code) || !$user_id || !$user_type) {
        echo json_encode(['success' => false, 'message' => 'Sessão inválida ou código não fornecido.']);
        exit;
    }

    try {
        // Busca o hash do token no banco de dados
        $stmt_token = $pdo->prepare("SELECT login_token FROM {$user_type} WHERE id = ? AND login_expires > NOW()");
        $stmt_token->execute([$user_id]);
        $stored_token_hash = $stmt_token->fetchColumn();

        // Compara o hash do código digitado com o hash salvo
        if ($stored_token_hash && hash_equals($stored_token_hash, hash('sha256', $code))) {
            
            // Busca os dados do usuário para a sessão
            $stmt_user = $pdo->prepare("SELECT * FROM {$user_type} WHERE id = ?");
            $stmt_user->execute([$user_id]);
            $usuario = $stmt_user->fetch(PDO::FETCH_ASSOC);

            // Limpa o token do banco
            $stmt_clear = $pdo->prepare("UPDATE {$user_type} SET login_token = NULL, login_expires = NULL WHERE id = ?");
            $stmt_clear->execute([$user_id]);

            // Limpa a sessão 2FA e cria a sessão de login
            unset($_SESSION['2fa_user_id']);
            unset($_SESSION['2fa_user_type']);

            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_logado'] = true;
            $_SESSION['tipo_usuario'] = 'cliente';
            
            echo json_encode(['success' => true, 'redirect' => 'Index.php']);

        } else {
            echo json_encode(['success' => false, 'message' => 'Código inválido ou expirado.']);
        }

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro de servidor ao verificar o código.']);
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
}
?>