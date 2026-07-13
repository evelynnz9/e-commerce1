<?php
session_start();
require_once 'config.php';

// Inicializar carrinho se não existir
if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

// Inicializar favoritos se não existir (para o contador)
if (!isset($_SESSION['favoritos'])) {
    $_SESSION['favoritos'] = [];
}

// Processar ações do carrinho
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $produto_id = $_POST['produto_id'] ?? 0;
    $quantidade = $_POST['quantidade'] ?? 1;
    
    if ($acao === 'adicionar') {
        // Buscar produto no banco
        try {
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
                
                $_SESSION['mensagem'] = 'Produto adicionado ao carrinho!';
                $_SESSION['mensagem_tipo'] = 'sucesso';
            }
        } catch (Exception $e) {
            $_SESSION['mensagem'] = 'Erro ao adicionar produto: ' . $e->getMessage();
            $_SESSION['mensagem_tipo'] = 'erro';
        }
        
        header('Location: carrinho.php');
        exit;
    }
    
    if ($acao === 'remover') {
        foreach ($_SESSION['carrinho'] as $key => $item) {
            if ($item['id'] == $produto_id) {
                unset($_SESSION['carrinho'][$key]);
                break;
            }
        }
        $_SESSION['carrinho'] = array_values($_SESSION['carrinho']);
        $_SESSION['mensagem'] = 'Produto removido do carrinho!';
        $_SESSION['mensagem_tipo'] = 'sucesso';
        header('Location: carrinho.php');
        exit;
    }
    
    if ($acao === 'atualizar') {
        foreach ($_SESSION['carrinho'] as &$item) {
            if ($item['id'] == $produto_id) {
                $nova_quantidade = max(1, intval($quantidade));
                $item['quantidade'] = $nova_quantidade;
                break;
            }
        }
        header('Location: carrinho.php');
        exit;
    }
    
    if ($acao === 'limpar') {
        $_SESSION['carrinho'] = [];
        $_SESSION['mensagem'] = 'Carrinho esvaziado!';
        $_SESSION['mensagem_tipo'] = 'sucesso';
        header('Location: carrinho.php');
        exit;
    }
}

// Calcular totais
$total_itens = 0;
$total_preco = 0;
foreach ($_SESSION['carrinho'] as $item) {
    $total_itens += $item['quantidade'];
    $total_preco += $item['preco'] * $item['quantidade'];
}

// Contar favoritos
$total_favoritos = isset($_SESSION['favoritos']) ? count($_SESSION['favoritos']) : 0;

