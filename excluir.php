<?php

// excluir.php - Arquivo para excluir produtos
require_once 'auth_check.php'; // <-- ADICIONE ESTA LINHA
include 'config.php';

// ... restante do código permanece igual ...
// Inclui o arquivo de configuração com a conexão ao banco de dados
include 'config.php';

// Verifica se foi fornecido um ID para exclusão
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = $_GET['id'];

// Buscar dados do produto para obter o nome da imagem
$sql = "SELECT imagem FROM produtos WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$produto = $stmt->fetch(PDO::FETCH_ASSOC);

// Se produto não existir, redireciona
if (!$produto) {
    header('Location: index.php');
    exit;
}

// Processa a confirmação de exclusão
if (isset($_POST['confirmar']) && $_POST['confirmar'] === 'sim') {
    // Excluir o arquivo de imagem do servidor (se existir)
    if ($produto['imagem'] && file_exists('uploads/' . $produto['imagem'])) {
        unlink('uploads/' . $produto['imagem']);
    }

    // Excluir o produto do banco de dados
    $sql = "DELETE FROM produtos WHERE id = ?";
    $stmt = $pdo->prepare($sql);

    if ($stmt->execute([$id])) {
        // Redireciona para a página principal com mensagem de sucesso
        header('Location: index.php?mensagem=excluido');
        exit;
    } else {
        $erro = "Erro ao excluir produto!";
    }
}

// Se cancelou a exclusão
if (isset($_POST['confirmar']) && $_POST['confirmar'] === 'nao') {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Excluir Produto</title>
    <link rel="stylesheet" type="text/css" href="estilo.css"/>
    <style>
        .confirmacao-box {
            background-color: #fff3cd;
            border: 1px solid #ffeeba;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            text-align: center;
        }

        .confirmacao-box h3 {
            color: #856404;
            margin-bottom: 15px;
        }

        .confirmacao-box p {
            color: #856404;
            margin-bottom: 20px;
        }

        .botoes-confirmacao {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn-excluir {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        .btn-excluir:hover {
            background-color: #c82333;
        }

        .btn-cancelar {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-cancelar:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Excluir Produto</h1>

        <?php if (isset($erro)): ?>
            <div class="erro"><?php echo $erro; ?></div>
        <?php endif; ?>

        <div class="confirmacao-box">
            <h3>⚠️ Confirmar exclusão</h3>
            <p>Tem certeza que deseja excluir este produto?</p>
            <p><strong>Esta ação não pode ser desfeita!</strong></p>

            <form method="POST">
                <div class="botoes-confirmacao">
                    <button type="submit" name="confirmar" value="sim" class="btn-excluir">Sim, excluir</button>
                    <button type="submit" name="confirmar" value="nao" class="btn-cancelar">Não, cancelar</button>
                </div>
            </form>
        </div>

        <a href="index.php" class="btn-voltar">← Voltar para a Loja</a>
    </div>
</body>
</html>
