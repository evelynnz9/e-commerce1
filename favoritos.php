<?php
session_start();
require_once 'config.php';

// Verificar se usuário está logado
if (!isset($_SESSION['cliente_id'])) {
    header('Location: login.php');
    exit;
}

$usuario_id = $_SESSION['cliente_id'];

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $produto_id = $_POST['produto_id'] ?? 0;
    
    if ($acao === 'remover') {
        try {
            $sql = "DELETE FROM favoritos WHERE usuario_id = :usuario_id AND produto_id = :produto_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':usuario_id' => $usuario_id, ':produto_id' => $produto_id]);
            $_SESSION['mensagem'] = '✅ Produto removido dos favoritos!';
            $_SESSION['mensagem_tipo'] = 'sucesso';
        } catch (Exception $e) {
            $_SESSION['mensagem'] = '❌ Erro ao remover dos favoritos!';
            $_SESSION['mensagem_tipo'] = 'erro';
        }
        header('Location: favoritos.php');
        exit;
    }
    
    if ($acao === 'adicionar') {
        try {
            // Verificar se já existe
            $sql = "SELECT * FROM favoritos WHERE usuario_id = :usuario_id AND produto_id = :produto_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':usuario_id' => $usuario_id, ':produto_id' => $produto_id]);
            
            if ($stmt->rowCount() == 0) {
                $sql = "INSERT INTO favoritos (usuario_id, produto_id, data_adicao) VALUES (:usuario_id, :produto_id, NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':usuario_id' => $usuario_id, ':produto_id' => $produto_id]);
                $_SESSION['mensagem'] = '✅ Produto adicionado aos favoritos!';
                $_SESSION['mensagem_tipo'] = 'sucesso';
            } else {
                $_SESSION['mensagem'] = 'ℹ️ Produto já está nos favoritos!';
                $_SESSION['mensagem_tipo'] = 'info';
            }
        } catch (Exception $e) {
            $_SESSION['mensagem'] = '❌ Erro ao adicionar aos favoritos!';
            $_SESSION['mensagem_tipo'] = 'erro';
        }
        header('Location: favoritos.php');
        exit;
    }
}

// Buscar favoritos do usuário
try {
    $sql = "SELECT p.*, f.data_adicao 
            FROM favoritos f 
            INNER JOIN produtos p ON f.produto_id = p.id 
            WHERE f.usuario_id = :usuario_id 
            ORDER BY f.data_adicao DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':usuario_id' => $usuario_id]);
    $favoritos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $favoritos = [];
    $erro = "Erro ao carregar favoritos: " . $e->getMessage();
}

// Calcular total de itens no carrinho
$total_itens = 0;
if (isset($_SESSION['carrinho'])) {
    foreach ($_SESSION['carrinho'] as $item) {
        $total_itens += $item['quantidade'];
    }
}

