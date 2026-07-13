<?php
session_start();

// Incluir configuração do banco de dados
require_once 'config.php';

// ============================================
// PROCESSAR ADIÇÃO AO CARRINHO VIA POST
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'adicionar') {
    $produto_id = $_POST['produto_id'] ?? 0;
    $quantidade = $_POST['quantidade'] ?? 1;
    $pagina_atual = $_POST['pagina_atual'] ?? 'pagina_inicial.php';
    
    // Inicializar carrinho se não existir
    if (!isset($_SESSION['carrinho'])) {
        $_SESSION['carrinho'] = [];
    }
    
    try {
        // Buscar produto no banco
        $sql = "SELECT * FROM produtos WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $produto_id]);
        $produto = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($produto) {
            // Verificar se já existe no carrinho
            $encontrado = false;
            foreach ($_SESSION['carrinho'] as &$item) {
                if ($item['id'] == $produto_id) {
                    $item['quantidade'] += $quantidade;
                    $encontrado = true;
                    break;
                }
            }
            
            if (!$encontrado) {
                $_SESSION['carrinho'][] = [
                    'id' => $produto['id'],
                    'nome' => $produto['nome'],
                    'preco' => $produto['preco'],
                    'imagem' => $produto['imagem'] ?? '',
                    'quantidade' => $quantidade
                ];
            }
            
            $_SESSION['mensagem'] = '✅ ' . $produto['nome'] . ' adicionado ao carrinho!';
            $_SESSION['mensagem_tipo'] = 'sucesso';
        }
    } catch (Exception $e) {
        $_SESSION['mensagem'] = '❌ Erro ao adicionar produto!';
        $_SESSION['mensagem_tipo'] = 'erro';
    }
    
    // Redirecionar de volta para a página onde estava
    header('Location: ' . $pagina_atual);
    exit;
}

// Buscar produtos do banco - ORDEM ALEATÓRIA
try {
    $sql = "SELECT * FROM produtos ORDER BY RAND()";
    $stmt = $pdo->query($sql);
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $produtos = [];
    $erro = "Erro ao carregar produtos: " . $e->getMessage();
}

// Verificar se há filtro de categoria
$categoria_filtro = isset($_GET['categoria']) ? trim($_GET['categoria']) : null;
$busca_filtro = isset($_GET['busca']) ? trim($_GET['busca']) : null;

// Filtrar produtos se necessário
$produtos_filtrados = $produtos;

// Filtro por categoria
if ($categoria_filtro) {
    $categoria_filtro_normalizada = strtolower(trim($categoria_filtro));
    $produtos_filtrados = array_filter($produtos, function($p) use ($categoria_filtro_normalizada) {
        if (!isset($p['categoria']) || empty($p['categoria'])) {
            return false;
        }
        $categoria_produto = strtolower(trim($p['categoria']));
        return $categoria_produto === $categoria_filtro_normalizada;
    });
    $produtos_filtrados = array_values($produtos_filtrados);
}

// Filtro por busca
if ($busca_filtro) {
    $busca_filtro = strtolower(trim($busca_filtro));
    $produtos_filtrados = array_filter($produtos_filtrados, function($p) use ($busca_filtro) {
        return strpos(strtolower($p['nome']), $busca_filtro) !== false || 
               strpos(strtolower($p['descricao']), $busca_filtro) !== false;
    });
    $produtos_filtrados = array_values($produtos_filtrados);
}

