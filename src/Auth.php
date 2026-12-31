<?php

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/seguranca.php';

/**
 * Autenticação de usuários com sessão.
 *
 * As senhas nunca são guardadas em texto puro: o banco armazena
 * apenas o hash gerado por password_hash() e a conferência é
 * feita com password_verify().
 */
class Auth
{
    /** Tenta entrar com e-mail e senha. Retorna true em caso de sucesso. */
    public static function login(string $email, string $password): bool
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT id, nome, email, senha_hash FROM usuarios WHERE email = :email'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        $hash = $user ? $user['senha_hash'] : HASH_DUMMY_LOGIN;
        if (!$user || !password_verify($password, $hash)) {
            return false;
        }

        // Novo ID de sessão após o login evita fixação de sessão.
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']); // token novo depois do login
        $_SESSION['user'] = [
            'id'    => (int) $user['id'],
            'nome'  => $user['nome'],
            'email' => $user['email'],
        ];

        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /** Bloqueia o acesso de quem não está logado. */
    public static function requireLogin(): void
    {
        if (self::user() === null) {
            header('Location: login.php');
            exit;
        }
    }
}
