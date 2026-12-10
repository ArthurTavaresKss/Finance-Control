<?php
require_once __DIR__ . '/../includes/auth.php';

// Sair só por POST com token, para que um link externo não encerre a sessão.
require_post_csrf('/perfil');
encerrar_sessao();
redirect('/login');
