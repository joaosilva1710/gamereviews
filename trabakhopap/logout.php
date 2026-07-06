<?php
require_once 'includes/sessao.php';
session_destroy();
header("Location: index.php");
exit();
?>
