<?php
include 'dados.php';
include 'funcoes.php';

$id   = (int) ($_GET['id'] ?? 0);
$camp = $campanhas[$id] ?? null;
// campanha encerrada ou que já terminou some do site (mesma resposta de "não encontrada")
if ($camp && !campanha_em_andamento($camp)) {
  $camp = null;
}

// Só doador logado se inscreve (a inscrição fica em tb_inscricoes, ligada ao usuário).
$logado     = !empty($_SESSION['usuario']);
$eh_doador  = $logado && $_SESSION['usuario']['perfil'] === 'doador';
$id_usuario = $logado ? (int) $_SESSION['usuario']['id'] : 0;

$erros      = [];
$confirmada = null;   // guarda o resumo quando a inscrição dá certo

if (!$camp) {
  http_response_code(404);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $escolha = campo('horario');   // vem como "unidade-horario", ex.: "0-2"

  if (!$eh_doador) {
    $erros[] = 'Entre na sua conta de doador para se inscrever.';
  } elseif (!csrf_ok()) {
    $erros[] = 'Não foi possível confirmar a ação. Atualize a página e tente de novo.';
  } else {
    $minhas = inscricoes_do_usuario($pdo, $campanhas, $id_usuario);

    if ($camp['status'] != 'Aberta') {
      $erros[] = 'As inscrições desta campanha ainda não estão abertas.';
    }
    if (inscricao_confirmada_na_campanha($minhas, $id)) {
      $erros[] = 'Você já tem uma inscrição nesta campanha. Para trocar o horário, use Remarcar em Minhas inscrições.';
    }

    $partes  = explode('-', $escolha);
    $u       = $partes[0];
    $h       = $partes[1] ?? '';
    $horario = $camp['unidades'][$u]['horarios'][$h] ?? null;

    if ($horario === null) {
      $erros[] = 'Escolha um horário.';
    } elseif ($horario['vagas'] - $horario['ocupadas'] <= 0) {
      $erros[] = 'Este horário não tem mais vagas. Escolha outro.';
    } elseif ($horario['ordem'] < date('YmdHi')) {
      $erros[] = 'Este horário já passou. Escolha outro.';
    }

    if (!$erros) {
      // o id do horário vem da lista carregada do banco (nunca do que o navegador mandou)
      $enviar_em = isset($_POST['lembrete']) ? quando_lembrar($horario) : null;
      $erro = inscrever($pdo, $id_usuario, $id, $horario['id'], $enviar_em);

      if ($erro !== '') {
        $erros[] = $erro;
      } else {
        $sql = $pdo->prepare('SELECT email FROM tb_usuarios WHERE id_usuario = ?');
        $sql->execute([$id_usuario]);
        $unidade = $camp['unidades'][$u];
        $confirmada = [
          'nome'     => $_SESSION['usuario']['nome'],
          'email'    => (string) $sql->fetchColumn(),
          'unidade'  => $unidade['nome'],
          'endereco' => $unidade['endereco'] . ', ' . $unidade['cidade'],
          'hora'     => $horario['hora'],
          'data'     => $horario['data'],
          'lembrete' => $enviar_em !== null,
        ];
        $campanhas = carregar_campanhas($pdo);   // vagas já sem a que foi usada
        $camp = $campanhas[$id];
      }
    }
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
  $minhas      = $eh_doador ? inscricoes_do_usuario($pdo, $campanhas, $id_usuario) : [];
  $ja_inscrito = inscricao_confirmada_na_campanha($minhas, $id);
?>

<p class="migalhas cinza pequeno"><a href="index.php">Campanhas</a> / <?= esc($camp['nome']) ?></p>
<span class="tag"><?= esc($camp['status']) ?></span>
<h1><?= esc($camp['nome']) ?></h1>
<p class="cinza"><?= esc($hemo['nome']) ?> <span class="selo">✓ Verificado</span> · <?= esc(texto_periodo($camp)) ?> · <?= texto_vagas($livres) ?></p>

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
        <span class="pequeno"><?= esc(implode(' · ', array_map(fn($h) => rotulo_horario($camp, $h), $u['horarios']))) ?></span>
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
      <li><strong>Data e horário</strong><?= esc($confirmada['data']) ?> às <?= esc($confirmada['hora']) ?></li>
    </ul>
    <p class="cinza pequeno">
      <?= $confirmada['lembrete']
        ? 'Enviaremos um lembrete para ' . esc($confirmada['email']) . ' antes da data.'
        : 'Você optou por não receber lembretes.' ?>
    </p>
    <p class="aviso">Quem avalia se você pode doar é a equipe do hemocentro, no dia.</p>
    <p class="cinza pequeno">Mudou de ideia? Você pode remarcar o horário ou cancelar em Minhas inscrições.</p>
    <p><a class="btn cheio" href="inscricoes.php">Ver minhas inscrições</a></p>
    <a class="btn claro cheio" href="index.php">Voltar às campanhas</a>
  </div>

  <?php elseif (!$aberta): ?>

  <div class="card lateral">
    <h2>Inscrições em breve</h2>
    <p class="cinza">As inscrições desta campanha ainda não abriram. Volte em breve.</p>
    <a class="btn claro cheio" href="index.php">Ver outras campanhas</a>
  </div>

  <?php elseif (!$eh_doador): ?>

  <div class="card lateral">
    <h2>Inscreva-se</h2>
    <?php if (!$logado): ?>
    <p class="cinza">Entre na sua conta de doador para escolher um horário e receber o lembrete.</p>
    <a class="btn cheio" href="login.php?voltar=<?= urlencode('campanha.php?id=' . $id) ?>">Entrar</a>
    <a class="btn claro cheio" href="cadastro.php">Criar conta de doador</a>
    <?php else: ?>
    <p class="cinza">Só contas de doador se inscrevem em campanhas.</p>
    <?php endif; ?>
  </div>

  <?php elseif ($ja_inscrito):
    $mi = $camp['unidades'][$ja_inscrito['unidade']];
    $mh = $mi['horarios'][$ja_inscrito['horario']];
  ?>

  <div class="card lateral sucesso" role="status">
    <h2>Você já está inscrito(a)</h2>
    <ul class="resumo">
      <li><strong>Local</strong><?= esc($mi['nome']) ?> — <?= esc($mi['endereco']) ?>, <?= esc($mi['cidade']) ?></li>
      <li><strong>Data e horário</strong><?= esc($mh['data']) ?> às <?= esc($mh['hora']) ?></li>
    </ul>
    <p class="cinza pequeno">Quer mudar o horário ou desistir da vaga? Faça isso em Minhas inscrições.</p>
    <a class="btn cheio" href="inscricoes.php">Ver minhas inscrições</a>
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

    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <p class="cinza">Inscrição em nome de <strong><?= esc($_SESSION['usuario']['nome']) ?></strong>.</p>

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
            <span><?= esc(rotulo_horario($camp, $h)) ?><small><?= $livre <= 0 ? 'Esgotado' : $livre . ($livre == 1 ? ' vaga' : ' vagas') ?></small></span>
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