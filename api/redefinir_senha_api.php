<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

require_once 'conexao.php';
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';
$data = json_decode(file_get_contents('php://input'), true);

switch ($action) {
    case 'request_reset':
        $loginOrEmail = $data['login'] ?? '';
        if (empty($loginOrEmail)) {
            echo json_encode(['success' => false, 'message' => 'Por favor, informe o e-mail.']);
            exit;
        }

        try {
            $user = null;
            $stmt = $pdo->prepare("SELECT id, email, nome FROM usuarios WHERE email = ?");
            $stmt->execute([$loginOrEmail]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                echo json_encode(['success' => false, 'message' => 'Nenhum cliente encontrado com este e-mail.']);
                exit;
            }

            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $code_hash = hash('sha256', $code); // Gera o hash do código
            $expires = date("Y-m-d H:i:s", time() + 600); // 10 minutos

            $sql = "UPDATE usuarios SET reset_token = ?, reset_expires = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$code_hash, $expires, $user['id']]); // Salva o hash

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
                $mail->addAddress($user['email'], $user['nome']);

                $mail->isHTML(true);
                $mail->Subject = 'Seu código de recuperação de senha - Solstice Mix';
                $mail->Body    = "Olá, " . htmlspecialchars($user['nome']) . "!<br><br>Seu código para redefinir a senha é: <h2>{$code}</h2>Este código expira em 10 minutos.";
                $mail->send();
                
                echo json_encode(['success' => true, 'message' => 'Um código de 6 dígitos foi enviado para o seu e-mail.']);

            } catch (Exception $e) {
                error_log("PHPMailer Error: {$mail->ErrorInfo}");
                echo json_encode(['success' => false, 'message' => 'Não foi possível enviar o e-mail.']);
            }

        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro no servidor: ' . $e->getMessage()]);
        }
        break;

    case 'reset_password':
        $code = $data['code'] ?? '';
        $senha = $data['senha'] ?? '';

        if (empty($code) || empty($senha)) {
            echo json_encode(['success' => false, 'message' => 'O código e a nova senha são obrigatórios.']);
            exit;
        }
        
        if (strlen($senha) < 6) {
             echo json_encode(['success' => false, 'message' => 'A nova senha deve ter no mínimo 6 caracteres.']);
             exit;
        }

        try {
            $code_hash = hash('sha256', $code); // Gera o hash do código para a busca
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE reset_token = ? AND reset_expires > NOW()");
            $stmt->execute([$code_hash]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                echo json_encode(['success' => false, 'message' => 'Código inválido ou expirado.']);
                exit;
            }
            
            $nova_senha_hash = password_hash($senha, PASSWORD_DEFAULT); // Gera o hash da nova senha
            
            $sql = "UPDATE usuarios SET senha = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nova_senha_hash, $user['id']]);

            echo json_encode(['success' => true, 'message' => 'Senha redefinida com sucesso.']);

        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro no servidor: ' . $e->getMessage()]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
        break;
}
?>