<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/Auth.php';
iniciarSessao();

// Sair só por POST com token: link GET poderia ser acionado
// por outro site e deslogar o usuário sem ele querer.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    Auth::logout();
}
redirect('login.php');
