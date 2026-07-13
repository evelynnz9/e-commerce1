<?php
session_start();

// Se já estiver logado, redireciona
if (isset($_SESSION['admin_logado']) && $_SESSION['admin_logado'] === true) {
    header('Location: index.php');
    exit;
}

// Incluir configuração do banco de dados
include 'config.php';

$erro = '';
$sucesso = '';
$nome = '';
$usuario = '';
$email = '';

// Processar cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
    $usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    $confirmar_senha = isset($_POST['confirmar_senha']) ? $_POST['confirmar_senha'] : '';
    
    // Validações
    if (empty($nome) || empty($usuario) || empty($email) || empty($senha) || empty($confirmar_senha)) {
        $erro = 'Por favor, preencha todos os campos.';
    } elseif (strlen($usuario) < 3) {
        $erro = 'O usuário deve ter pelo menos 3 caracteres.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } elseif ($senha !== $confirmar_senha) {
        $erro = 'As senhas não coincidem.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Por favor, insira um e-mail válido.';
    } else {
        try {
            // Verificar se usuário já existe
            $sql = "SELECT id FROM usuarios WHERE usuario = :usuario OR email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':usuario' => $usuario,
                ':email' => $email
            ]);
            
            if ($stmt->rowCount() > 0) {
                $erro = 'Usuário ou e-mail já cadastrado.';
            } else {
                // Criptografar senha
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                
                // Inserir usuário
                $sql = "INSERT INTO usuarios (nome, usuario, email, senha) 
                        VALUES (:nome, :usuario, :email, :senha)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nome' => $nome,
                    ':usuario' => $usuario,
                    ':email' => $email,
                    ':senha' => $senha_hash
                ]);
                
                $sucesso = 'Cadastro realizado com sucesso! Você será redirecionado para o login.';
                
                // Limpar campos
                $nome = $usuario = $email = '';
                
                // Redirecionar após 2 segundos
                echo '<meta http-equiv="refresh" content="2;url=login.php">';
            }
        } catch (Exception $e) {
            $erro = 'Erro ao cadastrar. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - EVENELLA</title>
    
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

        /* Bolhas de fundo */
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

        .cadastro-container {
            width: 100%;
            max-width: 450px;
            background: #FFF;
            padding: 45px;
            border-radius: 24px;
            border: 1px solid #F0D8DD;
            box-shadow: 0 15px 40px rgba(183, 110, 121, .12);
            position: relative;
            z-index: 10;
            animation: fadeIn 0.5s ease;
            max-height: 95vh;
            overflow-y: auto;
        }

        .cadastro-container::-webkit-scrollbar {
            width: 6px;
        }

        .cadastro-container::-webkit-scrollbar-track {
            background: #F4ECEB;
            border-radius: 10px;
        }

        .cadastro-container::-webkit-scrollbar-thumb {
            background: #B76E79;
            border-radius: 10px;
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

        .cadastro-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .cadastro-header .logo {
            font-size: 32px;
            font-weight: 700;
            color: #B76E79;
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
        }

        .cadastro-header .logo span {
            color: #000;
        }

        .cadastro-header h1 {
            color: #B76E79;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .cadastro-header p {
            color: #8C6F74;
            font-size: 15px;
        }

        .cadastro-header .cadastro-icon {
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

        .form-group label .obrigatorio {
            color: #B76E79;
            font-size: 12px;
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

        .form-group .password-hint {
            font-size: 12px;
            color: #B5A8AA;
            margin-top: 4px;
        }

        .form-group .password-hint i {
            margin-right: 4px;
        }

        .btn-cadastrar {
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

        .btn-cadastrar:hover {
            background: #A56069;
            box-shadow: 0 8px 18px rgba(183, 110, 121, .25);
            transform: translateY(-2px);
        }

        .btn-cadastrar:active {
            transform: scale(.98);
        }

        .btn-cadastrar i {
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
        }

        .erro i {
            font-size: 18px;
        }

        .sucesso {
            background: #E8F5E9;
            color: #2E7D32;
            border: 1px solid #A5D6A7;
            padding: 14px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .sucesso i {
            font-size: 18px;
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #F0D8DD;
            color: #8C6F74;
            font-size: 14px;
        }

        .login-link a {
            color: #B76E79;
            text-decoration: none;
            font-weight: 600;
            transition: .25s;
        }

        .login-link a:hover {
            color: #A56069;
            text-decoration: underline;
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

        @media (max-width: 500px) {
            .cadastro-container {
                padding: 30px 20px;
                margin: 10px;
            }

            .cadastro-header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>

    <div class="cadastro-container">
        <div class="cadastro-header">
            <i class="fas fa-user-plus cadastro-icon"></i>
            <a href="index.php" class="logo">EVENELLA</a>
            <h1>Criar Conta</h1>
            <p>Cadastre-se para acessar a área administrativa</p>
        </div>

        <?php if ($erro): ?>
            <div class="erro">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($erro); ?>
            </div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <div class="sucesso">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($sucesso); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="nome">Nome Completo <span class="obrigatorio">*</span></label>
                <div class="input-icon">
                    <input type="text" id="nome" name="nome" 
                           value="<?php echo htmlspecialchars($nome); ?>"
                           placeholder="Digite seu nome completo" required>
                    <i class="fas fa-user"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="usuario">Usuário <span class="obrigatorio">*</span></label>
                <div class="input-icon">
                    <input type="text" id="usuario" name="usuario" 
                           value="<?php echo htmlspecialchars($usuario); ?>"
                           placeholder="Digite um nome de usuário" required>
                    <i class="fas fa-user-tag"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="email">E-mail <span class="obrigatorio">*</span></label>
                <div class="input-icon">
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($email); ?>"
                           placeholder="Digite seu e-mail" required>
                    <i class="fas fa-envelope"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="senha">Senha <span class="obrigatorio">*</span></label>
                <div class="input-icon">
                    <input type="password" id="senha" name="senha" 
                           placeholder="Mínimo 6 caracteres" required>
                    <i class="fas fa-lock"></i>
                </div>
                <div class="password-hint">
                    <i class="fas fa-info-circle"></i> A senha deve ter pelo menos 6 caracteres
                </div>
            </div>

            <div class="form-group">
                <label for="confirmar_senha">Confirmar Senha <span class="obrigatorio">*</span></label>
                <div class="input-icon">
                    <input type="password" id="confirmar_senha" name="confirmar_senha" 
                           placeholder="Confirme sua senha" required>
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>

            <button type="submit" class="btn-cadastrar">
                <i class="fas fa-user-plus"></i>
                Cadastrar
            </button>
        </form>

        <div class="login-link">
            Já tem uma conta? <a href="login.php">Faça login</a>
        </div>

        <a href="index.php" class="back-home">
            <i class="fas fa-arrow-left"></i>
            Voltar para a loja
        </a>
    </div>

    <script>
        document.querySelector('form').addEventListener('submit', function(e) {
            const senha = document.getElementById('senha').value;
            const confirmar = document.getElementById('confirmar_senha').value;
            
            if (senha.length < 6) {
                e.preventDefault();
                alert('A senha deve ter pelo menos 6 caracteres.');
                return false;
            }
            
            if (senha !== confirmar) {
                e.preventDefault();
                alert('As senhas não coincidem.');
                return false;
            }
        });

        // Mostrar/ocultar senha (opcional)
        document.querySelectorAll('input[type="password"]').forEach(input => {
            input.addEventListener('input', function() {
                if (this.value.length > 0) {
                    this.style.borderColor = '#B76E79';
                } else {
                    this.style.borderColor = '#F2D8DD';
                }
            });
        });
    </script>

</body>
</html>