<?php
/* admin-documento.php — entrega o documento que o hemocentro anexou no cadastro, só para o administrador.
   A pasta privado/documentos/ é bloqueada para o navegador (.htaccess): o único caminho até o arquivo é este. */
include 'painel_base.php';

if (!$eh_admin) {
  http_response_code(403);
  exit('Acesso negado.');
}

$id = (int) ($_GET['id'] ?? 0);
$sql = $pdo->prepare('SELECT documento_path FROM tb_hemocentros WHERE id_hemocentro = ?');
$sql->execute([$id]);
$caminho = $sql->fetchColumn();

// Só o nome do arquivo conta, e ele precisa estar mesmo dentro da pasta de documentos.
$pasta   = realpath(__DIR__ . '/privado/documentos');
$arquivo = ($caminho && $pasta) ? realpath($pasta . DIRECTORY_SEPARATOR . basename($caminho)) : false;
$tipos   = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'];
$ext     = $arquivo ? strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)) : '';

if (!$arquivo || strpos($arquivo, $pasta . DIRECTORY_SEPARATOR) !== 0 || !is_file($arquivo) || !isset($tipos[$ext])) {
  http_response_code(404);
  exit('Documento não encontrado.');
}

header('Content-Type: ' . $tipos[$ext]);
header('Content-Length: ' . filesize($arquivo));
header('Content-Disposition: inline; filename="documento-hemocentro-' . $id . '.' . $ext . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($arquivo);
