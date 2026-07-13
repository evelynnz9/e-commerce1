<?php
session_start();
require_once 'config.php';

// Verificar se o carrinho está vazio
if (empty($_SESSION['carrinho'])) {
    header('Location: carrinho.php');
    exit;
}

// Calcular totais
$total_itens = 0;
$total_preco = 0;
foreach ($_SESSION['carrinho'] as $item) {
    $total_itens += $item['quantidade'];
    $total_preco += $item['preco'] * $item['quantidade'];
}

$frete = ($total_preco >= 100) ? 0 : 15.00;
$total_geral = $total_preco + $frete;

$usuario_nome = $_SESSION['usuario_nome'] ?? '';
$usuario_email = $_SESSION['usuario_email'] ?? '';
$usuario_id = $_SESSION['usuario_id'] ?? null;

$mensagem = '';
$mensagem_tipo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalizar'])) {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = trim($_POST['estado'] ?? '');
    $pagamento = $_POST['pagamento'] ?? '';
    
    $erros = [];
    if (empty($nome)) $erros[] = 'Nome';
    if (empty($email)) $erros[] = 'Email';
    if (empty($endereco)) $erros[] = 'Endereço';
    if (empty($cidade)) $erros[] = 'Cidade';
    if (empty($estado)) $erros[] = 'Estado';
    if (empty($pagamento)) $erros[] = 'Pagamento';
    
    if (!empty($erros)) {
        $mensagem = '❌ Preencha: ' . implode(', ', $erros);
        $mensagem_tipo = 'erro';
    } else {
        try {
            $codigo_rastreio = 'EV' . strtoupper(substr(uniqid(), -8)) . 'BR';
            
            $sql = "INSERT INTO pedidos (usuario_id, nome_cliente, email, endereco, cidade, estado, forma_pagamento, subtotal, frete, total, status, codigo_rastreio, data_pedido) 
                    VALUES (:usuario_id, :nome, :email, :endereco, :cidade, :estado, :pagamento, :subtotal, :frete, :total, 'Aguardando Pagamento', :codigo_rastreio, NOW())";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':usuario_id' => $usuario_id,
                ':nome' => $nome,
                ':email' => $email,
                ':endereco' => $endereco,
                ':cidade' => $cidade,
                ':estado' => $estado,
                ':pagamento' => $pagamento,
                ':subtotal' => $total_preco,
                ':frete' => $frete,
                ':total' => $total_geral,
                ':codigo_rastreio' => $codigo_rastreio
            ]);
            
            $pedido_id = $pdo->lastInsertId();
            
            foreach ($_SESSION['carrinho'] as $item) {
                $sql = "INSERT INTO pedido_itens (pedido_id, produto_id, nome_produto, preco, quantidade, subtotal) 
                        VALUES (:pedido_id, :produto_id, :nome, :preco, :quantidade, :subtotal)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':pedido_id' => $pedido_id,
                    ':produto_id' => $item['id'] ?? null,
                    ':nome' => $item['nome'],
                    ':preco' => $item['preco'],
                    ':quantidade' => $item['quantidade'],
                    ':subtotal' => $item['preco'] * $item['quantidade']
                ]);
            }
            
            $_SESSION['pedido_confirmado'] = [
                'id' => $pedido_id,
                'codigo_rastreio' => $codigo_rastreio,
                'total' => $total_geral,
                'subtotal' => $total_preco,
                'frete' => $frete,
                'itens' => $_SESSION['carrinho'],
                'endereco' => $endereco,
                'cidade' => $cidade,
                'estado' => $estado,
                'pagamento' => $pagamento,
                'nome' => $nome,
                'email' => $email,
                'total_itens' => $total_itens,
                'data' => date('d/m/Y H:i')
            ];
            
            $_SESSION['carrinho'] = [];
            
            // ==============================================
            // REDIRECIONAMENTO POR JAVASCRIPT (MAIS FORTE)
            // ==============================================
            echo '<!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <title>Redirecionando...</title>
                <style>
                    body { font-family: Arial; text-align: center; padding: 50px; background: #F4ECEB; }
                    .loader { border: 8px solid #f3f3f3; border-top: 8px solid #B76E79; border-radius: 50%; width: 60px; height: 60px; animation: spin 1s linear infinite; margin: 20px auto; }
                    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    h2 { color: #B76E79; }
                </style>
            </head>
            <body>
                <h2>✅ Pedido realizado com sucesso!</h2>
                <div class="loader"></div>
                <p>Redirecionando para a página de confirmação...</p>
                <script>
                    setTimeout(function() {
                        window.location.href = "confirmacao.php";
                    }, 1500);
                </script>
            </body>
            </html>';
            exit;
            
        } catch (Exception $e) {
            $mensagem = '❌ Erro: ' . $e->getMessage();
            $mensagem_tipo = 'erro';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - EVENELLA</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
        .logo h1 { color: #e24ab4; font-size: 28px; }
        .logo span { color: #000; }
        .logo a { text-decoration: none; }
        .header-icons {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        .icon-link {
            color: #666;
            font-size: 24px;
            text-decoration: none;
            transition: color .3s;
        }
        .icon-link:hover { color: #B76E79; }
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
        .nav-menu a:hover { color: #B76E79; background: #F4ECEB; }
        .hero {
            background: #B76E79;
            color: #FFF;
            text-align: center;
            padding: 10px;
        }
        .hero-content h2 { font-size: 18px; margin: 0; }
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
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 60px;
        }
        @media (max-width: 992px) {
            .checkout-container { grid-template-columns: 1fr; }
        }
        .checkout-form {
            background: #FFF;
            border-radius: 24px;
            border: 1px solid #F0D8DD;
            box-shadow: 0 15px 40px rgba(183, 110, 121, .08);
            padding: 30px;
        }
        .checkout-form h3 {
            color: #B76E79;
            margin-bottom: 20px;
            font-size: 20px;
        }
        .checkout-form h3 i { margin-right: 10px; }
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #B76E79;
            font-weight: 600;
            font-size: 14px;
        }
        .form-group label .obrigatorio { color: #e74c3c; }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #F2D8DD;
            border-radius: 12px;
            font-size: 15px;
            transition: .25s;
            background: #FFF;
        }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #B76E79;
            box-shadow: 0 0 0 4px rgba(183, 110, 121, .15);
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        @media (max-width: 500px) { .form-row { grid-template-columns: 1fr; } }
        .payment-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        @media (max-width: 500px) {
            .payment-options { grid-template-columns: 1fr; }
        }
        .payment-option {
            padding: 15px;
            border: 2px solid #F2D8DD;
            border-radius: 12px;
            cursor: pointer;
            text-align: center;
            transition: .3s;
            background: #FFF;
        }
        .payment-option:hover {
            border-color: #B76E79;
            background: #FDF5F6;
        }
        .payment-option input[type="radio"] {
            display: none;
        }
        .payment-option.active {
            border-color: #B76E79;
            background: #FDF5F6;
            box-shadow: 0 0 0 3px rgba(183, 110, 121, .2);
        }
        .payment-option i {
            font-size: 28px;
            color: #B76E79;
            display: block;
            margin-bottom: 5px;
        }
        .payment-option span {
            font-size: 14px;
            color: #333;
        }
        .order-summary {
            background: #FFF;
            border-radius: 24px;
            border: 1px solid #F0D8DD;
            box-shadow: 0 15px 40px rgba(183, 110, 121, .08);
            padding: 30px;
            align-self: start;
            position: sticky;
            top: 100px;
        }
        @media (max-width: 992px) {
            .order-summary { position: static; }
        }
        .order-summary h3 {
            color: #B76E79;
            margin-bottom: 20px;
            font-size: 20px;
        }
        .order-summary h3 i { margin-right: 10px; }
        .order-items {
            max-height: 250px;
            overflow-y: auto;
            margin-bottom: 20px;
        }
        .order-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #F0D8DD;
            gap: 15px;
        }
        .order-item:last-child { border-bottom: none; }
        .order-item-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            overflow: hidden;
            background: #F4ECEB;
            flex-shrink: 0;
        }
        .order-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .order-item-info { flex: 1; }
        .order-item-name { font-size: 14px; color: #333; }
        .order-item-qtd { font-size: 12px; color: #8C6F74; }
        .order-item-price { font-weight: bold; color: #B76E79; }
        .order-totals {
            border-top: 2px solid #F0D8DD;
            padding-top: 20px;
        }
        .order-total-line {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            color: #555;
        }
        .order-total-line.frete-gratis {
            color: #4CAF50;
            font-weight: 500;
        }
        .order-total-line.total {
            font-size: 24px;
            font-weight: bold;
            color: #B76E79;
            border-top: 2px solid #F0D8DD;
            padding-top: 15px;
            margin-top: 10px;
        }
        .order-total-line.total span:last-child { color: #B76E79; }
        .btn-finalizar {
            width: 100%;
            padding: 15px;
            background: #B76E79;
            color: #fff;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 600;
            transition: .25s;
            margin-top: 20px;
        }
        .btn-finalizar:hover {
            background: #A56069;
            box-shadow: 0 8px 18px rgba(183, 110, 121, .25);
        }
        .btn-finalizar:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .mensagem {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .mensagem.erro {
            background: #FDEBED;
            color: #B76E79;
            border: 1px solid #F8A8B9;
        }
        .mensagem i { font-size: 20px; }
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
            .nav-menu ul {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            .checkout-form,
            .order-summary {
                padding: 20px;
            }
            .section-header {
                flex-direction: column;
                text-align: center;
            }
            .section-header h2 { font-size: 22px; }
            .order-summary { position: static; }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="pagina_inicial.php">
                        <h1><span>EVENELLA</span></h1>
                    </a>
                </div>
                <div class="header-icons">
                    <a href="#" class="icon-link"><i class="far fa-heart"></i></a>
                    <a href="carrinho.php" class="icon-link"><i class="fas fa-shopping-cart"></i></a>
                    <a href="login.php" class="icon-link"><i class="far fa-user"></i></a>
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

    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h2>Frete Grátis acima de R$100,00</h2>
            </div>
        </div>
    </section>

    <main class="container">
        <div class="section-header">
            <h2><i class="fas fa-credit-card"></i> Finalizar Pedido</h2>
            <a href="carrinho.php" class="btn-voltar">
                <i class="fas fa-arrow-left"></i> Voltar ao carrinho
            </a>
        </div>

        <?php if ($mensagem): ?>
            <div class="mensagem <?php echo $mensagem_tipo; ?>">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <div class="checkout-container">
            <div class="checkout-form">
                <h3><i class="fas fa-user"></i> Dados do Cliente</h3>
                <form method="POST" id="formCheckout">
                    <div class="form-group">
                        <label>Nome completo <span class="obrigatorio">*</span></label>
                        <input type="text" name="nome" required value="<?php echo htmlspecialchars($usuario_nome); ?>">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email <span class="obrigatorio">*</span></label>
                            <input type="email" name="email" required value="<?php echo htmlspecialchars($usuario_email); ?>">
                        </div>
                        <div class="form-group">
                            <label>Telefone</label>
                            <input type="tel" name="telefone" placeholder="(00) 00000-0000">
                        </div>
                    </div>

                    <h3 style="margin-top: 25px;"><i class="fas fa-map-marker-alt"></i> Endereço de Entrega</h3>
                    <div class="form-group">
                        <label>Endereço <span class="obrigatorio">*</span></label>
                        <input type="text" name="endereco" placeholder="Rua, Avenida..." required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Número</label>
                            <input type="text" name="numero" placeholder="123">
                        </div>
                        <div class="form-group">
                            <label>Complemento</label>
                            <input type="text" name="complemento" placeholder="Apto, Bloco...">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Cidade <span class="obrigatorio">*</span></label>
                            <input type="text" name="cidade" required>
                        </div>
                        <div class="form-group">
                            <label>Estado <span class="obrigatorio">*</span></label>
                            <select name="estado" required>
                                <option value="">Selecione</option>
                                <option value="AC">Acre</option>
                                <option value="AL">Alagoas</option>
                                <option value="AP">Amapá</option>
                                <option value="AM">Amazonas</option>
                                <option value="BA">Bahia</option>
                                <option value="CE">Ceará</option>
                                <option value="DF">Distrito Federal</option>
                                <option value="ES">Espírito Santo</option>
                                <option value="GO">Goiás</option>
                                <option value="MA">Maranhão</option>
                                <option value="MT">Mato Grosso</option>
                                <option value="MS">Mato Grosso do Sul</option>
                                <option value="MG">Minas Gerais</option>
                                <option value="PA">Pará</option>
                                <option value="PB">Paraíba</option>
                                <option value="PR">Paraná</option>
                                <option value="PE">Pernambuco</option>
                                <option value="PI">Piauí</option>
                                <option value="RJ">Rio de Janeiro</option>
                                <option value="RN">Rio Grande do Norte</option>
                                <option value="RS">Rio Grande do Sul</option>
                                <option value="RO">Rondônia</option>
                                <option value="RR">Roraima</option>
                                <option value="SC">Santa Catarina</option>
                                <option value="SP">São Paulo</option>
                                <option value="SE">Sergipe</option>
                                <option value="TO">Tocantins</option>
                            </select>
                        </div>
                    </div>

                    <h3 style="margin-top: 25px;"><i class="fas fa-credit-card"></i> Forma de Pagamento <span class="obrigatorio">*</span></h3>
                    <div class="form-group">
                        <div class="payment-options">
                            <label class="payment-option" onclick="selecionarPagamento(this)">
                                <input type="radio" name="pagamento" value="Cartão de Crédito">
                                <i class="fas fa-credit-card"></i>
                                <span>Cartão de Crédito</span>
                            </label>
                            <label class="payment-option" onclick="selecionarPagamento(this)">
                                <input type="radio" name="pagamento" value="Cartão de Débito">
                                <i class="fas fa-credit-card" style="color: #2196F3;"></i>
                                <span>Cartão de Débito</span>
                            </label>
                            <label class="payment-option" onclick="selecionarPagamento(this)">
                                <input type="radio" name="pagamento" value="PIX">
                                <i class="fas fa-qrcode" style="color: #32CD32;"></i>
                                <span>PIX</span>
                            </label>
                            <label class="payment-option" onclick="selecionarPagamento(this)">
                                <input type="radio" name="pagamento" value="Boleto Bancário">
                                <i class="fas fa-barcode" style="color: #FF6B6B;"></i>
                                <span>Boleto Bancário</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" name="finalizar" class="btn-finalizar" id="btnFinalizar">
                        <i class="fas fa-check"></i> Finalizar Pedido
                    </button>
                </form>
            </div>

            <div class="order-summary">
                <h3><i class="fas fa-shopping-bag"></i> Resumo do Pedido</h3>
                <div class="order-items">
                    <?php foreach ($_SESSION['carrinho'] as $item): ?>
                        <div class="order-item">
                            <div class="order-item-image">
                                <?php 
                                $imagem = isset($item['imagem']) ? $item['imagem'] : '';
                                $caminho_imagem = 'uploads/' . $imagem;
                                if (!empty($imagem) && file_exists($caminho_imagem)): 
                                ?>
                                    <img src="<?php echo $caminho_imagem; ?>" alt="<?php echo htmlspecialchars($item['nome']); ?>">
                                <?php else: ?>
                                    <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='50' height='50'%3E%3Crect width='50' height='50' fill='%23F4ECEB'/%3E%3Ctext x='25' y='28' font-size='8' text-anchor='middle' fill='%23B76E79'%3ESem%20Img%3C/text%3E%3C/svg%3E" alt="Sem imagem">
                                <?php endif; ?>
                            </div>
                            <div class="order-item-info">
                                <div class="order-item-name"><?php echo htmlspecialchars($item['nome']); ?></div>
                                <div class="order-item-qtd"><?php echo $item['quantidade']; ?>x</div>
                            </div>
                            <div class="order-item-price">R$ <?php echo number_format($item['preco'] * $item['quantidade'], 2, ',', '.'); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="order-totals">
                    <div class="order-total-line">
                        <span>Subtotal (<?php echo $total_itens; ?> <?php echo $total_itens > 1 ? 'itens' : 'item'; ?>)</span>
                        <span>R$ <?php echo number_format($total_preco, 2, ',', '.'); ?></span>
                    </div>
                    <div class="order-total-line <?php echo ($frete == 0) ? 'frete-gratis' : ''; ?>">
                        <span>Frete</span>
                        <?php if ($frete == 0): ?>
                            <span>Grátis 🎉</span>
                        <?php else: ?>
                            <span>R$ <?php echo number_format($frete, 2, ',', '.'); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($frete > 0): ?>
                        <div style="text-align: center; font-size: 13px; color: #8C6F74; padding: 5px 0;">
                            <i class="fas fa-info-circle"></i> Faltam R$ <?php echo number_format(100 - $total_preco, 2, ',', '.'); ?> para frete grátis
                        </div>
                    <?php endif; ?>
                    <div class="order-total-line total">
                        <span>Total</span>
                        <span>R$ <?php echo number_format($total_geral, 2, ',', '.'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-section">
                    <h4>EVENELLA</h4>
                    <p style="color: #8C6F74; line-height: 1.6;">Moda feminina com conforto e estilo para todos os momentos.</p>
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
        function selecionarPagamento(elemento) {
            document.querySelectorAll('.payment-option').forEach(el => {
                el.classList.remove('active');
            });
            elemento.classList.add('active');
            elemento.querySelector('input[type="radio"]').checked = true;
        }
        document.addEventListener('DOMContentLoaded', function() {
            const primeiraOpcao = document.querySelector('.payment-option');
            if (primeiraOpcao) {
                selecionarPagamento(primeiraOpcao);
            }
        });
    </script>
</body>
</html>