// Recuperar mensagem
$mensagem = $_SESSION['mensagem'] ?? '';
$mensagem_tipo = $_SESSION['mensagem_tipo'] ?? '';
unset($_SESSION['mensagem'], $_SESSION['mensagem_tipo']);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Favoritos - EVENELLA</title>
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
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: "";
            position: fixed;
            width: 320px;
            height: 320px;
            background: #F8A8B9;
            border-radius: 50%;
            filter: blur(120px);
            top: -120px;
            left: -100px;
            opacity: .30;
            z-index: 0;
        }

        body::after {
            content: "";
            position: fixed;
            width: 320px;
            height: 320px;
            background: #FAFFC7;
            border-radius: 50%;
            filter: blur(120px);
            bottom: -120px;
            right: -100px;
            opacity: .45;
            z-index: 0;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            padding: 0 20px;
            position: relative;
            z-index: 1;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 5px rgba(0,0,0,.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            flex-wrap: wrap;
        }

        .logo h1 {
            color: #e24ab4;
            font-size: 28px;
        }
        .logo span { color: #000; }
        .logo a { text-decoration: none; }

        .search-bar {
            display: flex;
            flex: 1;
            max-width: 500px;
            margin: 0 20px;
        }

        .search-bar input {
            flex: 1;
            padding: 12px;
            border: 2px solid #F2D8DD;
            border-radius: 12px 0 0 12px;
            background: #FFF;
            color: #555;
            font-size: 15px;
            transition: .25s;
        }

        .search-bar input:focus {
            outline: none;
            border-color: #B76E79;
            box-shadow: 0 0 0 4px rgba(183, 110, 121, .15);
        }

        .search-bar button {
            background: #B76E79;
            color: #fff;
            border: none;
            padding: 12px 20px;
            cursor: pointer;
            border-radius: 0 12px 12px 0;
            transition: .25s;
        }

        .search-bar button:hover {
            background: #A56069;
        }

        .header-icons {
            display: flex;
            gap: 20px;
            position: relative;
            align-items: center;
        }

        .icon-link {
            color: #666;
            font-size: 24px;
            text-decoration: none;
            position: relative;
            transition: color .3s;
        }

        .icon-link:hover {
            color: #B76E79;
        }

        .icon-link.active {
            color: #B76E79;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -12px;
            background: #B76E79;
            color: #fff;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            min-width: 18px;
            text-align: center;
        }

        .nav-menu ul {
            display: flex;
            justify-content: center;
            list-style: none;
            gap: 30px;
            padding: 20px 0;
            flex-wrap: wrap;
        }

        .nav-menu a {
            text-decoration: none;
            color: #000;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 12px;
            transition: all .3s;
        }

        .nav-menu a:hover {
            color: #B76E79;
            background: #F4ECEB;
        }

        .hero {
            background: #B76E79;
            color: #FFF;
            text-align: center;
            padding: 10px;
        }

        .hero-content h2 {
            font-size: 18px;
            margin: 0;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 30px 0;
            flex-wrap: wrap;
            gap: 15px;
        }

        .section-header h2 {
            color: #B76E79;
            font-size: 28px;
        }
        .section-header h2 i { margin-right: 10px; }

        .btn-voltar {
            color: #B76E79;
            text-decoration: none;
            font-weight: 500;
            transition: .3s;
        }
        .btn-voltar:hover { text-decoration: underline; }

        .mensagem {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mensagem.sucesso {
            background: #E8F5E9;
            color: #2E7D32;
            border: 1px solid #A5D6A7;
        }

        .mensagem.erro {
            background: #FDEBED;
            color: #B76E79;
            border: 1px solid #F8A8B9;
        }

        .mensagem.info {
            background: #CCE5FF;
            color: #004085;
            border: 1px solid #B8DAFF;
        }

        .mensagem i {
            font-size: 20px;
        }

        .favoritos-container {
            background: #FFF;
            border-radius: 24px;
            border: 1px solid #F0D8DD;
            box-shadow: 0 15px 40px rgba(183, 110, 121, .08);
            padding: 30px;
            margin-bottom: 60px;
        }

        .favoritos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
        }

        .favorito-card {
            background: #FFF;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #F0D8DD;
            transition: transform .3s, box-shadow .3s;
            position: relative;
        }

        .favorito-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(183, 110, 121, .15);
        }

        .favorito-image {
            width: 100%;
            height: 250px;
            overflow: hidden;
            background: #F4ECEB;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .favorito-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            transition: transform .3s;
        }

        .favorito-card:hover .favorito-image img {
            transform: scale(1.05);
        }

        .favorito-image img[src*="sem-imagem"] {
            object-fit: contain;
            max-width: 60%;
            max-height: 60%;
            opacity: 0.5;
        }

        .favorito-info {
            padding: 20px;
        }

        .favorito-nome {
            font-size: 16px;
            margin-bottom: 8px;
            color: #B76E79;
            font-weight: 600;
        }

        .favorito-descricao {
            font-size: 14px;
            color: #8C6F74;
            margin-bottom: 10px;
            height: 40px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .favorito-preco {
            font-size: 22px;
            font-weight: bold;
            color: #B76E79;
            display: block;
            margin-bottom: 15px;
        }

        .favorito-actions {
            display: flex;
            gap: 10px;
        }

        .btn-add-cart {
            flex: 1;
            padding: 10px;
            background: #B76E79;
            color: #fff;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: .25s;
            font-size: 14px;
            font-weight: 500;
        }

        .btn-add-cart:hover {
            background: #A56069;
            box-shadow: 0 8px 18px rgba(183, 110, 121, .25);
        }

        .btn-add-cart i {
            margin-right: 6px;
        }

        .btn-remove-fav {
            padding: 10px 15px;
            background: #FDEBED;
            color: #B76E79;
            border: 1px solid #F8A8B9;
            border-radius: 12px;
            cursor: pointer;
            transition: .25s;
            font-size: 14px;
        }

        .btn-remove-fav:hover {
            background: #F8A8B9;
            color: #fff;
        }

        .btn-remove-fav i {
            margin-right: 4px;
        }

        .favorito-data {
            font-size: 12px;
            color: #B5A8AA;
            margin-top: 10px;
        }

        .vazio {
            text-align: center;
            padding: 60px 20px;
        }

        .vazio i {
            font-size: 80px;
            color: #F8A8B9;
            margin-bottom: 20px;
        }

        .vazio h3 {
            color: #B76E79;
            font-size: 24px;
            margin-bottom: 10px;
        }

        .vazio p {
            color: #8C6F74;
            margin-bottom: 20px;
        }

        .btn-continuar {
            display: inline-block;
            padding: 12px 30px;
            background: #B76E79;
            color: #fff;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            transition: .25s;
        }

        .btn-continuar:hover {
            background: #A56069;
            box-shadow: 0 8px 18px rgba(183, 110, 121, .25);
        }

        .footer {
            background: #FFF;
            padding: 60px 0 20px;
            margin-top: 60px;
            border-top: 1px solid #F0D8DD;
            position: relative;
            z-index: 1;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
        }

        .footer-section h4 {
            margin-bottom: 20px;
            color: #B76E79;
        }
        .footer-section ul { list-style: none; }
        .footer-section ul li { margin-bottom: 10px; }
        .footer-section ul a {
            color: #8C6F74;
            text-decoration: none;
            transition: color .3s;
        }
        .footer-section ul a:hover { color: #B76E79; }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        .social-links a {
            color: #B76E79;
            font-size: 20px;
            transition: color .3s;
        }
        .social-links a:hover { color: #A56069; }

        .payment-methods {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        .payment-methods i {
            font-size: 30px;
            color: #B5A8AA;
        }

        .footer-bottom {
            text-align: center;
            border-top: 1px solid #F0D8DD;
            padding-top: 20px;
            margin-top: 20px;
            color: #8C6F74;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }

            .search-bar {
                width: 100%;
                margin: 0;
            }

            .nav-menu ul {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }

            .favoritos-container {
                padding: 15px;
            }

            .favoritos-grid {
                grid-template-columns: 1fr 1fr;
            }

            .section-header {
                flex-direction: column;
                text-align: center;
            }

            .section-header h2 {
                font-size: 22px;
            }
        }

        @media (max-width: 500px) {
            .favoritos-grid {
                grid-template-columns: 1fr;
            }

            .favorito-actions {
                flex-direction: column;
            }

            .btn-remove-fav {
                text-align: center;
            }
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="pagina_inicial.php">
                        <h1><span>EVENELLA</span></h1>
                    </a>
                </div>

                <form class="search-bar" method="GET" action="pagina_inicial.php">
                    <input type="text" name="busca" placeholder="Buscar produtos...">
                    <button type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>

                <div class="header-icons">
                    <a href="favoritos.php" class="icon-link active">
                        <i class="fas fa-heart"></i>
                    </a>

                    <a href="carrinho.php" class="icon-link">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count"><?php echo $total_itens; ?></span>
                    </a>

                    <a href="login.php" class="icon-link" title="Fazer Login">
                        <i class="far fa-user"></i>
                    </a>
                </div>
            </div>

            <nav class="nav-menu">
                <ul>
                    <li><a href="pagina_inicial.php">Todos</a></li>
                    <li><a href="pagina_inicial.php?categoria=Conjuntos">Conjuntos</a></li>
                    <li><a href="pagina_inicial.php?categoria=Blusas">Blusas</a></li>
                    <li><a href="pagina_inicial.php?categoria=Calças">Calças</a></li>
                    <li><a href="pagina_inicial.php?categoria=Casacos">Casacos</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h2>Frete Grátis acima de R$100,00</h2>
            </div>
        </div>
    </section>

    <!-- Favoritos -->
    <main class="container">
        <div class="section-header">
            <h2>
                <i class="fas fa-heart"></i>
                Meus Favoritos
            </h2>
            <a href="pagina_inicial.php" class="btn-voltar">
                <i class="fas fa-arrow-left"></i> Continuar Comprando
            </a>
        </div>

        <?php if ($mensagem): ?>
            <div class="mensagem <?php echo $mensagem_tipo; ?>">
                <i class="fas fa-<?php echo $mensagem_tipo === 'sucesso' ? 'check-circle' : ($mensagem_tipo === 'info' ? 'info-circle' : 'exclamation-circle'); ?>"></i>
                <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <div class="favoritos-container">
            <?php if (empty($favoritos)): ?>
                <div class="vazio">
                    <i class="fas fa-heart"></i>
                    <h3>Você ainda não tem favoritos</h3>
                    <p>Comece a salvar seus produtos favoritos clicando no ♥️ nos produtos!</p>
                    <a href="pagina_inicial.php" class="btn-continuar">
                        <i class="fas fa-shopping-bag"></i> Ver produtos
                    </a>
                </div>
            <?php else: ?>
                <div class="favoritos-grid">
                    <?php foreach ($favoritos as $produto): ?>
                        <div class="favorito-card">
                            <div class="favorito-image">
                                <?php if (!empty($produto['imagem']) && file_exists('uploads/' . $produto['imagem'])): ?>
                                    <img src="uploads/<?php echo $produto['imagem']; ?>" 
                                         alt="<?php echo htmlspecialchars($produto['nome']); ?>"
                                         loading="lazy">
                                <?php else: ?>
                                    <img src="uploads/sem-imagem.jpg" alt="Sem imagem" loading="lazy">
                                <?php endif; ?>
                            </div>

                            <div class="favorito-info">
                                <h3 class="favorito-nome"><?php echo htmlspecialchars($produto['nome']); ?></h3>
                                <p class="favorito-descricao"><?php echo htmlspecialchars(substr($produto['descricao'] ?? '', 0, 60)); ?></p>
                                <span class="favorito-preco">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></span>

                                <div class="favorito-actions">
                                    <form method="POST" action="carrinho.php" style="flex: 1;">
                                        <input type="hidden" name="acao" value="adicionar">
                                        <input type="hidden" name="produto_id" value="<?php echo $produto['id']; ?>">
                                        <input type="hidden" name="quantidade" value="1">
                                        <button type="submit" class="btn-add-cart">
                                            <i class="fas fa-shopping-cart"></i> Adicionar ao Carrinho
                                        </button>
                                    </form>

                                    <form method="POST" action="">
                                        <input type="hidden" name="acao" value="remover">
                                        <input type="hidden" name="produto_id" value="<?php echo $produto['id']; ?>">
                                        <button type="submit" class="btn-remove-fav" title="Remover dos favoritos">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>

                                <div class="favorito-data">
                                    <i class="far fa-calendar-alt"></i> Adicionado em <?php echo date('d/m/Y', strtotime($produto['data_adicao'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-section">
                    <h4>EVENELLA</h4>
                    <p style="color: #8C6F74; line-height: 1.6;">
                        Moda feminina com conforto e estilo para todos os momentos.
                    </p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                        <a href="#"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>

                <div class="footer-section">
                    <h4>Institucional</h4>
                    <ul>
                        <li><a href="#">Sobre nós</a></li>
                        <li><a href="#">Política de privacidade</a></li>
                        <li><a href="#">Termos de uso</a></li>
                        <li><a href="#">Trocas e devoluções</a></li>
                    </ul>
                </div>

                <div class="footer-section">
                    <h4>Atendimento</h4>
                    <ul>
                        <li><a href="#">Fale conosco</a></li>
                        <li><a href="#">Dúvidas frequentes</a></li>
                        <li><a href="#">Entregas</a></li>
                        <li><a href="#">Formas de pagamento</a></li>
                    </ul>
                </div>

                <div class="footer-section">
                    <h4>Pagamento</h4>
                    <div class="payment-methods">
                        <i class="fab fa-cc-visa"></i>
                        <i class="fab fa-cc-mastercard"></i>
                        <i class="fab fa-cc-amex"></i>
                        <i class="fab fa-cc-paypal"></i>
                        <i class="fas fa-barcode"></i>
                        <i class="fas fa-credit-card"></i>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> EVENELLA - Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

</body>
</html>