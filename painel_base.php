<?php
/* painel_base.php — parte comum das telas do painel do hemocentro (painel.php, painel-editar.php, painel-inscritos.php).
   Faz o que toda tela do painel precisa antes de qualquer coisa:
     - só entra quem está logado como hemocentro (ou admin);
     - descobre o hemocentro do usuário e se ele já pode publicar/editar campanhas;
     - monta o filtro "só o que é meu" (o admin vê tudo).
   Depois do include ficam disponíveis: $con, $eh_admin, $hemo, $situacao, $pode_publicar, $id_hemo,
   $pode_criar, $onde, $param e as funções menu_painel(), acoes_hemocentro() e decidir_hemocentro(). */
include_once 'funcoes.php';
include_once 'conexao.php';

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
if (empty($_SESSION['usuario'])) {
  header('Location: login.php');
  exit;
}
if ($_SESSION['usuario']['perfil'] === 'doador') {
  header('Location: index.php');
  exit;
}
date_default_timezone_set('America/Sao_Paulo');

$eh_admin = $_SESSION['usuario']['perfil'] === 'admin';

$sql = executar($con, 'SELECT id_hemocentro, razao_social, cidade, uf, status, motivo_status FROM tb_hemocentros WHERE id_responsavel_fk = ?', [$_SESSION['usuario']['id']]);
$hemo = linha($sql) ?: null;   // administrador não tem hemocentro

$situacao      = $eh_admin ? 'aprovado' : ($hemo['status'] ?? 'pendente');
$pode_publicar = $situacao === 'aprovado';
$id_hemo       = $hemo ? (int) $hemo['id_hemocentro'] : 0;
$pode_criar    = $pode_publicar && $hemo;   // quem cria e edita é o responsável de um hemocentro aprovado

// Filtro das consultas: o hemocentro só vê o que é dele; o admin vê tudo.
$onde  = $eh_admin ? '' : ' AND c.id_hemocentro_fk = ?';
$param = $eh_admin ? [] : [$id_hemo];

// Formatadores usados nas telas do administrador.
function formatar_cnpj($n) {
  $n = so_numeros($n);
  return strlen($n) === 14 ? preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $n) : $n;
}
function formatar_cpf($n) {
  $n = so_numeros($n);
  return strlen($n) === 11 ? preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $n) : $n;
}

// Decisões que o administrador pode tomar sobre um cadastro de hemocentro.
// ação => situação nova, de quais situações pode partir, se exige motivo e o aviso mostrado depois.
// Usada por admin-hemocentro.php (tela de análise) e admin-decidir.php (botões Aceitar/Negar da lista).
function acoes_hemocentro() {
  return [
    'aprovar'   => ['novo' => 'aprovado',  'de' => ['pendente', 'rejeitado', 'suspenso'], 'motivo' => false,
                    'aviso' => 'Cadastro aceito. O hemocentro já pode publicar campanhas.'],
    'rejeitar'  => ['novo' => 'rejeitado', 'de' => ['pendente'], 'motivo' => true,
                    'aviso' => 'Cadastro negado. O motivo aparece para o responsável no painel dele.'],
    'suspender' => ['novo' => 'suspenso',  'de' => ['aprovado'], 'motivo' => true,
                    'aviso' => 'Hemocentro suspenso. As campanhas dele saíram do site.'],
  ];
}

// Aplica a decisão no banco. Devolve [deu_certo, mensagem].
// O "AND status IN (...)" garante que ninguém decidiu o mesmo cadastro um instante antes.
function decidir_hemocentro($con, $id, $acao, $motivo) {
  $acoes = acoes_hemocentro();
  if (!isset($acoes[$acao])) return [false, 'Ação inválida.'];
  $a = $acoes[$acao];
  if ($a['motivo'] && (mb_strlen($motivo) < 10 || mb_strlen($motivo) > 1000)) {
    return [false, 'Explique o motivo em 10 a 1000 caracteres. O responsável vai ler essa mensagem.'];
  }
  $marcas = implode(',', array_fill(0, count($a['de']), '?'));
  $up = executar($con, "UPDATE tb_hemocentros
                          SET status = ?, motivo_status = ?, aprovado_por_fk = ?, aprovado_em = NOW()
                        WHERE id_hemocentro = ? AND status IN ($marcas)", array_merge([$a['novo'], $a['motivo'] ? $motivo : null, (int) $_SESSION['usuario']['id'], (int) $id], $a['de']));
  if (mysqli_stmt_affected_rows($up) === 1) return [true, $a['aviso']];
  return [false, 'Esse cadastro mudou de situação (ou não existe mais). Atualize a página e confira.'];
}

// Menu lateral. $ativo = 'visao' ou 'requisicoes' (admin), 'campanhas' ou 'inscritos'.
// O administrador vê um menu próprio, com o número de requisições (cadastros de hemocentro) aguardando análise.
function menu_painel($ativo) {
  global $eh_admin, $con;
  $item = function ($chave, $href, $texto) use ($ativo) {
    return '<a' . ($ativo === $chave ? ' class="ativo" aria-current="page"' : '') . ' href="' . $href . '">' . $texto . '</a>';
  };
  ?>
  <aside class="menu">
    
    <nav>
      <?php if ($eh_admin):
        $pendentes = (int) coluna(executar($con, "SELECT COUNT(*) FROM tb_hemocentros WHERE status = 'pendente'"));
      ?>
      <?= $item('visao', 'admin.php', 'Visão geral') ?>
      <?= $item('requisicoes', 'admin-requisicoes.php', 'Requisições' . ($pendentes > 0 ? ' <span class="selo-menu" title="Cadastros aguardando análise">' . $pendentes . '</span>' : '')) ?>
      <?= $item('campanhas', 'painel.php', 'Campanhas') ?>
      <?= $item('inscritos', 'painel-inscritos.php', 'Inscritos') ?>
      <?= $item('relatorios', 'relatorios.php', 'Relatórios') ?>
      <?php else: ?>
      <?= $item('campanhas', 'painel.php', 'Campanhas') ?>
      <?= $item('inscritos', 'painel-inscritos.php', 'Inscritos') ?>
      <a href="#">Lembretes</a>
      <?= $item('relatorios', 'relatorios.php', 'Relatórios') ?>
      <?php endif; ?>
      <a href="logout.php">Sair</a>
    </nav>
  </aside>
  <?php
}