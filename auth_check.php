<?php
// auth_check.php - verifica se o usuário está autenticado
session_start();
// verifica se o usuário está logado
if (!isset($_SESSION['admin_logado']) || $_SESSION['admin_logado'] !== true) {
//guarda a página que o usuário tentou acessar
  $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];

header('Location: login.php');
}
// verifica o tempo de sessão(30 minutos de inatividade)
$timeout = 1800;
if (isset($_SESSION['admin_login_time']) && (time() - $_SESSION['admin_login_time']) > $timeout) {
  // limpa a sessão
 $_SESSION = array();
 session_destroy();

 header('Location: login.php?mensagem=expirado');
 exit;
}
// atualiza o tempo de atividade
$_SESSION['admin_last_activity'] = time();

if (!isset($_SESSION['admin_ip'])) {
  $_SESSION['admin_ip'] = $_SERVER['REMOTE_ADDR'];
}elseif($_SESSION['admin_ip'] !== $_SERVER['REMOTE_ADDR']){
  //IP mudou, possivelmente sequestro de sessão
  session_destroy();

  header('Location: login.php');
  exit;
}
 ?>
