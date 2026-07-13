<?php
// index.php - Página principal com proteção de acesso
require_once 'auth_check.php';
include 'config.php';

// Buscar produtos do banco
$sql = "SELECT * FROM produtos ORDER BY data_cadastro DESC";
$stmt = $pdo->query($sql);
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="estilo.css"/>
    <title>Loja de Produtos - Admin</title>
    
</head>
<body>
    <div class="container">
        <!-- Barra superior com informações do admin -->
        <div class="top-bar">
            <div>
                <strong>🛍️ Sistema de Gerenciamento de Produtos</strong>
            </div>
            <div class="user-info">
                <span class="user-name">👤 <?php echo htmlspecialchars($_SESSION['admin_usuario']); ?></span>
                <a href="logout.php" class="btn-logout" onclick="return confirm('Deseja realmente sair?');">🚪 Sair</a>
            </div>
        </div>

        <header>
            <h1>Loja de Produtos</h1>
        </header>

        <!-- Exibe mensagem de sucesso -->
        <?php if (isset($_GET['mensagem'])): ?>
            <?php if ($_GET['mensagem'] === 'excluido'): ?>
                <div class="mensagem-sucesso">
                    ✅ Produto excluído com sucesso!
                </div>
            <?php elseif ($_GET['mensagem'] === 'cadastrado'): ?>
                <div class="mensagem-sucesso">
                    ✅ Produto cadastrado com sucesso!
                </div>
            <?php elseif ($_GET['mensagem'] === 'atualizado'): ?>
                <div class="mensagem-sucesso">
                    ✅ Produto atualizado com sucesso!
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <a href="adicionar.php" class="btn-adicionar">➕ Adicionar Novo Produto</a>

        <div class="produtos-grid">
            <?php if (count($produtos) > 0): ?>
                <?php foreach ($produtos as $produto): ?>
                    <div class="produto-card">
                        <?php if ($produto['imagem'] && file_exists('uploads/' . $produto['imagem'])): ?>
                            <img src="uploads/<?php echo $produto['imagem']; ?>"
                                 alt="<?php echo htmlspecialchars($produto['nome']); ?>"
                                 class="produto-imagem">
                        <?php else: ?>
                            <img src="uploads/sem-imagem.jpg" alt="Sem imagem" class="produto-imagem">
                        <?php endif; ?>

                        <div class="produto-nome"><?php echo htmlspecialchars($produto['nome']); ?></div>
                        <div class="produto-descricao"><?php echo htmlspecialchars($produto['descricao']); ?></div>
                        <div class="produto-preco">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></div>

                        <div class="produto-acoes">
                            <a href="editar.php?id=<?php echo $produto['id']; ?>" class="btn-editar">✏️ Editar</a>
                            <a href="excluir.php?id=<?php echo $produto['id']; ?>" class="btn-excluir" onclick="return confirm('Tem certeza que deseja excluir este produto?');">🗑️ Excluir</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="sem-produtos">
                    <h2>Nenhum produto cadastrado</h2>
                    <p>Clique em "Adicionar Novo Produto" para começar.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
