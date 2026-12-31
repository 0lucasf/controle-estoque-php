<?php
/**
 * Configuração de exemplo.
 *
 * Copie este arquivo para "config.php" e ajuste os dados do seu MySQL:
 *     cp config.example.php config.php
 *
 * O config.php está no .gitignore e nunca deve ser enviado ao GitHub.
 */
return [
    'db_host'    => '127.0.0.1',
    'db_name'    => 'controle_estoque',
    'db_user'    => 'root',
    'db_pass'    => '',
    'db_charset' => 'utf8mb4',
    // Credencial de demonstração e senha de banco padrão só são
    // aceitas em localhost. Para uma demonstração pública
    // consciente, mude para true; em uso real, troque as senhas.
    'permitir_credencial_demo' => false,
];
