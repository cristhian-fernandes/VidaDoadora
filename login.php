<?php
$titulo = 'VidaDoadora — Entrar';
$voltar = 'index.php';
include 'topo.php';
?>

<div class="caixa">
  <h1>Entrar</h1>
  <p class="cinza">Acesse sua conta para se inscrever nas campanhas e acompanhar seus lembretes.</p>

  <form class="card" method="post" action="login.php">
    <label>E-mail <input name="email" type="email" autocomplete="email" required></label>
    <label>Senha <input name="senha" type="password" autocomplete="current-password" required></label>
    <label class="check"><input type="checkbox" name="manter"><span>Manter conectado</span></label>

    <button class="btn cheio">Entrar</button>
    <p class="centro pequeno"><a href="#">Esqueci minha senha</a></p>
  </form>

  <div class="troca">
    <p class="cinza">Não possui uma conta?</p>
    <a class="btn claro cheio" href="cadastro.php">Criar uma conta</a>
  </div>
  <p class="centro pequeno"><a href="cadastro-hemocentro.php">É um hemocentro? Cadastre sua instituição</a></p>
</div>

<?php include 'rodape.php'; ?>