<?php
/* admin-decidir.php — recebe os botões Aceitar / Negar da lista de requisições (admin-requisicoes.php).
   Só aceita POST de administrador, confere o código CSRF, aplica a decisão e volta para a lista
   com um aviso (ou o erro). A regra da decisão está em decidir_hemocentro() (painel_base.php). */
include 'painel_base.php';

if (!$eh_admin) {
  header('Location: painel.php');
  exit;
}

$filtros = ['pendente', 'aprovado', 'rejeitado', 'suspenso', 'todos'];
$volta   = campo('status');
if (!in_array($volta, $filtros, true)) $volta = 'pendente';
$destino = 'admin-requisicoes.php' . ($volta === 'pendente' ? '' : '?status=' . $volta);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ' . $destino);
  exit;
}

if (!csrf_ok()) {
  $_SESSION['erro_admin'] = 'Não foi possível confirmar a ação. Atualize a página e tente de novo.';
} else {
  [$ok, $msg] = decidir_hemocentro($pdo, (int) campo('id'), campo('acao'), campo('motivo'));
  $_SESSION[$ok ? 'aviso_admin' : 'erro_admin'] = $msg;
}

header('Location: ' . $destino);
exit;
