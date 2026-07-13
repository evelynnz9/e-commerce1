<?php
// login_adm.php - Login Administrativo
session_start();

include 'config.php';

// Se já estiver logado como admin, redireciona para a página administrativa
if (isset($_SESSION['admin_logado']) && $_SESSION['admin_logado'] === true) {
    // Verificar se a pasta admin existe, se não criar
    if (!is_dir('admin')) {
        mkdir('admin', 0777, true);
    }
    header('Location: admin/index.php');
    exit;
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    
    if (empty($usuario) || empty($senha)) {
        $erro = 'Por favor, preencha todos os campos.';
    } else {
        try {
            // Buscar usuário no banco de dados
            $sql = "SELECT * FROM usuarios WHERE usuario = :usuario AND tipo = 'admin' AND ativo = 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':usuario' => $usuario]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verificar senha
            if ($user && password_verify($senha, $user['senha'])) {
                $_SESSION['admin_logado'] = true;
                $_SESSION['admin_usuario'] = $user['usuario'];
                $_SESSION['admin_nome'] = $user['nome'];
                $_SESSION['admin_email'] = $user['email'];
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_login_time'] = time();

                session_regenerate_id(true);

                // Verificar se a pasta admin existe
                if (!is_dir('admin')) {
                    mkdir('admin', 0777, true);
                }

                header('Location: admin/index.php');
                exit;
            } else {
                $erro = 'Usuário ou senha incorretos!';
            }
        } catch (PDOException $e) {
            $erro = 'Erro no banco de dados: ' . $e->getMessage();
        } catch (Exception $e) {
            $erro = 'Erro ao fazer login: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrativo - EVENELLA</title>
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
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: "";
            position: absolute;
            width: 400px;
            height: 400px;
            background: #F8A8B9;
            border-radius: 50%;
            filter: blur(150px);
            top: -150px;
            left: -150px;
            opacity: .35;
        }

        body::after {
            content: "";
            position: absolute;
            width: 400px;
            height: 400px;
            background: #FAFFC7;
            border-radius: 50%;
            filter: blur(150px);
            bottom: -150px;
            right: -150px;
            opacity: .40;
        }

        .login-container {
            background: #FFF;
            border-radius: 24px;
            border: 1px solid #F0D8DD;
            box-shadow: 0 20px 60px rgba(183, 110, 121, .15);
            width: 100%;
            max-width: 420px;
            padding: 45px 40px;
            position: relative;
            z-index: 1;
            animation: fadeIn 0.6s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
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

        .login-header .shield-icon {
            font-size: 52px;
            color: #B76E79;
            margin-bottom: 10px;
            display: block;
        }

        .login-header h1 {
            color: #B76E79;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .login-header p {
            color: #8C6F74;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #B76E79;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #F2D8DD;
            border-radius: 12px;
            font-size: 15px;
            transition: all .3s ease;
            background: #FFF;
            color: #555;
        }

        .form-group input::placeholder {
            color: #B5A8AA;
        }

        .form-group input:focus {
            outline: none;
            border-color: #B76E79;
            box-shadow: 0 0 0 4px rgba(183, 110, 121, .12);
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: #B76E79;
            color: #FFF;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all .3s ease;
            margin-top: 5px;
        }

        .btn-login:hover {
            background: #A56069;
            box-shadow: 0 8px 25px rgba(183, 110, 121, .30);
            transform: translateY(-2px);
        }

        .btn-login:active {
            transform: scale(.98);
        }

        .btn-login i {
            margin-right: 8px;
        }

        .erro {
            background: #FDEBED;
            color: #B76E79;
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid #F8A8B9;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
            animation: shake 0.5s ease;
        }

        .erro i {
            margin-right: 8px;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-8px); }
            40% { transform: translateX(8px); }
            60% { transform: translateX(-5px); }
            80% { transform: translateX(5px); }
        }

        .back-home {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #8C6F74;
            text-decoration: none;
            font-size: 14px;
            transition: color .3s;
        }

        .back-home:hover {
            color: #B76E79;
        }

        .back-home i {
            margin-right: 6px;
        }

        .cliente-access {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
            padding-top: 15px;
            border-top: 1px solid #F0D8DD;
        }

        .cliente-access a {
            color: #8C6F74;
            text-decoration: none;
            transition: .25s;
            font-weight: 500;
        }

        .cliente-access a:hover {
            color: #B76E79;
        }

        .cliente-access a i {
            margin-right: 6px;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 25px;
            }

            .login-header h1 {
                font-size: 24px;
            }

            .login-header .shield-icon {
                font-size: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <span class="shield-icon">🛡️</span>
            <h1>Área Administrativa</h1>
            <p>Faça login para gerenciar a loja</p>
        </div>

        <?php if ($erro): ?>
            <div class="erro">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($erro); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="usuario"><i class="fas fa-user"></i> Usuário</label>
                <input type="text" id="usuario" name="usuario" placeholder="Digite seu usuário"
                       value="<?php echo isset($_POST['usuario']) ? htmlspecialchars($_POST['usuario']) : ''; ?>"
                       required autofocus>
            </div>

            <div class="form-group">
                <label for="senha"><i class="fas fa-lock"></i> Senha</label>
                <input type="password" id="senha" name="senha" placeholder="Digite sua senha" required>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Entrar no Sistema
            </button>
        </form>

        <div class="cliente-access">
            <a href="login.php">
                <i class="fas fa-user"></i> Área do Cliente
            </a>
        </div>

        <a href="pagina_inicial.php" class="back-home">
            <i class="fas fa-arrow-left"></i> Voltar para a loja
        </a>
    </div>

    <script>
        document.querySelector('form').addEventListener('submit', function(e) {
            const usuario = document.getElementById('usuario').value.trim();
            const senha = document.getElementById('senha').value.trim();
            
            if (!usuario || !senha) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos.');
                return false;
            }
        });
    </script>
</body>
</html>