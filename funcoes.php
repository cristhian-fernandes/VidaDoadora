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

// Lê uma data "aaaa-mm-dd" (como vem do campo de data). Devolve null se for inválida (ex.: 2026-02-31).
function data_valida($texto) {
  $data = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
  return ($data && $data->format('Y-m-d') === $texto) ? $data : null;
}

// Lê uma hora "hh:mm" (como vem do campo de hora). Devolve null se for inválida.
function hora_valida($texto) {
  $hora = DateTimeImmutable::createFromFormat('!H:i', $texto);
  return ($hora && $hora->format('H:i') === $texto) ? $hora : null;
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


// Proteção dos formulários que alteram dados (cancelar, remarcar): o formulário leva
// um código guardado na sessão, e só aceitamos o envio se o código voltar igual.
function csrf_token() {
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
  }
  return $_SESSION['csrf'];
}

function csrf_ok() {
  return isset($_SESSION['csrf'], $_POST['csrf']) && is_string($_POST['csrf'])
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