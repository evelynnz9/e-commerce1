<?php
include 'config.php';

$usuario = 'admin';
$senha_plana = 'admin123';
$senha_hash = password_hash($senha_plana,PASSWORD_DEFAULT);
$nome = 'Administrador';
$email = 'admin@loja.com';

try {
  $sql = "INSERT INTO usuarios(usuario, senha, nome, email) VALUES (?, ?, ?, ?)";

  $stmt = $pdo->prepare($sql);

  $stmt->execute([
    $usuario,
    $senha_hash,
    $nome,
    $email
  ]);
  echo "✅ Usuário criado com sucesso!<br>";
  echo "Usuário: $usuario<br>";
  echo "Senha: $senha_plana<br>";
  echo "Hash: $senha_hash<br>";
} catch (PDOException $e) {

    if ($e->getCode()==23000) {
      echo "⚠️ Usuário já existe!<br>";
    }else {
      echo "❌ Erro: ".$e->getMessage() . "<br>";
    }
}
 ?>
