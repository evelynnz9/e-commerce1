<?php
session_start();

// Verificar se o pedido foi concluído
if (!isset($_GET['pedido']) || !isset($_SESSION['usuario_id'])) {
    header('Location: pagina_inicial.php');
    exit;
}

$pedido_id = $_GET['pedido'];
$usuario_id = $_SESSION['usuario_id'];

// Incluir configuração do banco de dados
require_once 'config.php';

// Buscar informações do pedido
try {
    $sql = "SELECT * FROM pedidos WHERE id = :pedido_id AND usuario_id = :usuario_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':pedido_id' => $pedido_id,
        ':usuario_id' => $usuario_id
    ]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pedido) {
        header('Location: pagina_inicial.php');
        exit;
    }
    
    // Buscar itens do pedido
    $sql = "SELECT pi.*, p.nome, p.imagem 
            FROM pedidos_itens pi 
            JOIN produtos p ON pi.produto_id = p.id 
            WHERE pi.pedido_id = :pedido_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':pedido_id' => $pedido_id]);
    $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    header('Location: pagina_inicial.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compra Finalizada - EVENELLA</title>
    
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

        .success-container {
            max-width: 500px;
            width: 100%;
            background: #FFF;
            padding: 45px;
            border-radius: 24px;
            border: 1px solid #F0D8DD;
            box-shadow: 0 15px 40px rgba(183, 110, 121, .12);
            text-align: center;
            position: relative;
            z-index: 1;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .success-icon {
            font-size: 80px;
            color: #4CAF50;
            margin-bottom: 20px;
        }

        .success-container h1 {
            color: #4CAF50;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .success-container p {
            color: #8C6F74;
            margin-bottom: 20px;
        }

        .order-info {
            background: #F4ECEB;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
        }

        .order-info p {
            margin: 5px 0;
            color: #333;
        }

        .order-info strong {
            color: #B76E79;
        }

        .btn-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn-actions a {
            padding: 14px 30px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 500;
            transition: .3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #B76E79;
            color: #FFF;
        }

        .btn-primary:hover {
            background: #A56069;
            box-shadow: 0 8px 18px rgba(183, 110, 121, .25);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #F4ECEB;
            color: #B76E79;
        }

        .btn-secondary:hover {
            background: #F8A8B9;
            transform: translateY(-2px);
        }

        @media (max-width: 500px) {
            .success-container {
                padding: 30px 20px;
            }

            .btn-actions {
                flex-direction: column;
            }

            .btn-actions a {
                justify-content: center;
            }
        }
    </style>
</head>
<body>

    <div class="success-container">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        
        <h1>Compra Finalizada!</h1>
        <p>Seu pedido foi realizado com sucesso.</p>

        <div class="order-info">
            <p><strong>Número do Pedido:</strong> #<?php echo str_pad($pedido_id, 6, '0', STR_PAD_LEFT); ?></p>
            <p><strong>Total:</strong> R$ <?php echo number_format($pedido['total'], 2, ',', '.'); ?></p>
            <p><strong>Status:</strong> <?php echo ucfirst($pedido['status']); ?></p>
            <p><strong>Data:</strong> <?php echo date('d/m/Y H:i', strtotime($pedido['data_pedido'])); ?></p>
        </div>

        <div class="btn-actions">
            <a href="pagina_inicial.php" class="btn-primary">
                <i class="fas fa-store"></i> Continuar Comprando
            </a>
            <a href="meus_pedidos.php" class="btn-secondary">
                <i class="fas fa-list"></i> Ver Pedidos
            </a>
        </div>
    </div>

</body>
</html>