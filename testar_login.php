<?php
// testar_login.php - Testa diretamente a autenticação
include 'config.php';

$usuario = 'admin';
$senha_teste = 'admin123';

$sql = "SELECT * FROM usuarios WHERE usuario = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$usuario]);
$user = $stmt->fetch();

if ($user) {
    echo "Usuário encontrado: {$user['usuario']}<br>";
    echo "Hash armazenado: {$user['senha']}<br>";

    if (password_verify($senha_teste, $user['senha'])) {
        echo "✅ Senha correta! O login deve funcionar.<br>";
    } else {
        echo "❌ Senha incorreta! O hash não corresponde.<br>";
        echo "A senha correta deve ser: " . password_hash($senha_teste, PASSWORD_DEFAULT) . "<br>";
    }
} else {
    echo "❌ Usuário 'admin' não encontrado!<br>";
}
?>
