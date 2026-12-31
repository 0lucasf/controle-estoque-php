<?php

require_once __DIR__ . '/seguranca.php';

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

/** Inicia a sessão com cookie protegido (HttpOnly + SameSite). */
function iniciarSessao(): void
{
    enviarHeadersSeguranca();
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure'   => requisicaoHttps(),
        ]);
    }
}

/**
 * Lê um campo de formulário como texto. Se vier array ou outro
 * tipo (requisição montada na mão), devolve '' em vez de quebrar.
 */
function texto(mixed $valor): string
{
    return is_string($valor) ? $valor : '';
}

/**
 * Converte valor digitado em dinheiro para float, aceitando os
 * formatos "49,90", "49.90" e "1.234,56". Devolve null se não
 * for um valor válido com no máximo duas casas decimais.
 */
function parseValorMonetario(string $valor): ?float
{
    $valor = trim(str_replace(['R$', ' '], '', $valor));
    // Com vírgula decimal, ponto só vale como milhar em grupos de
    // três ("1.234,56" sim; "1.2.3,45" e "12.34,56" não — antes os
    // pontos eram só apagados e "1.2.3,45" virava 123,45). Sem
    // vírgula, o ponto é decimal com no máximo duas casas.
    if (!preg_match('/^\d{1,3}(\.\d{3})+,\d{1,2}$|^\d+(,\d{1,2})?$|^\d+\.\d{1,2}$/', $valor)) {
        return null;
    }
    if (str_contains($valor, ',')) {
        $valor = str_replace(['.', ','], ['', '.'], $valor);
    }
    return round((float) $valor, 2);
}

/** Inteiro dentro de uma faixa, ou null se o texto não for inteiro. */
function inteiroNaFaixa(string $valor, int $min, int $max): ?int
{
    $n = filter_var(trim($valor), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min, 'max_range' => $max],
    ]);
    return $n === false ? null : $n;
}

/** Escapa os curingas do LIKE para a busca tratar % e _ como texto. */
function escaparLike(string $termo): string
{
    return addcslashes($termo, '%_\\');
}
