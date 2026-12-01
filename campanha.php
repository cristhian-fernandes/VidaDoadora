<?php
include 'dados.php';
include 'funcoes.php';

$id   = (int) ($_GET['id'] ?? 0);
$camp = $campanhas[$id] ?? null;

$erros      = [];
$confirmada = null;   // guarda o resumo quando a inscrição dá certo

if (!$camp) {
  http_response_code(404);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nome   = campo('nome');
  $email  = campo('email');
  $escolha = campo('horario');   // vem como "unidade-horario", ex.: "0-2"

  if ($camp['status'] != 'Aberta') {
    $erros[] = 'As inscrições desta campanha ainda não estão abertas.';
  }
  if (strlen($nome) < 3) {
    $erros[] = 'Informe seu nome completo.';
  }
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'Informe um e-mail válido.';
  }

  $partes  = explode('-', $escolha);
  $u       = $partes[0];
  $h       = $partes[1] ?? '';
  $horario = $camp['unidades'][$u]['horarios'][$h] ?? null;

  if ($horario === null) {
    $erros[] = 'Escolha um horário.';
  } elseif ($horario['vagas'] - $horario['ocupadas'] <= 0) {
    $erros[] = 'Este horário não tem mais vagas. Escolha outro.';
  }

  if (!$erros) {
    $unidade = $camp['unidades'][$u];
    $confirmada = [
      'nome'     => $nome,
      'email'    => $email,
      'unidade'  => $unidade['nome'],
      'endereco' => $unidade['endereco'] . ', ' . $unidade['cidade'],
      'hora'     => $horario['hora'],
      'lembrete' => isset($_POST['lembrete']),
    ];
    // (fase do banco) aqui entra o INSERT em tb_inscricoes
  }
}

$titulo = $camp ? 'VidaDoadora — ' . $camp['nome'] : 'VidaDoadora — Campanha não encontrada';
$voltar = 'index.php';
include 'topo.php';
?>

<?php if (!$camp): ?>

<div class="caixa">
  <h1>Campanha não encontrada</h1>
  <p class="cinza">Essa campanha não existe ou já foi encerrada.</p>
  <a class="btn cheio" href="index.php">Ver campanhas</a>
</div>

<?php else:
  $hemo   = $hemocentros[$camp['hemocentro']];
  $livres = vagas_livres($camp);
  $aberta = $camp['status'] == 'Aberta';
  // o lembrete vem marcado, a não ser que a pessoa tenha desmarcado e enviado
  $lembrete_marcado = $_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['lembrete']);
?>

<p class="migalhas cinza pequeno"><a href="index.php">Campanhas</a> / <?= esc($camp['nome']) ?></p>
<span class="tag"><?= esc($camp['status']) ?></span>
<h1><?= esc($camp['nome']) ?></h1>
<p class="cinza"><?= esc($hemo['nome']) ?> <span class="selo">✓ Verificado</span> · <?= esc($camp['data']) ?> · <?= texto_vagas($livres) ?></p>

<div class="colunas">

  <div class="principal">
    <div class="card">
      <h2>Sobre a campanha</h2>
      <p class="cinza"><?= esc($camp['descricao']) ?></p>
    </div>

    <div class="card">
      <h2>Unidades participantes</h2>
      <?php foreach ($camp['unidades'] as $u): ?>
      <div class="unidade">
        <div>
          <strong><?= esc($u['nome']) ?></strong>
          <div class="cinza pequeno"><?= esc($u['endereco']) ?> · <?= esc($u['cidade']) ?></div>
        </div>
        <span class="pequeno"><?= esc(implode(' · ', array_column($u['horarios'], 'hora'))) ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <h2>Antes de doar</h2>
      <ul class="lista cinza">
        <li>Leve um documento oficial com foto</li>
        <li>Alimente-se e beba água</li>
        <li>Confira os requisitos no site do hemocentro ou na página <a href="como-doar.php">Como doar</a></li>
      </ul>
    </div>
  </div>

  <?php if ($confirmada): ?>

  <div class="card lateral sucesso" role="status">
    <h2>Inscrição confirmada!</h2>
    <p>Obrigado, <strong><?= esc($confirmada['nome']) ?></strong>. Sua doação está marcada:</p>
    <ul class="resumo">
      <li><strong>Campanha</strong><?= esc($camp['nome']) ?></li>
      <li><strong>Local</strong><?= esc($confirmada['unidade']) ?> — <?= esc($confirmada['endereco']) ?></li>
      <li><strong>Data e horário</strong><?= esc($camp['data']) ?> às <?= esc($confirmada['hora']) ?></li>
    </ul>
    <p class="cinza pequeno">
      <?= $confirmada['lembrete']
        ? 'Enviaremos um lembrete para ' . esc($confirmada['email']) . ' antes da data.'
        : 'Você optou por não receber lembretes.' ?>
    </p>
    <p class="aviso">Quem avalia se você pode doar é a equipe do hemocentro, no dia.</p>
    <a class="btn cheio" href="index.php">Voltar às campanhas</a>
  </div>

  <?php elseif (!$aberta): ?>

  <div class="card lateral">
    <h2>Inscrições em breve</h2>
    <p class="cinza">As inscrições desta campanha ainda não abriram. Volte em breve.</p>
    <a class="btn claro cheio" href="index.php">Ver outras campanhas</a>
  </div>

  <?php else: ?>

  <form class="card lateral" method="post" action="campanha.php?id=<?= $id ?>">
    <h2>Inscreva-se</h2>

    <?php if ($erros): ?>
    <div class="erros" role="alert">
      <strong>Confira os campos:</strong>
      <ul><?php foreach ($erros as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <label>Nome completo <input name="nome" value="<?= antigo('nome') ?>" autocomplete="name" required></label>
    <label>E-mail <input name="email" type="email" value="<?= antigo('email') ?>" autocomplete="email" required></label>
    <label>Tipo sanguíneo
      <select name="tipo">
        <?php foreach ($tipos_sanguineos as $t): ?>
        <option<?= campo('tipo') == $t ? ' selected' : '' ?>><?= esc($t) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <fieldset>
      <legend>Escolha o horário</legend>
      <?php foreach ($camp['unidades'] as $i => $u): ?>
      <div class="unidade-horarios">
        <strong><?= esc($u['nome']) ?></strong> <span class="cinza pequeno"><?= esc($u['cidade']) ?></span>
        <div class="horas">
          <?php foreach ($u['horarios'] as $j => $h):
            $livre = $h['vagas'] - $h['ocupadas'];
            $valor = $i . '-' . $j;
          ?>
          <label class="hora">
            <input type="radio" name="horario" value="<?= $valor ?>"<?= $livre <= 0 ? ' disabled' : ' required' ?><?= campo('horario') === $valor ? ' checked' : '' ?>>
            <span><?= esc($h['hora']) ?><small><?= $livre <= 0 ? 'Esgotado' : $livre . ($livre == 1 ? ' vaga' : ' vagas') ?></small></span>
          </label>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </fieldset>

    <label class="check"><input type="checkbox" name="lembrete"<?= $lembrete_marcado ? ' checked' : '' ?>><span>Quero receber lembretes por e-mail</span></label>
    <button class="btn cheio">Confirmar inscrição</button>
  </form>

  <?php endif; ?>

</div>

<?php endif; ?>

<?php include 'rodape.php'; ?>