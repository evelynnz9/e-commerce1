<?php
session_start();

// Se já estiver logado, redireciona
if (isset($_SESSION['cliente_id'])) {
    header('Location: pagina_inicial.php');
    exit;
}

// Incluir configuração do banco de dados
require_once 'config.php';

$erro = '';
$sucesso = '';
$nome = '';
$email = '';
$telefone = '';

// Processar cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $telefone = isset($_POST['telefone']) ? trim($_POST['telefone']) : '';
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    $confirmar_senha = isset($_POST['confirmar_senha']) ? $_POST['confirmar_senha'] : '';
    $termos = isset($_POST['termos']) ? true : false;
    
    // Validações
    if (empty($nome) || empty($email) || empty($senha) || empty($confirmar_senha)) {
        $erro = 'Por favor, preencha todos os campos obrigatórios.';
    } elseif (strlen($nome) < 3) {
        $erro = 'O nome deve ter pelo menos 3 caracteres.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Por favor, insira um e-mail válido.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } elseif ($senha !== $confirmar_senha) {
        $erro = 'As senhas não coincidem.';
    } elseif (!$termos) {
        $erro = 'Você deve aceitar os termos de uso.';
    } else {
        try {
            // Verificar se email já existe
            $sql = "SELECT id FROM usuarios WHERE email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':email' => $email]);
            
            if ($stmt->rowCount() > 0) {
                $erro = 'Este e-mail já está cadastrado.';
            } else {
                // Criptografar senha
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                
                // Gerar usuário a partir do email
                $usuario = strtolower(explode('@', $email)[0]);
                
                // Inserir usuário como cliente
                $sql = "INSERT INTO usuarios (nome, email, telefone, usuario, senha, tipo, ativo, data_cadastro) 
                        VALUES (:nome, :email, :telefone, :usuario, :senha, 'cliente', 1, NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':telefone' => $telefone,
                    ':usuario' => $usuario,
                    ':senha' => $senha_hash
                ]);
                
                $sucesso = '✅ Cadastro realizado com sucesso! Você será redirecionado para o login.';
                
                // Limpar campos
                $nome = $email = $telefone = '';
                
                // Redirecionar após 2 segundos
                echo '<meta http-equiv="refresh" content="2;url=login.php">';
            }
        } catch (PDOException $e) {
            $erro = 'Erro no banco de dados: ' . $e->getMessage();
        } catch (Exception $e) {
            $erro = 'Erro ao cadastrar: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro do Cliente - EVENELLA</title>
    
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
            margin-bottom: 30px;
        }

        .cadastro-header .badge-cliente {
            display: inline-block;
            background: #B76E79;
            color: #FFF;
            padding: 4px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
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
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .cadastro-header p {
            color: #8C6F74;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #B76E79;
            font-size: 14px;
            font-weight: 600;
        }

        .form-group label .obrigatorio {
            color: #B76E79;
            font-size: 12px;
        }

        .form-group input {
            width: 100%;
            height: 46px;
            padding: 0 16px;
            border: 2px solid #F2D8DD;
            border-radius: 12px;
            background: #FFF;
            color: #555;
            font-size: 14px;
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
            font-size: 16px;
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

        .termos {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 20px 0;
            padding: 15px;
            background: #F4ECEB;
            border-radius: 12px;
        }

        .termos input[type="checkbox"] {
            width: 18px;
            height: 18px;
            min-width: 18px;
            accent-color: #B76E79;
            margin-top: 2px;
            cursor: pointer;
        }

        .termos label {
            color: #8C6F74;
            font-size: 13px;
            line-height: 1.5;
            cursor: pointer;
        }

        .termos label a {
            color: #B76E79;
            text-decoration: none;
            font-weight: 500;
        }

        .termos label a:hover {
            text-decoration: underline;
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
                font-size: 22px;
            }

            .termos {
                padding: 12px;
            }

            .termos label {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

    <div class="cadastro-container">
        <div class="cadastro-header">
            <span class="badge-cliente">
                <i class="fas fa-user-plus"></i> Área do Cliente
            </span>
            <a href="pagina_inicial.php" class="logo">EVENELLA</a>
            <h1>Crie sua Conta</h1>
            <p>Cadastre-se e comece a comprar agora mesmo</p>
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

        <form method="POST" action="" id="cadastroForm">
            <div class="form-group">
                <label for="nome">Nome Completo <span class="obrigatorio">*</span></label>
                <div class="input-icon">
                    <input type="text" id="nome" name="nome" placeholder="Digite seu nome completo" 
                           value="<?php echo htmlspecialchars($nome); ?>" required>
                    <i class="fas fa-user"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="email">E-mail <span class="obrigatorio">*</span></label>
                <div class="input-icon">
                    <input type="email" id="email" name="email" placeholder="Digite seu e-mail" 
                           value="<?php echo htmlspecialchars($email); ?>" required>
                    <i class="fas fa-envelope"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="telefone">Telefone</label>
                <div class="input-icon">
                    <input type="tel" id="telefone" name="telefone" placeholder="(00) 00000-0000" 
                           value="<?php echo htmlspecialchars($telefone); ?>">
                    <i class="fas fa-phone"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="senha">Senha <span class="obrigatorio">*</span></label>
                <div class="input-icon">
                    <input type="password" id="senha" name="senha" placeholder="Mínimo 6 caracteres" required>
                    <i class="fas fa-lock"></i>
                </div>
                <div class="password-hint">
                    <i class="fas fa-info-circle"></i> A senha deve ter pelo menos 6 caracteres
                </div>
            </div>

            <div class="form-group">
                <label for="confirmar_senha">Confirmar Senha <span class="obrigatorio">*</span></label>
                <div class="input-icon">
                    <input type="password" id="confirmar_senha" name="confirmar_senha" placeholder="Confirme sua senha" required>
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>

            <div class="termos">
                <input type="checkbox" id="termos" name="termos" required>
                <label for="termos">
                    Li e aceito os <a href="#">Termos de Uso</a> e a 
                    <a href="#">Política de Privacidade</a> da EVENELLA.
                </label>
            </div>

            <button type="submit" class="btn-cadastrar">
                <i class="fas fa-user-plus"></i>
                Criar Conta
            </button>
        </form>

        <div class="login-link">
            Já tem uma conta? <a href="login.php">Faça login</a>
        </div>

        <a href="pagina_inicial.php" class="back-home">
            <i class="fas fa-arrow-left"></i>
            Voltar para a loja
        </a>
    </div>

    <script>
        document.getElementById('cadastroForm').addEventListener('submit', function(e) {
            const nome = document.getElementById('nome').value.trim();
            const email = document.getElementById('email').value.trim();
            const senha = document.getElementById('senha').value;
            const confirmar = document.getElementById('confirmar_senha').value;
            const termos = document.getElementById('termos').checked;
            
            if (!nome || !email || !senha || !confirmar) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
                return false;
            }
            
            if (nome.length < 3) {
                e.preventDefault();
                alert('O nome deve ter pelo menos 3 caracteres.');
                return false;
            }
            
            if (!email.includes('@') || !email.includes('.')) {
                e.preventDefault();
                alert('Por favor, insira um e-mail válido.');
                return false;
            }
            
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
            
            if (!termos) {
                e.preventDefault();
                alert('Você deve aceitar os termos de uso.');
                return false;
            }
        });

        // Máscara para telefone
        document.getElementById('telefone').addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 0) {
                if (value.length <= 2) {
                    value = '(' + value;
                } else if (value.length <= 7) {
                    value = '(' + value.substring(0, 2) + ') ' + value.substring(2);
                } else if (value.length <= 11) {
                    value = '(' + value.substring(0, 2) + ') ' + value.substring(2, 6) + '-' + value.substring(6);
                } else {
                    value = '(' + value.substring(0, 2) + ') ' + value.substring(2, 7) + '-' + value.substring(7, 11);
                }
                this.value = value;
            }
        });

        // Mostrar/ocultar senha
        document.querySelectorAll('.input-icon input[type="password"]').forEach(input => {
            const icon = input.parentElement.querySelector('i');
            icon.style.cursor = 'pointer';
            icon.addEventListener('click', function() {
                if (input.type === 'password') {
                    input.type = 'text';
                    this.className = 'fas fa-eye';
                } else {
                    input.type = 'password';
                    this.className = 'fas fa-lock';
                }
            });
        });
    </script>

</body>
</html>