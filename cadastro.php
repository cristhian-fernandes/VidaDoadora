<?php
$titulo = 'VidaDoadora — Criar conta';
$voltar = 'login.php';
include 'topo.php';
?>

<div class="caixa-larga">
  <h1>Criar conta de doador</h1>
  <p class="cinza">Estes dados ajudam o hemocentro a organizar a sua doação.</p>

  <form class="card" method="post" action="cadastro.php">

    <h3>Dados pessoais</h3>
    <div class="campos">
      <label class="inteira">Nome completo <input name="nome" autocomplete="name" required></label>
      <label>Data de nascimento <input name="nascimento" type="date" required></label>
      <label>CPF <input name="cpf" inputmode="numeric" placeholder="000.000.000-00" required></label>
    </div>

    <h3>Contato</h3>
    <div class="campos">
      <label>E-mail <input name="email" type="email" autocomplete="email" required></label>
      <label>Telefone / WhatsApp <input name="telefone" type="tel" autocomplete="tel" placeholder="(16) 90000-0000"></label>
      <label>Cidade <input name="cidade" placeholder="Ex.: Araraquara" required></label>
    </div>

    <h3>Dados da doação</h3>
    <div class="campos">
      <label>Tipo sanguíneo
        <select name="tipo">
          <option>Não sei</option>
          <option>A+</option><option>A-</option>
          <option>B+</option><option>B-</option>
          <option>AB+</option><option>AB-</option>
          <option>O+</option><option>O-</option>
        </select>
      </label>
      <label>Já doou sangue antes?
        <select name="ja_doou">
          <option value="nao">Nunca doei</option>
          <option value="sim">Já doei</option>
        </select>
      </label>
      <label>Data da última doação <input name="ultima_doacao" type="date"></label>
    </div>
    <p class="aviso">Dependendo da idade, o hemocentro pode pedir autorização dos responsáveis. Confira os requisitos de saúde no site do hemocentro antes de doar.</p>

    <h3>Acesso</h3>
    <div class="campos">
      <label>Senha <input name="senha" type="password" minlength="8" autocomplete="new-password" required></label>
      <label>Confirmar senha <input name="senha2" type="password" minlength="8" autocomplete="new-password" required></label>
    </div>

    <label class="check"><input type="checkbox" name="lembretes" checked><span>Quero receber lembretes de campanhas por e-mail e WhatsApp</span></label>
    <label class="check"><input type="checkbox" name="requisitos" required><span>Li e estou ciente dos requisitos necessários para doação de sangue</span></label>
    <label class="check"><input type="checkbox" name="consent_saude" required><span>Autorizo o tratamento dos meus dados de saúde (tipo sanguíneo e histórico de doação) para organizar minhas inscrições, conforme a <a href="termos.php#saude" target="_blank" rel="noopener">Política de Privacidade</a></span></label>
    <label class="check"><input type="checkbox" name="termos" required><span>Li e aceito os <a href="termos.php#termos" target="_blank" rel="noopener">Termos de Uso</a> e a <a href="termos.php#privacidade" target="_blank" rel="noopener">Política de Privacidade</a></span></label>

    <button class="btn cheio">Criar conta</button>
  </form>

  <div class="troca">
    <p class="cinza">Já possui uma conta?</p>
    <a class="btn claro cheio" href="login.php">Entrar</a>
  </div>
  <p class="centro pequeno"><a href="cadastro-hemocentro.php">É um hemocentro? Cadastre sua instituição</a></p>
</div>

<?php include 'rodape.php'; ?>