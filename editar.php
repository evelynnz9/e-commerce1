<?php
// editar.php - Arquivo para editar produtos existentes
require_once 'auth_check.php'; // <-- ADICIONE ESTA LINHA
include 'config.php';

// ... restante do código permanece igual ...
// Inclui o arquivo de configuração com a conexão ao banco de dados
include 'config.php';

// Verifica se foi fornecido um ID para edição
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = $_GET['id'];

// Buscar dados do produto atual
$sql = "SELECT * FROM produtos WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$produto = $stmt->fetch(PDO::FETCH_ASSOC);

// Se produto não existir, redireciona
if (!$produto) {
    header('Location: index.php');
    exit;
}

// Processa o formulário de atualização
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtém os dados do formulário
    $nome = $_POST['nome'] ?? '';
    $descricao = $_POST['descricao'] ?? '';
    $preco = $_POST['preco'] ?? '';
    $imagem_atual = $produto['imagem']; // Mantém a imagem atual

    // Upload da nova imagem (se fornecida)
    $imagem_nome = $imagem_atual; // Inicializa com a imagem atual

    // Verifica se um novo arquivo de imagem foi enviado
    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
        // Obtém a extensão do arquivo
        $extensao = pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION);

        // Gera um nome único para a nova imagem
        $imagem_nome = uniqid() . '.' . $extensao;

        // Define o caminho completo onde a imagem será salva
        $caminho_imagem = 'uploads/' . $imagem_nome;

        // Move o arquivo temporário para o diretório permanente
        if (move_uploaded_file($_FILES['imagem']['tmp_name'], $caminho_imagem)) {
            // Se houver uma imagem antiga e for diferente da nova, remove do servidor
            if ($imagem_atual && file_exists('uploads/' . $imagem_atual)) {
                unlink('uploads/' . $imagem_atual);
            }
        } else {
            // Se falhar ao mover o arquivo, mantém a imagem atual
            $imagem_nome = $imagem_atual;
        }
    }

    // Atualizar no banco de dados
    $sql = "UPDATE produtos SET nome = ?, descricao = ?, preco = ?, imagem = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);

    if ($stmt->execute([$nome, $descricao, $preco, $imagem_nome, $id])) {
        // Se atualização for bem-sucedida, redireciona para a página principal
        header('Location: index.php');
        exit;
    } else {
        $erro = "Erro ao atualizar produto!";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Produto</title>
    <link rel="stylesheet" type="text/css" href="estilo.css"/>
    <style>
        .imagem-atual {
            max-width: 200px;
            margin: 10px 0;
        }
        .imagem-atual img {
            max-width: 100%;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Editar Produto</h1>

        <!-- Exibe mensagem de erro se houver -->
        <?php if (isset($erro)): ?>
            <div class="erro"><?php echo $erro; ?></div>
        <?php endif; ?>

        <!-- Formulário para editar produto -->
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="nome">Nome do Produto:</label>
                <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($produto['nome']); ?>" required>
            </div>

            <div class="form-group">
                <label for="descricao">Descrição:</label>
                <textarea id="descricao" name="descricao"><?php echo htmlspecialchars($produto['descricao']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="preco">Preço (R$):</label>
                <input type="number" id="preco" name="preco" step="0.01" min="0" value="<?php echo $produto['preco']; ?>" required>
            </div>

            <div class="form-group">
                <label>Imagem Atual:</label>
                <?php if ($produto['imagem'] && file_exists('uploads/' . $produto['imagem'])): ?>
                    <div class="imagem-atual">
                        <img src="uploads/<?php echo $produto['imagem']; ?>" alt="Imagem atual">
                    </div>
                <?php else: ?>
                    <p>Nenhuma imagem cadastrada</p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="imagem">Nova Imagem (opcional):</label>
                <input type="file" id="imagem" name="imagem" accept="image/*">
                <small>Deixe em branco para manter a imagem atual</small>
            </div>

            <button type="submit" class="btn">Atualizar Produto</button>
            <a href="index.php" class="btn-voltar">Cancelar</a>
        </form>
    </div>
</body>
</html>
