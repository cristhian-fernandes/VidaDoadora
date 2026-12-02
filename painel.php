<?php
/* painel.php — painel do hemocentro. Só entra quem está logado como hemocentro (ou admin).
   A situação do cadastro (pendente, aprovado...) vem de tb_hemocentros e só 'aprovado' publica campanhas.
   Cada hemocentro enxerga e cria apenas as PRÓPRIAS campanhas (tb_campanhas.id_hemocentro_fk);
   o administrador enxerga as de todos, mas não cria (ele não pertence a um hemocentro). */
include 'painel_base.php';   // login, hemocentro, permissões e menu (compartilhado com as outras telas do painel)

$erros = [];

/* ---------- Ações (POST): publicar rascunho e criar campanha ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao = campo('acao');

  if (!csrf_ok()) {
    $erros[] = 'Não foi possível confirmar a ação. Atualize a página e tente de novo.';
  } elseif (!$pode_criar) {
    $erros[] = 'Seu cadastro ainda não permite publicar campanhas.';

  } elseif ($acao === 'publicar') {
    // o "AND id_hemocentro_fk = ?" impede de publicar campanha de outro hemocentro
    $up = $pdo->prepare("UPDATE tb_campanhas SET status = 'publicada'
                          WHERE id_campanha = ? AND id_hemocentro_fk = ? AND status = 'rascunho'");
    $up->execute([(int) campo('campanha'), $id_hemo]);
    if ($up->rowCount() === 1) {
      $_SESSION['aviso_painel'] = 'Campanha publicada. Ela já aparece no site.';
      header('Location: painel.php');
      exit;
    }
    $erros[] = 'Não foi possível publicar essa campanha (ela não é um rascunho seu).';

  } elseif ($acao === 'nova') {
    $nome      = campo('nome');
    $descricao = campo('descricao');
    $data      = campo('data');
    $abrem     = campo('abrem');                 // opcional: campanha "Em breve"
    $local     = campo('local');
    $rua       = campo('rua');
    $numero    = campo('numero') ?: 's/n';
    $bairro    = campo('bairro');
    $cidade    = campo('cidade');
    $uf        = strtoupper(campo('uf'));
    $inicio    = campo('inicio');
    $fim       = campo('fim');
    $intervalo = (int) campo('intervalo');
    $vagas     = (int) campo('vagas');
    $status_novo = campo('situacao') === 'publicada' ? 'publicada' : 'rascunho';

    if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120) {
      $erros[] = 'Informe o nome da campanha (de 3 a 120 caracteres).';
    }
    if (mb_strlen($descricao) < 10) {
      $erros[] = 'Descreva a campanha em pelo menos 10 caracteres.';
    }

    $d = data_valida($data);
    if (!$d) {
      $erros[] = 'Informe uma data válida para a campanha.';
    } elseif ($d < new DateTimeImmutable('today')) {
      $erros[] = 'A data da campanha não pode estar no passado.';
    }

    $abrem_em = null;
    if ($abrem !== '') {
      $a = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $abrem);
      if (!$a || $a->format('Y-m-d\TH:i') !== $abrem) {
        $erros[] = 'Data de abertura das inscrições inválida.';
      } elseif ($d && $a >= $d->modify('+1 day')) {
        $erros[] = 'As inscrições precisam abrir até o dia da campanha.';
      } else {
        $abrem_em = $a->format('Y-m-d H:i:s');
      }
    }

    if (mb_strlen($local) < 3 || mb_strlen($local) > 100) $erros[] = 'Informe o nome do local (ex.: Praça da Matriz).';
    if ($rua === '' || mb_strlen($rua) > 120)             $erros[] = 'Informe a rua.';
    if (mb_strlen($numero) > 10)                          $erros[] = 'O número deve ter até 10 caracteres.';
    if ($bairro === '' || mb_strlen($bairro) > 80)        $erros[] = 'Informe o bairro.';
    if ($cidade === '' || mb_strlen($cidade) > 80)        $erros[] = 'Informe a cidade.';
    if (!preg_match('/^[A-Z]{2}$/', $uf))                 $erros[] = 'Informe a UF com 2 letras (ex.: SP).';

    // um horário a cada "intervalo", do início até antes do fim (ex.: 09:00 às 12:00, 60 min = 09h, 10h, 11h)
    $horas = [];
    $hi = hora_valida($inicio);
    $hf = hora_valida($fim);
    if (!$hi || !$hf) {
      $erros[] = 'Informe o horário de início e o de fim.';
    } elseif ($hf <= $hi) {
      $erros[] = 'O horário final precisa ser depois do inicial.';
    } elseif ($intervalo < 5 || $intervalo > 240) {
      $erros[] = 'Escolha o intervalo entre os horários.';
    } else {
      for ($t = $hi; $t < $hf; $t = $t->modify('+' . $intervalo . ' minutes')) {
        $horas[] = $t->format('H:i');
      }
      if (count($horas) > 48) {
        $erros[] = 'São horários demais (máximo 48). Aumente o intervalo.';
      }
    }
    if ($vagas < 1 || $vagas > 500) {
      $erros[] = 'Vagas por horário: de 1 a 500.';
    }

    if (!$erros) {
      // Grava campanha + local + horários juntos: ou grava tudo, ou nada.
      try {
        $pdo->beginTransaction();

        $pdo->prepare('INSERT INTO tb_campanhas (id_hemocentro_fk, nome, descricao, data_inicio, data_fim, status, inscricoes_abrem_em)
                       VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$id_hemo, $nome, $descricao, $d->format('Y-m-d'), $d->format('Y-m-d'), $status_novo, $abrem_em]);
        $id_campanha = (int) $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO tb_loc_camps (id_campanha_fk, `local`, rua, numero, bairro, cidade, uf)
                       VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$id_campanha, $local, $rua, $numero, $bairro, $cidade, $uf]);
        $id_loc = (int) $pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO tb_horarios (id_loc_camp_fk, data_hora, num_vagas) VALUES (?, ?, ?)');
        foreach ($horas as $h) {
          $ins->execute([$id_loc, $d->format('Y-m-d') . ' ' . $h . ':00', $vagas]);
        }

        $pdo->commit();
        $_SESSION['aviso_painel'] = $status_novo === 'publicada'
          ? 'Campanha criada e publicada.'
          : 'Campanha salva como rascunho. Publique quando estiver pronta.';
        header('Location: painel.php');
        exit;
      } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $erros[] = 'Não foi possível salvar a campanha. Tente de novo.';
      }
    }
  } else {
    $erros[] = 'Ação inválida.';
  }
}

$aviso = $_SESSION['aviso_painel'] ?? '';
unset($_SESSION['aviso_painel']);

// Valor do campo: o que a pessoa digitou (se deu erro) ou um padrão.
function valor($nome, $padrao = '') {
  return $_SERVER['REQUEST_METHOD'] === 'POST' ? antigo($nome) : esc($padrao);
}

/* ---------- Campanhas do hemocentro, com vagas e inscritos (contados no banco) ---------- */
$sql = $pdo->prepare("SELECT c.id_campanha, c.nome, c.data_inicio, c.data_fim, c.status, hm.razao_social,
                             (SELECT COALESCE(SUM(hr.num_vagas), 0)
                                FROM tb_loc_camps l
                                JOIN tb_horarios hr ON hr.id_loc_camp_fk = l.id_loc_camp
                               WHERE l.id_campanha_fk = c.id_campanha) AS vagas,
                             (SELECT COUNT(*)
                                FROM tb_loc_camps l
                                JOIN tb_horarios hr ON hr.id_loc_camp_fk = l.id_loc_camp
                                JOIN tb_inscricoes i ON i.id_horario_fk = hr.id_horario
                               WHERE l.id_campanha_fk = c.id_campanha
                                 AND i.status IN ('confirmada', 'compareceu')) AS inscritos
                        FROM tb_campanhas c
                        JOIN tb_hemocentros hm ON hm.id_hemocentro = c.id_hemocentro_fk
                       WHERE 1 = 1 $onde
                       ORDER BY c.data_inicio DESC, c.id_campanha DESC");
$sql->execute($param);
$minhas = $sql->fetchAll();

// Indicadores: campanhas publicadas que ainda não terminaram e as inscrições delas.
$hoje = (new DateTimeImmutable('today'))->format('Y-m-d');
$ativas = 0;
$inscritos_ativas = 0;
foreach ($minhas as $c) {
  if ($c['status'] === 'publicada' && $c['data_fim'] >= $hoje) {
    $ativas++;
    $inscritos_ativas += (int) $c['inscritos'];
  }
}

$sql = $pdo->prepare("SELECT COUNT(*)
                        FROM tb_lembretes lb
                        JOIN tb_inscricoes i  ON i.id_inscricao = lb.id_inscricao_fk
                        JOIN tb_horarios hr   ON hr.id_horario = i.id_horario_fk
                        JOIN tb_loc_camps l   ON l.id_loc_camp = hr.id_loc_camp_fk
                        JOIN tb_campanhas c   ON c.id_campanha = l.id_campanha_fk
                       WHERE lb.status = 'enviado' $onde");
$sql->execute($param);
$lembretes_enviados = (int) $sql->fetchColumn();

// Inscrições feitas nas últimas 4 semanas (a barra da direita é a semana atual).
$sql = $pdo->prepare("SELECT DATEDIFF(CURDATE(), DATE(i.criada_em)) AS dias
                        FROM tb_inscricoes i
                        JOIN tb_horarios hr ON hr.id_horario = i.id_horario_fk
                        JOIN tb_loc_camps l ON l.id_loc_camp = hr.id_loc_camp_fk
                        JOIN tb_campanhas c ON c.id_campanha = l.id_campanha_fk
                       WHERE i.status IN ('confirmada', 'compareceu')
                         AND i.criada_em >= CURDATE() - INTERVAL 27 DAY $onde");
$sql->execute($param);
$semanas = [0, 0, 0, 0];
foreach ($sql->fetchAll(PDO::FETCH_COLUMN) as $dias) {
  $dias = (int) $dias;
  if ($dias >= 0 && $dias <= 27) $semanas[3 - intdiv($dias, 7)]++;
}
$maior = max($semanas);

$rotulos = ['rascunho' => 'Rascunho', 'publicada' => 'Publicada', 'encerrada' => 'Encerrada', 'cancelada' => 'Cancelada'];

$titulo = 'VidaDoadora — Painel';
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($titulo) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="painel">

  <?php menu_painel('campanhas'); ?>

  <main class="conteudo">
    <div class="cabecalho">
      <h1><?= $eh_admin ? 'Campanhas de todos os hemocentros' : 'Painel do hemocentro' . ($hemo ? ' — ' . esc($hemo['razao_social']) : '') ?></h1>
      <a class="btn" href="#">Exportar relatório</a>
    </div>

    <?php if ($situacao === 'pendente'): ?>
    <p class="aviso" role="status"><strong>Cadastro em análise.</strong> Conferimos o CNPJ, o CNES e o documento anexado. Enquanto isso você pode entrar, mas ainda não pode publicar campanhas.</p>
    <?php elseif ($situacao === 'rejeitado'): ?>
    <div class="erros" role="alert"><strong>Cadastro não aprovado.</strong><?= !empty($hemo['motivo_status']) ? ' ' . esc($hemo['motivo_status']) : '' ?> Não é possível publicar campanhas.</div>
    <?php elseif ($situacao === 'suspenso'): ?>
    <div class="erros" role="alert"><strong>Conta suspensa.</strong><?= !empty($hemo['motivo_status']) ? ' ' . esc($hemo['motivo_status']) : '' ?> Não é possível publicar campanhas.</div>
    <?php endif; ?>

    <?php if ($aviso): ?>
    <div class="card sucesso" role="status"><p><?= esc($aviso) ?></p></div>
    <?php endif; ?>

    <div class="indicadores">
      <div class="card"><span class="cinza pequeno">Campanhas ativas</span><strong><?= $ativas ?></strong></div>
      <div class="card"><span class="cinza pequeno">Inscritos nas campanhas ativas</span><strong><?= $inscritos_ativas ?></strong></div>
      <div class="card"><span class="cinza pequeno">Lembretes enviados</span><strong><?= $lembretes_enviados ?></strong></div>
    </div>

    <div class="colunas">
      <div class="card principal tabela">
        <h2>Campanhas</h2>
        <?php if (!$minhas): ?>
        <p class="cinza"><?= $pode_criar ? 'Você ainda não criou campanhas. Use o formulário ao lado.' : 'Nenhuma campanha por aqui ainda.' ?></p>
        <?php else: ?>
        <table>
          <tr><th>Nome</th><th>Data</th><th>Inscritos</th><th>Status</th><th></th></tr>
          <?php foreach ($minhas as $c):
            $ini = new DateTimeImmutable($c['data_inicio']);
            $fimc = new DateTimeImmutable($c['data_fim']);
          ?>
          <tr>
            <td><?= esc($c['nome']) ?><?= $eh_admin ? '<br><span class="cinza pequeno">' . esc($c['razao_social']) . '</span>' : '' ?></td>
            <td><?= $ini->format('d/m') ?><?= $c['data_fim'] !== $c['data_inicio'] ? ' a ' . $fimc->format('d/m') : '' ?></td>
            <td><a href="painel-inscritos.php?campanha=<?= (int) $c['id_campanha'] ?>"><?= (int) $c['inscritos'] ?>/<?= (int) $c['vagas'] ?></a></td>
            <td><span class="tag"><?= esc($rotulos[$c['status']] ?? $c['status']) ?></span></td>
            <td>
              <div class="acoes-linha">
                <?php if ($pode_criar && in_array($c['status'], ['rascunho', 'publicada']) && $c['data_fim'] >= $hoje): ?>
                <a class="btn claro" href="painel-editar.php?id=<?= (int) $c['id_campanha'] ?>">Editar</a>
                <?php endif; ?>
                <?php if ($pode_criar && $c['status'] === 'rascunho'): ?>
                <form method="post" action="painel.php" style="margin:0">
                  <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                  <input type="hidden" name="acao" value="publicar">
                  <input type="hidden" name="campanha" value="<?= (int) $c['id_campanha'] ?>">
                  <button class="btn claro">Publicar</button>
                </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </table>
        <?php endif; ?>

        <h2>Inscrições por semana</h2>
        <div class="grafico" role="img" aria-label="Gráfico de barras de inscrições nas últimas 4 semanas: <?= implode(', ', $semanas) ?> (da semana mais antiga para a atual)">
          <?php foreach ($semanas as $n): ?>
          <div style="height:<?= $maior > 0 ? max(3, round($n / $maior * 100)) : 3 ?>%" title="<?= $n ?> inscrições"></div>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if ($pode_criar): ?>
      <form class="card lateral" method="post" action="painel.php">
        <h2>Nova campanha</h2>

        <?php if ($erros): ?>
        <div class="erros" role="alert">
          <strong>Confira os campos:</strong>
          <ul><?php foreach ($erros as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <input type="hidden" name="acao" value="nova">

        <label>Nome <input name="nome" value="<?= valor('nome') ?>" maxlength="120" required></label>
        <label>Descrição <textarea name="descricao" rows="3" required><?= valor('descricao') ?></textarea></label>
        <label>Data <input name="data" type="date" value="<?= valor('data') ?>" required></label>
        <label>Inscrições abrem em (opcional) <input name="abrem" type="datetime-local" value="<?= valor('abrem') ?>"></label>

        <fieldset class="campos">
          <legend>Local da coleta</legend>
          <label>Nome do local <input name="local" value="<?= valor('local') ?>" maxlength="100" placeholder="Ex.: Praça da Matriz" required></label>
          <label>Rua <input name="rua" value="<?= valor('rua') ?>" maxlength="120" required></label>
          <label>Número <input name="numero" value="<?= valor('numero') ?>" maxlength="10" placeholder="s/n"></label>
          <label>Bairro <input name="bairro" value="<?= valor('bairro') ?>" maxlength="80" required></label>
          <label>Cidade <input name="cidade" value="<?= valor('cidade', $hemo['cidade'] ?? '') ?>" maxlength="80" required></label>
          <label>UF <input name="uf" value="<?= valor('uf', $hemo['uf'] ?? '') ?>" maxlength="2" required></label>
        </fieldset>

        <fieldset class="campos">
          <legend>Horários de atendimento</legend>
          <label>Início <input name="inicio" type="time" value="<?= valor('inicio', '08:00') ?>" required></label>
          <label>Fim <input name="fim" type="time" value="<?= valor('fim', '12:00') ?>" required></label>
          <label>Um horário a cada
            <select name="intervalo">
              <?php foreach ([15, 20, 30, 45, 60, 90, 120] as $min): ?>
              <option value="<?= $min ?>"<?= (int) campo('intervalo') === $min || ($_SERVER['REQUEST_METHOD'] !== 'POST' && $min === 60) ? ' selected' : '' ?>><?= $min ?> minutos</option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Vagas por horário <input name="vagas" type="number" min="1" max="500" value="<?= valor('vagas', '10') ?>" required></label>
          <p class="cinza pequeno">Cria um horário a cada intervalo, do início até antes do fim.</p>
        </fieldset>

        <label>Ao salvar
          <select name="situacao">
            <option value="rascunho"<?= campo('situacao') !== 'publicada' ? ' selected' : '' ?>>Salvar como rascunho</option>
            <option value="publicada"<?= campo('situacao') === 'publicada' ? ' selected' : '' ?>>Publicar agora</option>
          </select>
        </label>
        <button class="btn">Salvar campanha</button>
      </form>
      <?php endif; ?>
    </div>
  </main>

</div>
</body>
</html>
