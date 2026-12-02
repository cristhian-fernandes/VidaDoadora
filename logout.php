<?php
/* logout.php — sai da conta: apaga a sessão e volta para o início. */
session_start();
$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;