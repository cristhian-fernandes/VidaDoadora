<?php
/* esqueci-senha.php — pede o e-mail e envia um link para redefinir a senha.
   O link leva um token aleatório. No banco (tb_tokens) fica só o HASH do token, nunca o token em si;
   assim, quem ler o banco não consegue usar os links. O token vale 1 hora e só pode ser usado uma vez. */
include 'funcoes.php';
include_once 'conexao.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$url_site = ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok()) {
  http_response_code(403);
  exit('Envio inválido. Atualize a página e tente novamente.');
}

/* Envio do e-mail. Se existir um email.php com a função enviar_email($para, $assunto, $html) (item 1 do plano),
   ele é usado. Sem ele, o e-mail é gravado em privado/emails.log: dá para testar o fluxo no XAMPP copiando o link de lá. */
function mandar_email($para, $assunto, $html) {
  if (is_file(__DIR__ . '/email.php')) {
    include_once __DIR__ . '/email.php';
    return enviar_email($para, $assunto, $html);
  }
  $pasta = __DIR__ . '/privado';
  if (!is_dir($pasta)) mkdir($pasta, 0755, true);
  $linha = '[' . date('Y-m-d H:i:s') . "] PARA: $para | $assunto\n" . strip_tags(str_replace('</p>', "\n", $html)) . "\n\n";
  return file_put_contents($pasta . '/emails.log', $linha, FILE_APPEND | LOCK_EX) !== false;
}

$enviado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = strtolower(campo('email'));

  if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $usuario = linha(executar($con, 'SELECT id_usuario, nome FROM tb_usuarios WHERE email = ?', [$email]));

    if ($usuario) {
      $id = (int) $usuario['id_usuario'];

      // limite: no máximo 3 pedidos por hora para o mesmo usuário (evita encher a caixa de e-mails da pessoa)
      $pedidos = (int) coluna(executar($con, "SELECT COUNT(*) FROM tb_tokens
                                              WHERE id_usuario_fk = ? AND tipo = 'reset_senha' AND expira_em > NOW()", [$id]));

      if ($pedidos < 3) {
        $token = bin2hex(random_bytes(32));   // 64 caracteres: vai só no link do e-mail
        $hash  = hash('sha256', $token);      // 64 caracteres: é o que fica no banco

        // o pedido novo invalida os anteriores que ainda não foram usados
        $ok = mysqli_begin_transaction($con);
        if ($ok) $ok = (bool) executar($con, "UPDATE tb_tokens SET usado_em = NOW()
                                                WHERE id_usuario_fk = ? AND tipo = 'reset_senha' AND usado_em IS NULL", [$id]);
        if ($ok) $ok = (bool) executar($con, "INSERT INTO tb_tokens (id_usuario_fk, tipo, token_hash, expira_em)
                                              VALUES (?, 'reset_senha', ?, NOW() + INTERVAL 1 HOUR)", [$id, $hash]);
        if ($ok) $ok = mysqli_commit($con);

        if ($ok) {
          $link = $url_site . '/redefinir-senha.php?token=' . $token;
          mandar_email($email, 'VidaDoadora — redefinir sua senha',
            '<p>Olá, ' . esc($usuario['nome']) . '!</p>'
            . '<p>Recebemos um pedido para redefinir a senha da sua conta. Clique no link abaixo (vale por 1 hora):</p>'
            . '<p><a href="' . esc($link) . '">' . esc($link) . '</a></p>'
            . '<p>Se não foi você, ignore este e-mail: sua senha continua a mesma.</p>');
        } else {
          mysqli_rollback($con);
        }
      }
    }
  }
  // A resposta é sempre a mesma, exista o e-mail ou não (não revela quais e-mails têm conta).
  $enviado = true;
}

$titulo = 'VidaDoadora — Esqueci minha senha';
$voltar = 'login.php';
include 'topo.php';
?>

<div class="caixa">
  <h1>Esqueci minha senha</h1>

  <?php if ($enviado): ?>
  <div class="card sucesso" role="status">
    <h2>Confira seu e-mail</h2>
    <p>Se existir uma conta com esse e-mail, enviamos um link para redefinir a senha. Ele vale por 1 hora.</p>
    <p class="cinza pequeno">Não chegou? Veja a caixa de spam ou peça um novo link.</p>
  </div>
  <div class="troca">
    <a class="btn claro cheio" href="login.php">Voltar para o login</a>
  </div>

  <?php else: ?>
  <p class="cinza">Informe o e-mail da sua conta e enviaremos um link para você criar uma nova senha.</p>

  <form class="card" method="post" action="esqueci-senha.php">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <label>E-mail <input name="email" type="email" value="<?= antigo('email') ?>" autocomplete="email" required></label>
    <button class="btn cheio">Enviar link</button>
  </form>
  <?php endif; ?>
</div>

<?php include 'rodape.php'; ?>