<?php
// adicionar.php - Arquivo para adicionar novos produtos ao sistema
// adicionar.php - Arquivo para adicionar novos produtos ao sistema
require_once 'auth_check.php'; // <-- ADICIONE ESTA LINHA
include 'config.php';

// ... restante do código permanece igual ...
// Verifica se o formulário foi enviado (método POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Inclui o arquivo de configuração com a conexão ao banco de dados
    include 'config.php';

    // Obtém os dados do formulário usando operador null coalescing (??)
    // Se o campo não existir, usa string vazia como valor padrão
    $nome = $_POST['nome'] ?? '';        // Nome do produto
    $descricao = $_POST['descricao'] ?? ''; // Descrição do produto
    $preco = $_POST['preco'] ?? '';       // Preço do produto

    // Upload da imagem
    $imagem_nome = ''; // Inicializa variável para nome da imagem

    // Verifica se um arquivo de imagem foi enviado e se não houve erro no upload
    // $_FILES['imagem']['error'] === UPLOAD_ERR_OK significa que o upload foi bem-sucedido
    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
        // Obtém a extensão do arquivo (jpg, png, etc.)
        // pathinfo() extrai informações do caminho do arquivo
        // PATHINFO_EXTENSION retorna apenas a extensão
        $extensao = pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION);

        // Gera um nome único para a imagem usando uniqid() para evitar conflitos
        // Formato: id_único.extensão (ex: 5f7b3d9c4a123.jpg)
        $imagem_nome = uniqid() . '.' . $extensao;

        // Define o caminho completo onde a imagem será salva
        $caminho_imagem = 'uploads/' . $imagem_nome;

        // Move o arquivo temporário para o diretório permanente
        // move_uploaded_file() é seguro para uploads e verifica se é um upload válido
        if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $caminho_imagem)) {
            // Se falhar ao mover o arquivo, define nome da imagem como vazio
            $imagem_nome = '';
        }
    }

    // Inserir no banco de dados
    // Prepara a query SQL usando placeholders (?) para prevenir SQL injection
    $sql = "INSERT INTO produtos (nome, descricao, preco, imagem) VALUES (?, ?, ?, ?)";

    // Prepara a statement para execução segura
    $stmt = $pdo->prepare($sql);

    // Executa a query com os valores reais substituindo os placeholders
    // O array contém os valores na mesma ordem dos placeholders
    if ($stmt->execute([$nome, $descricao, $preco, $imagem_nome])) {
        // Se inserção for bem-sucedida, redireciona para a página principal
        header('Location: index.php');
        exit; // Termina a execução para evitar processamento adicional
    } else {
        // Se houver erro na inserção, define mensagem de erro
        $erro = "Erro ao cadastrar produto!";
    }
}
?>

<!DOCTYPE html>
<!-- Define o documento como HTML5 com codificação UTF-8 -->
<html lang="pt-br">
<head>
    <meta charset="UTF-8"> <!-- Define codificação de caracteres -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Responsividade -->

    <title>Adicionar Produto</title> <!-- Título da página na aba do navegador -->
    <link rel="stylesheet" type="text/css" href="estilo.css"/>
    <!-- CSS removido para brevidade, mas normalmente estaria aqui -->
</head>
<body>
    <!-- Container principal da página -->
    <div class="container">
        <!-- Título principal da página -->
        <h1>Adicionar Novo Produto</h1>

        <!-- Exibe mensagem de erro se houver -->
        <?php if (isset($erro)): ?>
            <div class="erro"><?php echo $erro; ?></div>
        <?php endif; ?>

        <!-- Formulário para adicionar produto -->
        <!-- method="POST": envia dados via POST (mais seguro que GET para dados sensíveis) -->
        <!-- enctype="multipart/form-data": necessário para upload de arquivos -->
        <form method="POST" enctype="multipart/form-data">
            <!-- Grupo de campo para nome do produto -->
            <div class="form-group">
                <label for="nome">Nome do Produto:</label> <!-- Label descritivo -->
                <!-- Campo de texto obrigatório para nome -->
                <input type="text" id="nome" name="nome" required>
            </div>

            <!-- Grupo de campo para descrição -->
            <div class="form-group">
                <label for="descricao">Descrição:</label>
                <!-- Textarea para descrição mais longa -->
                <textarea id="descricao" name="descricao"></textarea>
            </div>

            <!-- Grupo de campo para preço -->
            <div class="form-group">
                <label for="preco">Preço (R$):</label>
                <!-- Campo numérico com validações -->
                <!-- type="number": aceita apenas números -->
                <!-- step="0.01": permite casas decimais (centavos) -->
                <!-- min="0": não permite valores negativos -->
                <!-- required: campo obrigatório -->
                <input type="number" id="preco" name="preco" step="0.01" min="0" required>
            </div>

            <!-- Grupo de campo para upload de imagem -->
            <div class="form-group">
                <label for="imagem">Imagem do Produto:</label>
                <!-- Campo para seleção de arquivo -->
                <!-- accept="image/*": aceita apenas arquivos de imagem -->
                <input type="file" id="imagem" name="imagem" accept="image/*">
            </div>

            <!-- Botão de submit para enviar o formulário -->
            <button type="submit" class="btn">Cadastrar Produto</button>
        </form>

        <!-- Link para voltar à página principal -->
        <a href="index.php" class="btn-voltar">← Voltar para a Loja</a>
    </div>
</body>
</html>