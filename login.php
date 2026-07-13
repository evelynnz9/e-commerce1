<?php
session_start();

// Verificar se o usuário já está logado como cliente
if (isset($_SESSION['cliente_id'])) {
    header('Location: pagina_inicial.php');
    exit;
}

// Incluir configuração do banco de dados
require_once 'config.php';

$erro = '';
$email = '';

// Processar login do cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    
    if (empty($email) || empty($senha)) {
        $erro = 'Por favor, preencha todos os campos.';
    } else {
        try {
            // Buscar usuário pelo email (apenas clientes ativos)
            $sql = "SELECT * FROM usuarios WHERE email = :email AND tipo = 'cliente' AND ativo = 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':email' => $email]);
            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($cliente) {
                if (password_verify($senha, $cliente['senha'])) {
                    $_SESSION['cliente_id'] = $cliente['id'];
                    $_SESSION['cliente_nome'] = $cliente['nome'];
                    $_SESSION['cliente_email'] = $cliente['email'];
                    $_SESSION['cliente_usuario'] = $cliente['usuario'];
                    $_SESSION['cliente_tipo'] = $cliente['tipo'];
                    $_SESSION['cliente_login_time'] = time();

                    session_regenerate_id(true);

                    // Atualizar último login
                    $sql = "UPDATE usuarios SET ultimo_login = NOW() WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':id' => $cliente['id']]);

                    header('Location: pagina_inicial.php');
                    exit;
                } else {
                    $erro = 'Senha incorreta. Tente novamente.';
                }
            } else {
                $erro = 'E-mail não encontrado ou conta inativa.';
            }
        } catch (Exception $e) {
            $erro = 'Erro ao fazer login. Tente novamente.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - EVENELLA</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #F4ECEB;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
            padding: 20px;
        }

        body::before {
            content: "";
            position: absolute;
            width: 320px;
            height: 320px;
            background: #F8A8B9;
            border-radius: 50%;
            filter: blur(120px);
            top: -120px;
            left: -100px;
            opacity: .30;
        }

        body::after {
            content: "";
            position: absolute;
            width: 320px;
            height: 320px;
            background: #FAFFC7;
            border-radius: 50%;
            filter: blur(120px);
            bottom: -120px;
            right: -100px;
            opacity: .45;
        }

        .login-container {
            width: 100%;
            max-width: 430px;
            background: #FFF;
            padding: 45px;
            border-radius: 24px;
            border: 1px solid #F0D8DD;
            box-shadow: 0 15px 40px rgba(183, 110, 121, .12);
            position: relative;
            z-index: 10;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .login-header .logo {
            font-size: 32px;
            font-weight: 700;
            color: #B76E79;
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
        }

        .login-header .logo span {
            color: #000;
        }

        .login-header h1 {
            color: #B76E79;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #8C6F74;
            font-size: 15px;
        }

        .login-header .user-icon {
            font-size: 48px;
            color: #B76E79;
            margin-bottom: 10px;
            display: block;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #B76E79;
            font-size: 15px;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            height: 48px;
            padding: 0 16px;
            border: 2px solid #F2D8DD;
            border-radius: 12px;
            background: #FFF;
            color: #555;
            font-size: 15px;
            transition: .25s;
        }

        .form-group input::placeholder {
            color: #B5A8AA;
        }

        .form-group input:focus {
            outline: none;
            border-color: #B76E79;
            box-shadow: 0 0 0 4px rgba(183, 110, 121, .15);
        }

        .form-group .input-icon {
            position: relative;
        }

        .form-group .input-icon i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #B5A8AA;
            font-size: 18px;
            transition: .25s;
        }

        .form-group .input-icon input {
            padding-left: 45px;
        }

        .form-group .input-icon input:focus ~ i {
            color: #B76E79;
        }

        .btn-login {
            width: 100%;
            height: 50px;
            margin-top: 8px;
            border: none;
            border-radius: 12px;
            background: #B76E79;
            color: #FFF;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: .25s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-login:hover {
            background: #A56069;
            box-shadow: 0 8px 18px rgba(183, 110, 121, .25);
            transform: translateY(-2px);
        }

        .btn-login:active {
            transform: scale(.98);
        }

        .btn-login i {
            font-size: 18px;
        }

        .erro {
            background: #FDEBED;
            color: #B76E79;
            border: 1px solid #F8A8B9;
            padding: 14px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            animation: shake 0.5s ease;
        }

        .erro i {
            font-size: 18px;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        .back-home {
            display: inline-block;
            margin-top: 15px;
            color: #B5A8AA;
            text-decoration: none;
            font-size: 14px;
            transition: .25s;
        }

        .back-home:hover {
            color: #B76E79;
        }

        .back-home i {
            margin-right: 5px;
        }

        .admin-access {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
            padding-top: 15px;
            border-top: 1px solid #F0D8DD;
        }

        .admin-access a {
            color: #8C6F74;
            text-decoration: none;
            transition: .25s;
            font-weight: 500;
        }

        .admin-access a:hover {
            color: #B76E79;
        }

        .admin-access a i {
            margin-right: 6px;
        }

        .register-link {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
            color: #666;
        }

        .register-link a {
            color: #B76E79;
            text-decoration: none;
            font-weight: 600;
            transition: .25s;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 500px) {
            .login-container {
                margin: 20px;
                padding: 30px;
            }

            .login-header h1 {
                font-size: 24px;
            }

            .login-header .user-icon {
                font-size: 36px;
            }
        }
    </style>
</head>
<body>

    <div class="login-container">
        <div class="login-header">
            <i class="fas fa-user-circle user-icon"></i>
            <a href="pagina_inicial.php" class="logo">EVENELLA</a>
            <h1>Login do Cliente</h1>
            <p>Faça login para acessar sua conta</p>
        </div>

        <?php if ($erro): ?>
            <div class="erro">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($erro); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">E-mail</label>
                <div class="input-icon">
                    <input type="email" id="email" name="email"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                           placeholder="Digite seu e-mail" required autofocus>
                    <i class="fas fa-envelope"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="senha">Senha</label>
                <div class="input-icon">
                    <input type="password" id="senha" name="senha" 
                           placeholder="Digite sua senha" required>
                    <i class="fas fa-lock"></i>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i>
                Entrar
            </button>
        </form>

        <div class="register-link">
            Não tem uma conta? <a href="cadastro_cliente.php">Cadastre-se</a>
        </div>

        <div class="admin-access">
            <a href="login_adm.php">
                <i class="fas fa-user-shield"></i> Área Administrativa
            </a>
        </div>

        <a href="pagina_inicial.php" class="back-home">
            <i class="fas fa-arrow-left"></i>
            Voltar para a loja
        </a>
    </div>

    <script>
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const senha = document.getElementById('senha').value.trim();
            
            if (!email || !senha) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos.');
                return false;
            }
            
            if (!email.includes('@') || !email.includes('.')) {
                e.preventDefault();
                alert('Por favor, digite um e-mail válido.');
                return false;
            }
        });

        document.querySelectorAll('.input-icon input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('i').style.color = '#B76E79';
            });
            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.querySelector('i').style.color = '#B5A8AA';
                }
            });
        });
    </script>

</body>
</html>