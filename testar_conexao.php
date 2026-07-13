<?php
// testar_conexao.php - Testa a conexão e lista usuários
include 'config.php';

echo "<h2>Teste de Conexão</h2>";

// Testar tabela produtos
$sql = "SELECT COUNT(*) as total FROM produtos";
$stmt = $pdo->query($sql);
$result = $stmt->fetch();
echo "✅ Total de produtos: " . $result['total'] . "<br>";

// Testar tabela usuarios
$sql = "SELECT COUNT(*) as total FROM usuarios";
$stmt = $pdo->query($sql);
$result = $stmt->fetch();
echo "✅ Total de usuários: " . $result['total'] . "<br>";

// Listar usuários
$sql = "SELECT id, usuario, nome, email FROM usuarios";
$stmt = $pdo->query($sql);
$usuarios = $stmt->fetchAll();

echo "<h3>Usuários cadastrados:</h3>";
echo "<ul>";
foreach ($usuarios as $user) {
    echo "<li>ID: {$user['id']} - Usuário: {$user['usuario']} - Nome: {$user['nome']} - Email: {$user['email']}</li>";
}
echo "</ul>";
?>
