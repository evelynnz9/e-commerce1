<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['pedido_confirmado'])) {
    header('Location: pagina_inicial.php');
    exit;
}

$pedido = $_SESSION['pedido_confirmado'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido Confirmado - EVENELLA</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #F4ECEB;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            max-width: 700px;
            width: 100%;
            background: #FFF;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            text-align: center;
        }
        .icone {
            width: 100px;
            height: 100px;
            background: #E8F5E9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 50px;
            color: #4CAF50;
        }
        h1 {
            color: #2E7D32;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .subtitle {
            color: #888;
            font-size: 16px;
            margin-bottom: 20px;
        }
        .status {
            display: inline-block;
            background: #E8F5E9;
            color: #2E7D32;
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .box {
            background: #F9F5F6;
            padding: 15px;
            border-radius: 10px;
            margin: 10px 0;
        }
        .box .label {
            font-size: 12px;
            color: #888;
            text-transform: uppercase;
        }
        .box .value {
            font-size: 20px;
            font-weight: 700;
            color: #B76E79;
        }
        .box.rastreio {
            background: #FFF8E1;
        }
        .box.rastreio .value {
            color: #F57F17;
        }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px;
            margin: 15px 0;
        }
        .grid .item {
            background: #F9F5F6;
            padding: 10px;
            border-radius: 8px;
        }
        .grid .item .label {
            font-size: 11px;
            color: #888;
            text-transform: uppercase;
        }
        .grid .item .value {
            font-size: 14px;
            font-weight: 600;
            color: #333;
        }
        .produtos {
            text-align: left;
            margin: 15px 0;
            padding-top: 15px;
            border-top: 2px solid #F0D8DD;
        }
        .produto {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #F4ECEB;
        }
        .totais {
            background: #F9F5F6;
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0;
        }
        .linha {
            display: flex;
            justify-content: space-between;
            padding: 3px 0;
        }
        .linha.total {
            font-size: 20px;
            font-weight: 700;
            color: #B76E79;
            border-top: 2px solid #ddd;
            padding-top: 10px;
            margin-top: 5px;
        }
        .email-msg {
            background: #E3F2FD;
            padding: 10px;
            border-radius: 8px;
            color: #1565C0;
            margin: 15px 0;
        }
        .botoes {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: .3s;
        }
        .btn-primary {
            background: #B76E79;
            color: #FFF;
        }
        .btn-primary:hover {
            background: #A56069;
        }
        .btn-success {
            background: #4CAF50;
            color: #FFF;
        }
        .btn-success:hover {
            background: #388E3C;
        }
        .btn-outline {
            background: transparent;
            color: #B76E79;
            border: 2px solid #B76E79;
        }
        .btn-outline:hover {
            background: #B76E79;
            color: #FFF;
        }
        @media (max-width: 500px) {
            .container { padding: 20px; }
            .grid { grid-template-columns: 1fr; }
            .btn { width: 100%; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="icone">
        <i class="fas fa-check"></i>
    </div>

    <h1>Pedido Confirmado! 🎉</h1>
    <p class="subtitle">Obrigado por comprar na EVENELLA</p>

    <div class="status">
        <i class="fas fa-check-circle"></i> Pedido realizado com sucesso!
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin: 15px 0;">
        <div class="box">
            <div class="label">Número do Pedido</div>
            <div class="value">#<?php echo str_pad($pedido['id'], 6, '0', STR_PAD_LEFT); ?></div>
        </div>
        <div class="box rastreio">
            <div class="label">📦 Código de Rastreio</div>
            <div class="value"><?php echo htmlspecialchars($pedido['codigo_rastreio']); ?></div>
        </div>
    </div>

    <div class="grid">
        <div class="item">
            <div class="label">📅 Data</div>
            <div class="value"><?php echo $pedido['data']; ?></div>
        </div>
        <div class="item">
            <div class="label">💳 Pagamento</div>
            <div class="value"><?php echo htmlspecialchars($pedido['pagamento']); ?></div>
        </div>
        <div class="item">
            <div class="label">📍 Entrega</div>
            <div class="value"><?php echo htmlspecialchars($pedido['cidade'] . '/' . $pedido['estado']); ?></div>
        </div>
    </div>

    <div class="produtos">
        <h3 style="color: #B76E79; font-size: 15px; margin-bottom: 10px;">
            <i class="fas fa-shopping-bag"></i> Produtos (<?php echo $pedido['total_itens']; ?> itens)
        </h3>
        <?php foreach ($pedido['itens'] as $item): ?>
            <div class="produto">
                <span><?php echo htmlspecialchars($item['nome']); ?> <small style="color:#888;">x<?php echo $item['quantidade']; ?></small></span>
                <span style="font-weight:600;color:#B76E79;">R$ <?php echo number_format($item['preco'] * $item['quantidade'], 2, ',', '.'); ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="totais">
        <div class="linha">
            <span>Subtotal</span>
            <span>R$ <?php echo number_format($pedido['subtotal'], 2, ',', '.'); ?></span>
        </div>
        <div class="linha" style="<?php echo ($pedido['frete'] == 0) ? 'color:#4CAF50;' : ''; ?>">
            <span>Frete</span>
            <span><?php echo ($pedido['frete'] == 0) ? 'Grátis 🎉' : 'R$ ' . number_format($pedido['frete'], 2, ',', '.'); ?></span>
        </div>
        <div class="linha total">
            <span>Total</span>
            <span>R$ <?php echo number_format($pedido['total'], 2, ',', '.'); ?></span>
        </div>
    </div>

    <div class="email-msg">
        <i class="fas fa-envelope"></i>
        Enviamos os detalhes para <strong><?php echo htmlspecialchars($pedido['email']); ?></strong>
    </div>

    <!-- BOTÕES -->
   
        <a href="pagina_inicial.php" class="btn btn-outline">
            <i class="fas fa-shopping-bag"></i> Comprar Mais
        </a>
    </div>
</div>

</body>
</html>