// Pegar produtos para exibir (8 por página ou todos)
$produtos_exibir = count($produtos_filtrados) > 0 ? array_slice($produtos_filtrados, 0, 8) : [];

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
    <title>EVENELLA</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        /* ============================================
           ESTILOS GERAIS
           ============================================ */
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

        /* Bolhas de fundo */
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

        /* Header */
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

        .logo span {
            color: #000;
        }

        .logo a {
            text-decoration: none;
        }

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

        .nav-menu a.active {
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
            margin: 50px 0 30px;
        }

        .section-header h2 {
            color: #B76E79;
        }

        /* Mensagem Toast */
        .toast-message {
            position: fixed;
            top: 100px;
            right: 30px;
            z-index: 9999;
            padding: 15px 25px;
            border-radius: 12px;
            font-weight: 500;
            animation: slideInRight 0.5s ease;
            max-width: 400px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .toast-message.sucesso {
            background: #E8F5E9;
            color: #2E7D32;
            border: 1px solid #A5D6A7;
        }

        .toast-message.erro {
            background: #FDEBED;
            color: #B76E79;
            border: 1px solid #F8A8B9;
        }

        .toast-message i {
            margin-right: 10px;
            font-size: 18px;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Produtos */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }

        .product-card {
            background: #FFF;
            border-radius: 24px;
            overflow: hidden;
            border: 1px solid #F0D8DD;
            box-shadow: 0 15px 40px rgba(183, 110, 121, .08);
            transition: transform .3s, box-shadow .3s;
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 50px rgba(183, 110, 121, .15);
        }

        .product-image {
            width: 100%;
            height: 300px;
            overflow: hidden;
            background: #F4ECEB;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            transition: transform .3s;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .product-image img[src*="sem-imagem"] {
            object-fit: contain;
            max-width: 60%;
            max-height: 60%;
            opacity: 0.5;
        }

        /* Botão de favoritos */
        .btn-favorito {
            background: rgba(255, 255, 255, 0.9);
            border: none;
            color: #F8A8B9;
            font-size: 28px;
            cursor: pointer;
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 10;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all .3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .btn-favorito:hover {
            background: rgba(255, 255, 255, 1);
            color: #B76E79;
            transform: scale(1.1);
        }

        .btn-favorito i {
            transition: all .3s ease;
        }

        .btn-favorito:hover i {
            transform: scale(1.1);
        }

        .product-info {
            padding: 20px;
        }

        .product-name {
            font-size: 16px;
            margin-bottom: 8px;
            color: #B76E79;
            font-weight: 600;
        }

        .product-description {
            font-size: 14px;
            color: #8C6F74;
            margin-bottom: 12px;
            height: 40px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .product-price {
            font-size: 22px;
            font-weight: bold;
            color: #B76E79;
            display: block;
            margin-bottom: 15px;
        }

        .add-to-cart {
            width: 100%;
            padding: 12px;
            background: #B76E79;
            color: #fff;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: .25s;
            font-size: 14px;
            font-weight: 500;
        }

        .add-to-cart:hover {
            background: #A56069;
            box-shadow: 0 8px 18px rgba(183, 110, 121, .25);
        }

        .add-to-cart:active {
            transform: scale(.98);
        }

        .add-to-cart i {
            margin-right: 8px;
        }

        .no-products {
            grid-column: 1/-1;
            text-align: center;
            padding: 60px 20px;
        }

        .no-products i {
            font-size: 64px;
            color: #F8A8B9;
            margin-bottom: 20px;
        }

        .no-products h3 {
            color: #B76E79;
            margin-bottom: 10px;
        }

        .no-products p {
            color: #8C6F74;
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

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 10px;
        }

        .footer-section ul a {
            color: #8C6F74;
            text-decoration: none;
            transition: color .3s;
        }

        .footer-section ul a:hover {
            color: #B76E79;
        }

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

        .social-links a:hover {
            color: #A56069;
        }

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

            .section-header {
                flex-direction: column;
                gap: 10px;
            }

            .products-grid {
                grid-template-columns: 1fr;
            }

            .product-image {
                height: 250px;
            }

            .toast-message {
                right: 15px;
                left: 15px;
                top: 80px;
                font-size: 14px;
                padding: 12px 18px;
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

                <form class="search-bar" method="GET" action="">
                    <input type="text" name="busca" id="searchInput" placeholder="Buscar produtos..." value="<?php echo isset($_GET['busca']) ? htmlspecialchars($_GET['busca']) : ''; ?>">
                    <button type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>

                <div class="header-icons">
                    <a href="favoritos.php" class="icon-link">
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
                    <li><a href="pagina_inicial.php" <?php echo !isset($_GET['categoria']) ? 'class="active"' : ''; ?>>Todos</a></li>
                    <li><a href="?categoria=Conjuntos" <?php echo isset($_GET['categoria']) && strtolower($_GET['categoria']) === 'conjuntos' ? 'class="active"' : ''; ?>>Conjuntos</a></li>
                    <li><a href="?categoria=Blusas" <?php echo isset($_GET['categoria']) && strtolower($_GET['categoria']) === 'blusas' ? 'class="active"' : ''; ?>>Blusas</a></li>
                    <li><a href="?categoria=Calças" <?php echo isset($_GET['categoria']) && strtolower($_GET['categoria']) === 'calças' ? 'class="active"' : ''; ?>>Calças</a></li>
                    <li><a href="?categoria=Casacos" <?php echo isset($_GET['categoria']) && strtolower($_GET['categoria']) === 'casacos' ? 'class="active"' : ''; ?>>Casacos</a></li>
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

    <!-- Toast Mensagem -->
    <?php if ($mensagem): ?>
        <div class="toast-message <?php echo $mensagem_tipo; ?>" id="toastMessage">
            <i class="fas fa-<?php echo $mensagem_tipo === 'sucesso' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo $mensagem; ?>
        </div>
        <script>
            // Auto desaparecer após 3 segundos
            setTimeout(function() {
                var toast = document.getElementById('toastMessage');
                if (toast) {
                    toast.style.opacity = '0';
                    toast.style.transition = 'opacity 0.5s';
                    setTimeout(function() {
                        toast.remove();
                    }, 500);
                }
            }, 3000);
        </script>
    <?php endif; ?>

    <!-- Products Section -->
    <main class="container">
        <div class="section-header">
            <h2>
                <?php 
                if ($categoria_filtro) {
                    echo "Produtos em " . htmlspecialchars($categoria_filtro);
                } elseif ($busca_filtro) {
                    echo "Resultados para \"" . htmlspecialchars($busca_filtro) . "\"";
                } else {
                    echo "Conheça nossos produtos";
                }
                ?>
            </h2>
        </div>

        <div class="products-grid" id="productsGrid">
            <?php if (count($produtos_exibir) > 0): ?>
                <?php foreach ($produtos_exibir as $produto): ?>
                    <div class="product-card" 
                         data-id="<?php echo $produto['id']; ?>"
                         data-category="<?php echo htmlspecialchars($produto['categoria'] ?? 'Geral'); ?>">
                        
                        <div class="product-image">
                            <?php if (!empty($produto['imagem']) && file_exists('uploads/' . $produto['imagem'])): ?>
                                <img src="uploads/<?php echo $produto['imagem']; ?>" 
                                     alt="<?php echo htmlspecialchars($produto['nome']); ?>"
                                     loading="lazy">
                            <?php else: ?>
                                <img src="uploads/sem-imagem.jpg" alt="Sem imagem" loading="lazy">
                            <?php endif; ?>
                            
                            <!-- BOTÃO DE FAVORITOS -->
                            <form method="POST" action="favoritos.php" style="display: inline;">
                                <input type="hidden" name="acao" value="adicionar">
                                <input type="hidden" name="produto_id" value="<?php echo $produto['id']; ?>">
                                <button type="submit" class="btn-favorito" title="Adicionar aos favoritos">
                                    <i class="far fa-heart"></i>
                                </button>
                            </form>
                        </div>
                        
                        <div class="product-info">
                            <h3 class="product-name"><?php echo htmlspecialchars($produto['nome']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars(substr($produto['descricao'] ?? '', 0, 60)); ?></p>
                            <span class="product-price">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></span>
                            
                            <!-- FORMULÁRIO PARA ADICIONAR AO CARRINHO -->
                            <form method="POST" action="" style="display: inline; width: 100%;">
                                <input type="hidden" name="acao" value="adicionar">
                                <input type="hidden" name="produto_id" value="<?php echo $produto['id']; ?>">
                                <input type="hidden" name="quantidade" value="1">
                                <input type="hidden" name="pagina_atual" value="<?php echo $_SERVER['REQUEST_URI']; ?>">
                                <button type="submit" class="add-to-cart">
                                    <i class="fas fa-shopping-cart"></i>
                                    Adicionar ao Carrinho
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-products">
                    <i class="fas fa-box-open"></i>
                    <h3>Nenhum produto encontrado</h3>
                    <p>
                        <?php 
                        if ($categoria_filtro) {
                            echo "Não há produtos disponíveis na categoria \"" . htmlspecialchars($categoria_filtro) . "\".";
                        } elseif ($busca_filtro) {
                            echo "Nenhum produto encontrado para \"" . htmlspecialchars($busca_filtro) . "\".";
                        } else {
                            echo "Não há produtos disponíveis no momento.";
                        }
                        ?>
                    </p>
                    <?php if ($categoria_filtro || $busca_filtro): ?>
                        <a href="pagina_inicial.php" style="display: inline-block; margin-top: 20px; color: #B76E79; text-decoration: none;">Ver todos os produtos</a>
                    <?php endif; ?>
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