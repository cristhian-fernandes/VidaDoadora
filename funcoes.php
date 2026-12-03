<?php
/* funcoes.php — funções de apoio: ler campos, escapar texto e validar dados. */

// Escapa o texto antes de mostrar na página (evita injeção de HTML).
function esc($texto) {
  return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

// Lê um campo do formulário (POST). Devolve texto sem espaços nas pontas.
// Para senha use campo('senha', false), assim os espaços são mantidos.
function campo($nome, $limpar = true) {
  $valor = $_POST[$nome] ?? '';
  if (!is_string($valor)) return '';
  return $limpar ? trim($valor) : $valor;
}

// Valor digitado antes, para o formulário não ficar vazio quando der erro.
function antigo($nome) {
  return esc(campo($nome));
}

// Só os números: "12.345.678/0001-90" vira "12345678000190".
function so_numeros($texto) {
  return preg_replace('/\D/', '', $texto);
}

/* ---------- Datas e horas (sem objetos: só funções do PHP) ----------
   Uma data é guardada como "timestamp" (número de segundos), que dá para comparar com < e >,
   formatar com date() e somar com strtotime('+1 day', $data). */

// Lê uma data "aaaa-mm-dd" (como vem do campo de data). Devolve o timestamp da meia-noite
// desse dia, ou null se for inválida (ex.: 2026-02-31). Confira com "=== null".
function data_valida($texto) {
  if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $p)) return null;
  if (!checkdate((int) $p[2], (int) $p[3], (int) $p[1])) return null;
  return mktime(0, 0, 0, (int) $p[2], (int) $p[3], (int) $p[1]);
}

// Lê uma data e hora "aaaa-mm-ddThh:mm" (campo datetime-local). Devolve o timestamp ou null se for inválida.
function data_hora_valida($texto) {
  if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/', $texto, $p)) return null;
  if (!checkdate((int) $p[2], (int) $p[3], (int) $p[1]) || (int) $p[4] > 23 || (int) $p[5] > 59) return null;
  return mktime((int) $p[4], (int) $p[5], 0, (int) $p[2], (int) $p[3], (int) $p[1]);
}

// Lê uma hora "hh:mm" (como vem do campo de hora). Devolve os minutos desde a meia-noite
// (09:30 vira 570), ou null se for inválida. Confira com "=== null".
function hora_valida($texto) {
  if (!preg_match('/^(\d{2}):(\d{2})$/', $texto, $p)) return null;
  if ((int) $p[1] > 23 || (int) $p[2] > 59) return null;
  return (int) $p[1] * 60 + (int) $p[2];
}

// Minutos desde a meia-noite -> "hh:mm" (570 vira "09:30").
function hora_texto($minutos) {
  return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
}

// Data do banco ("aaaa-mm-dd" ou "aaaa-mm-dd hh:mm:ss") -> "dd/mm/aaaa".
function data_br($texto) {
  return date('d/m/Y', strtotime($texto));
}

// Data e hora do banco -> "dd/mm/aaaa hh:mm".
function data_hora_br($texto) {
  return date('d/m/Y H:i', strtotime($texto));
}

// Idade em anos completos hoje, a partir da data de nascimento do banco ("aaaa-mm-dd").
function idade_em_anos($data_nasc) {
  $nasc  = strtotime($data_nasc);
  $anos  = (int) date('Y') - (int) date('Y', $nasc);
  if (date('md') < date('md', $nasc)) $anos--;   // ainda não fez aniversário este ano
  return $anos;
}

// Confere os dígitos verificadores do CPF.
function cpf_valido($cpf) {
  $cpf = so_numeros($cpf);
  if (strlen($cpf) != 11 || preg_match('/^(\d)\1{10}$/', $cpf)) return false;
  for ($t = 9; $t < 11; $t++) {
    $soma = 0;
    for ($i = 0; $i < $t; $i++) {
      $soma += $cpf[$i] * (($t + 1) - $i);
    }
    $digito = ((10 * $soma) % 11) % 10;
    if ($cpf[$t] != $digito) return false;
  }
  return true;
}

// Confere os dígitos verificadores do CNPJ.
function cnpj_valido($cnpj) {
  $cnpj = so_numeros($cnpj);
  if (strlen($cnpj) != 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) return false;
  $pesos = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
  for ($t = 12; $t < 14; $t++) {
    $soma = 0;
    for ($i = 0; $i < $t; $i++) {
      $soma += $cnpj[$i] * $pesos[$i + 13 - $t];
    }
    $resto = $soma % 11;
    $digito = $resto < 2 ? 0 : 11 - $resto;
    if ($cnpj[$t] != $digito) return false;
  }
  return true;
}

// O e-mail do hemocentro precisa ser da instituição (não vale Gmail, Hotmail etc.).
function email_institucional($email) {
  $gratis = ['gmail.com', 'hotmail.com', 'outlook.com', 'live.com', 'yahoo.com',
             'yahoo.com.br', 'icloud.com', 'bol.com.br', 'uol.com.br'];
  $dominio = strtolower(substr(strrchr($email, '@'), 1));
  return !in_array($dominio, $gratis);
}

function hash_senha($email, $senha) {
  return hash('sha256', strtolower(trim($email)) . $senha);
}

// Proteção dos formulários que alteram dados (cancelar, remarcar): o formulário leva
// um código guardado na sessão, e só aceitamos o envio se o código voltar igual.
function csrf_token() {
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
  }
  return $_SESSION['csrf'];
}

function csrf_ok() {
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }
  return isset($_SESSION['csrf'], $_POST['csrf'])
      && is_string($_POST['csrf'])
      && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}


// Guarda quem entrou na sessão (usado no login e logo depois de criar a conta).
// O topo.php usa isso para mostrar a foto do usuário no lugar do botão Entrar.
function entrar_na_conta($id, $nome, $perfil, $foto = null) {
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }
  session_regenerate_id(true);   // novo código de sessão a cada entrada
  $_SESSION['usuario'] = ['id' => (int) $id, 'nome' => $nome, 'perfil' => $perfil, 'foto' => $foto];
}

// Ordenação por clique no cabeçalho. $colunas = ['chave' => 'expressão SQL'] (lista fixa no código:
// nada que vem da URL entra no SQL). Devolve [chave, 'asc'|'desc'].
function ordem_atual($colunas, $padrao, $dir_padrao = 'asc') {
  $o = (string) ($_GET['ordem'] ?? '');
  if (!isset($colunas[$o])) return [$padrao, $dir_padrao];
  return [$o, ($_GET['dir'] ?? '') === 'desc' ? 'desc' : 'asc'];
}

// Cabeçalho <th> clicável: mantém os filtros da URL e inverte a direção ao clicar de novo.
function th_ordem($chave, $texto, $ordem, $dir) {
  $q = $_GET;
  unset($q['pagina'], $q['csv']);
  $q['ordem'] = $chave;
  $q['dir']   = ($ordem === $chave && $dir === 'asc') ? 'desc' : 'asc';
  $ativa = $ordem === $chave;
  return '<th' . ($ativa ? ' aria-sort="' . ($dir === 'asc' ? 'ascending' : 'descending') . '"' : '') . '>'
       . '<a href="?' . esc(http_build_query($q)) . '">' . esc($texto) . ($ativa ? ($dir === 'asc' ? ' ▲' : ' ▼') : '') . '</a></th>';
}