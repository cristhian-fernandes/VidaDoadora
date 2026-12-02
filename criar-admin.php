<?php
/* criar-admin.php — cria (ou promove) a conta de administrador. Roda SÓ pela linha de comando:
     C:\xampp\php\php.exe criar-admin.php        (no Windows com XAMPP, dentro da pasta do projeto)
     php criar-admin.php                         (se o php estiver no PATH)
   Pelo navegador ele se recusa a funcionar, então não dá para alguém criar um administrador pela internet.
   Depois de usar, o ideal é apagar este arquivo do servidor. */
if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit('Rode este script pela linha de comando.');
}

include __DIR__ . '/funcoes.php';
include __DIR__ . '/conexao.php';

function perguntar($texto) {
  echo $texto . ' ';
  return trim((string) fgets(STDIN));
}

echo "== Criar administrador do VidaDoadora ==\n\n";

$email = strtolower(perguntar('E-mail:'));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  exit("E-mail inválido.\n");
}

$sql = $pdo->prepare('SELECT id_usuario, nome, perfil FROM tb_usuarios WHERE email = ?');
$sql->execute([$email]);
$existe = $sql->fetch();

if ($existe) {
  // conta já existe: só dá para promover uma conta de doador (nunca a de um hemocentro)
  if ($existe['perfil'] === 'admin') exit("Essa conta já é de administrador.\n");
  if ($existe['perfil'] !== 'doador') exit("Essa conta é de hemocentro e não pode virar administrador.\n");
  $r = strtolower(perguntar('Já existe a conta de ' . $existe['nome'] . ' com esse e-mail. Promover a administrador? (s/n)'));
  if ($r !== 's') exit("Cancelado.\n");
  $pdo->prepare("UPDATE tb_usuarios SET perfil = 'admin' WHERE id_usuario = ?")->execute([$existe['id_usuario']]);
  exit("Pronto: " . $email . " agora é administrador. Entre em login.php.\n");
}

$nome = perguntar('Nome:');
if (mb_strlen($nome) < 3) exit("Informe o nome.\n");

$cpf = so_numeros(perguntar('CPF (o cadastro exige um CPF válido e único):'));
if (!cpf_valido($cpf)) exit("CPF inválido.\n");
$sql = $pdo->prepare('SELECT COUNT(*) FROM tb_usuarios WHERE cpf = ?');
$sql->execute([$cpf]);
if ((int) $sql->fetchColumn() > 0) exit("Já existe uma conta com esse CPF.\n");

$cidade = perguntar('Cidade:');
if ($cidade === '') exit("Informe a cidade.\n");

$senha = perguntar('Senha (mínimo 8 caracteres; ela aparece na tela enquanto você digita):');
if (strlen($senha) < 8) exit("A senha deve ter pelo menos 8 caracteres.\n");

$pdo->prepare("INSERT INTO tb_usuarios (nome, email, senha_hash, cpf, cidade, perfil, aceita_lembretes)
               VALUES (?, ?, ?, ?, ?, 'admin', 0)")
    ->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $cpf, $cidade]);

echo "\nPronto: administrador criado. Entre em login.php com esse e-mail e senha.\n";
