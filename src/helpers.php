<?php

/**
 * Funções auxiliares usadas pelas páginas.
 */

/** Escapa texto para exibição segura no HTML (proteção contra XSS). */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Formata um valor em reais: 1234.5 -> "R$ 1.234,50". */
function moeda(float $value): string
{
    return 'R$ ' . number_format($value, 2, ',', '.');
}

/** Formata data/hora do banco para o padrão brasileiro. */
function dataBr(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }
    $date = DateTime::createFromFormat('Y-m-d H:i:s', $datetime);
    return $date ? $date->format('d/m/Y H:i') : $datetime;
}

/** Gera (ou reutiliza) o token CSRF da sessão. */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Campo oculto com o token CSRF, para usar dentro dos formulários. */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/** Confere o token CSRF enviado; encerra a requisição se for inválido. */
function csrfCheck(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrfToken(), $sent)) {
        http_response_code(419);
        exit('Token de segurança inválido. Volte e tente novamente.');
    }
}

/** Guarda uma mensagem rápida (flash) para exibir após o redirecionamento. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Recupera e apaga a mensagem flash, se houver. */
function getFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** Redireciona para outra página e encerra o script. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}
