<?php
/* conexao.php — conexão com o banco (MySQL/MariaDB) via MySQLi procedural. Use: include_once 'conexao.php'; e depois $con.
   Também traz as funções que preparam e executam as consultas (executar, linhas, linha, coluna).
   Sem exceções: quando uma consulta falha, executar() devolve false (e $bd_errno guarda o código do erro do MySQL).
   Quem chama confere o retorno; nas transações, se algo falhar, faz mysqli_rollback($con). */

$db_host  = 'localhost';
$db_nome  = 'vidadoadora';
$db_user  = 'root';   // padrão do XAMPP
$db_senha = '';       // padrão do XAMPP (sem senha)

mysqli_report(MYSQLI_REPORT_OFF);   // erros NÃO viram exceção: as funções devolvem false e a gente confere
$con = @mysqli_connect($db_host, $db_user, $db_senha, $db_nome);
if (!$con) {
  http_response_code(500);
  exit('Não foi possível conectar ao banco de dados.');
}
mysqli_set_charset($con, 'utf8mb4');

$bd_errno = 0;   // código do erro da última consulta feita por executar() (0 = deu certo). 1062 = valor repetido (UNIQUE)

// Prepara, liga os parâmetros (int -> 'i', o resto -> 's') e executa.
// Devolve o statement se deu certo, ou false se a consulta falhou (o código do erro fica em $bd_errno).
function executar($con, $sql, $params = []) {
  global $bd_errno;
  $bd_errno = 0;
  $st = mysqli_prepare($con, $sql);
  if (!$st) {
    $bd_errno = mysqli_errno($con);
    return false;
  }
  if ($params) {
    $tipos = '';
    foreach ($params as $p) $tipos .= is_int($p) ? 'i' : 's';
    mysqli_stmt_bind_param($st, $tipos, ...$params);
  }
  if (!mysqli_stmt_execute($st)) {
    $bd_errno = mysqli_stmt_errno($st);
    return false;
  }
  return $st;
}
// As três funções abaixo aceitam o false que executar() devolve quando falha (viram lista vazia / null / false).
function linhas($st) {   // todas as linhas
  if (!$st) return [];
  $r = mysqli_stmt_get_result($st);
  return $r ? mysqli_fetch_all($r, MYSQLI_ASSOC) : [];
}
function linha($st) {    // uma linha ou null
  if (!$st) return null;
  $r = mysqli_stmt_get_result($st);
  return $r ? (mysqli_fetch_assoc($r) ?: null) : null;
}
function coluna($st) {   // primeira coluna ou false
  if (!$st) return false;
  $r = mysqli_stmt_get_result($st);
  $l = $r ? mysqli_fetch_row($r) : null;
  return $l ? $l[0] : false;
}