// Mensagem
$mensagem = $_SESSION['mensagem'] ?? '';
$mensagem_tipo = $_SESSION['mensagem_tipo'] ?? '';
unset($_SESSION['mensagem'], $_SESSION['mensagem_tipo']);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrinho - EVENELLA</title>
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

        .logo span {
            color: #000;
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
            margin: 30px 0;
        }

        .section-header h2 {
            color: #B76E79;
            font-size: 28px;
        }

        .section-header h2 i {
            margin-right: 10px;
        }

        .btn-voltar {
            color: #B76E79;
            text-decoration: none;
            font-weight: 500;
            transition: .3s;
        }

        .btn-voltar:hover {
            text-decoration: underline;
        }

        /* Carrinho */
        .cart-container {
            background: #FFF;
            border-radius: 24px;
            border: 1px solid #F0D8DD;
            box-shadow: 0 15px 40px rgba(183, 110, 121, .08);
            padding: 30px;
            margin-bottom: 60px;
        }

        .cart-empty {
            text-align: center;
            padding: 60px 20px;
        }

        .cart-empty i {
            font-size: 80px;
            color: #F8A8B9;
            margin-bottom: 20px;
        }

        .cart-empty h3 {
            color: #B76E79;
            font-size: 24px;
            margin-bottom: 10px;
        }

        .cart-empty p {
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

        .cart-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cart-table th {
            text-align: left;
            padding: 15px 10px;
            color: #B76E79;
            border-bottom: 2px solid #F0D8DD;
            font-weight: 600;
        }

        .cart-table td {
            padding: 15px 10px;
            border-bottom: 1px solid #F0D8DD;
            vertical-align: middle;
        }

        .cart-table tr:last-child td {
            border-bottom: none;
        }

        .cart-item-image {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            overflow: hidden;
            background: #F4ECEB;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cart-item-name {
            color: #B76E79;
            font-weight: 500;
        }

        .cart-item-price {
            color: #B76E79;
            font-weight: bold;
            font-size: 18px;
        }

        .cart-item-quantity {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .cart-item-quantity button {
            width: 32px;
            height: 32px;
            border: 2px solid #F2D8DD;
            background: #FFF;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            color: #B76E79;
            transition: all .3s;
        }

        .cart-item-quantity button:hover {
            background: #F4ECEB;
            border-color: #B76E79;
        }

        .cart-item-quantity input {
            width: 40px;
            text-align: center;
            border: 2px solid #F2D8DD;
            border-radius: 8px;
            padding: 4px;
            font-size: 16px;
        }

        .cart-item-subtotal {
            color: #B76E79;
            font-weight: bold;
            font-size: 18px;
        }

        .btn-remove {
            background: none;
            border: none;
            color: #F8A8B9;
            cursor: pointer;
            font-size: 20px;
            transition: color .3s;
        }

        .btn-remove:hover {
            color: #B76E79;
        }

        .cart-summary {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #F0D8DD;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .cart-summary-left {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn-limpar {
            padding: 10px 20px;
            background: #FDEBED;
            color: #B76E79;
            border: 1px solid #F8A8B9;
            border-radius: 12px;
            cursor: pointer;
            transition: .25s;
        }

        .btn-limpar:hover {
            background: #F8A8B9;
            color: #fff;
        }

        .cart-total {
            text-align: right;
        }

        .cart-total-label {
            color: #8C6F74;
            font-size: 16px;
        }

        .cart-total-value {
            font-size: 32px;
            font-weight: bold;
            color: #B76E79;
        }

        .cart-total-detail {
            color: #8C6F74;
            font-size: 14px;
            margin-top: 5px;
        }

        .btn-finalizar {
            display: inline-block;
            padding: 15px 40px;
            background: #B76E79;
            color: #fff;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 500;
            text-decoration: none;
            transition: .25s;
            margin-top: 15px;
        }

        .btn-finalizar:hover {
            background: #A56069;
            box-shadow: 0 8px 18px rgba(183, 110, 121, .25);
        }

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

        .mensagem i {
            font-size: 20px;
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

            .cart-container {
                padding: 15px;
            }

            .cart-table {
                display: block;
                overflow-x: auto;
            }

            .cart-table th,
            .cart-table td {
                padding: 10px 8px;
                font-size: 14px;
            }

            .cart-item-image {
                width: 50px;
                height: 50px;
            }

            .cart-summary {
                flex-direction: column;
                align-items: stretch;
            }

            .cart-total {
                text-align: center;
            }

            .btn-finalizar {
                width: 100%;
                text-align: center;
            }

            .cart-summary-left {
                justify-content: center;
            }

            .section-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .section-header h2 {
                font-size: 22px;
            }
        }

        @media (max-width: 500px) {
            .cart-table th:nth-child(3),
            .cart-table td:nth-child(3) {
                display: none;
            }

            .cart-item-quantity button {
                width: 28px;
                height: 28px;
                font-size: 14px;
            }

            .cart-item-quantity input {
                width: 30px;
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
                    <a href="pagina_inicial.php" style="text-decoration: none;">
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
                    <!-- FAVORITOS - CORRIGIDO -->
                    <a href="favoritos.php" class="icon-link">
                        <i class="far fa-heart"></i>
                        <span class="cart-count"><?php echo $total_favoritos; ?></span>
                    </a>

                    <!-- CARRINHO -->
                    <a href="carrinho.php" class="icon-link active">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count"><?php echo $total_itens; ?></span>
                    </a>

                    <!-- LOGIN -->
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

    <!-- Carrinho -->
    <main class="container">
        <div class="section-header">
            <h2>
                <i class="fas fa-shopping-cart"></i>
                Meu Carrinho
            </h2>
            <a href="pagina_inicial.php" class="btn-voltar">
                <i class="fas fa-arrow-left"></i> Continuar comprando
            </a>
        </div>

        <div class="cart-container">
            <?php if ($mensagem): ?>
                <div class="mensagem <?php echo $mensagem_tipo; ?>">
                    <i class="fas fa-<?php echo $mensagem_tipo === 'sucesso' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($_SESSION['carrinho'])): ?>
                <div class="cart-empty">
                    <i class="fas fa-shopping-basket"></i>
                    <h3>Seu carrinho está vazio</h3>
                    <p>Que tal dar uma olhada nos nossos produtos?</p>
                    <a href="pagina_inicial.php" class="btn-continuar">
                        <i class="fas fa-shopping-bag"></i> Ver produtos
                    </a>
                </div>
            <?php else: ?>
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th>Nome</th>
                            <th>Preço</th>
                            <th>Quantidade</th>
                            <th>Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_SESSION['carrinho'] as $item): ?>
                            <tr>
                                <td>
                                    <div class="cart-item-image">
                                        <?php 
                                        $imagem = isset($item['imagem']) ? $item['imagem'] : '';
                                        $caminho_imagem = 'uploads/' . $imagem;
                                        
                                        if (!empty($imagem) && file_exists($caminho_imagem)): 
                                        ?>
                                            <img src="<?php echo $caminho_imagem; ?>" alt="<?php echo htmlspecialchars($item['nome']); ?>">
                                        <?php else: ?>
                                            <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80'%3E%3Crect width='80' height='80' fill='%23F4ECEB'/%3E%3Ctext x='40' y='45' font-size='10' text-anchor='middle' fill='%23B76E79' font-family='Arial'%3ESem%20Imagem%3C/text%3E%3C/svg%3E" alt="Sem imagem">
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="cart-item-name"><?php echo htmlspecialchars($item['nome']); ?></div>
                                </td>
                                <td>
                                    <div class="cart-item-price">R$ <?php echo number_format($item['preco'], 2, ',', '.'); ?></div>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;" class="qtd-form">
                                        <input type="hidden" name="acao" value="atualizar">
                                        <input type="hidden" name="produto_id" value="<?php echo $item['id']; ?>">
                                        <div class="cart-item-quantity">
                                            <button type="button" onclick="alterarQuantidade(this, -1)">-</button>
                                            <input type="number" name="quantidade" value="<?php echo $item['quantidade']; ?>" min="1" onchange="this.closest('form').submit();">
                                            <button type="button" onclick="alterarQuantidade(this, 1)">+</button>
                                        </div>
                                    </form>
                                </td>
                                <td>
                                    <div class="cart-item-subtotal">R$ <?php echo number_format($item['preco'] * $item['quantidade'], 2, ',', '.'); ?></div>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="acao" value="remover">
                                        <input type="hidden" name="produto_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="btn-remove" title="Remover produto">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="cart-summary">
                    <div class="cart-summary-left">
                        <form method="POST">
                            <input type="hidden" name="acao" value="limpar">
                            <button type="submit" class="btn-limpar" onclick="return confirm('Tem certeza que deseja esvaziar o carrinho?')">
                                <i class="fas fa-trash-alt"></i> Esvaziar Carrinho
                            </button>
                        </form>
                    </div>
                    <div class="cart-total">
                        <div class="cart-total-label">Total:</div>
                        <div class="cart-total-value">R$ <?php echo number_format($total_preco, 2, ',', '.'); ?></div>
                        <div class="cart-total-detail">
                            <?php echo $total_itens; ?> <?php echo $total_itens > 1 ? 'itens' : 'item'; ?>
                            <?php if ($total_preco >= 100): ?>
                                <br><span style="color: #4CAF50;"><i class="fas fa-truck"></i> Frete Grátis!</span>
                            <?php else: ?>
                                <br>Faltam R$ <?php echo number_format(100 - $total_preco, 2, ',', '.'); ?> para frete grátis
                            <?php endif; ?>
                        </div>
                        <a href="checkout.php" class="btn-finalizar">
                            <i class="fas fa-credit-card"></i> Finalizar Compra
                        </a>
                    </div>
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

    <script>
        // Função para alterar quantidade
        function alterarQuantidade(botao, delta) {
            var input = botao.parentElement.querySelector('input[type="number"]');
            var novoValor = parseInt(input.value) + delta;
            if (novoValor >= 1) {
                input.value = novoValor;
                input.closest('form').submit();
            }
        }

        // Atualizar quantidade automaticamente ao digitar
        document.querySelectorAll('.cart-item-quantity input[type="number"]').forEach(input => {
            input.addEventListener('change', function() {
                if (parseInt(this.value) < 1) {
                    this.value = 1;
                }
                this.closest('form').submit();
            });
        });
    </script>

</body>
</html>