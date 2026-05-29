<?php
/**
 * includes/functions.php
 * Funzioni helper riutilizzabili in tutta l'applicazione.
 * Incluso automaticamente da session.php.
 */

// ── Output / Sicurezza ────────────────────────────────────

/**
 * Escape HTML sicuro (alias corto).
 * Già definito in session.php — qui esteso con cast null-safe.
 */
if (!function_exists('e')) {
    function e(mixed $val): string {
        return htmlspecialchars((string)($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/**
 * Tronca una stringa a $max caratteri aggiungendo '…' se necessario.
 */
function truncate(string $str, int $max = 80): string {
    return mb_strlen($str) > $max ? mb_substr($str, 0, $max) . '…' : $str;
}

/**
 * Formatta una data MySQL (Y-m-d) in formato italiano (d/m/Y).
 */
function fmtDate(?string $date, string $format = 'd/m/Y'): string {
    if (!$date) return '—';
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

/**
 * Formatta un datetime MySQL in data+ora italiana.
 */
function fmtDateTime(?string $dt): string {
    return fmtDate($dt, 'd/m/Y H:i');
}

/**
 * Restituisce la classe CSS del badge in base allo stato record.
 */
function statoBadge(string $stato): string {
    return match ($stato) {
        'attivo'     => 'gp-badge-attivo',
        'archiviato' => 'gp-badge-archiviato',
        'bozza'      => 'gp-badge-bozza',
        default      => 'gp-badge-archiviato',
    };
}

/**
 * Restituisce la classe CSS del badge in base alla priorità.
 */
function prioritaBadge(int $priorita): string {
    return match ($priorita) {
        1 => 'gp-badge-alta',
        2 => 'gp-badge-media',
        3 => 'gp-badge-bassa',
        default => 'gp-badge-media',
    };
}

/**
 * Etichetta testuale della priorità.
 */
function prioritaLabel(int $priorita): string {
    return match ($priorita) {
        1 => 'Alta',
        2 => 'Media',
        3 => 'Bassa',
        default => '—',
    };
}

// ── Risposta JSON ─────────────────────────────────────────

/**
 * Emette una risposta JSON e termina l'esecuzione.
 */
function jsonResponse(bool $success, string $message, array $extra = []): never {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

// ── Validazione ───────────────────────────────────────────

/**
 * Valida e sanitizza un parametro GET/POST intero.
 * Restituisce $default se il valore è assente o non numerico.
 */
function intParam(string $key, int $default = 0, string $method = 'GET'): int {
    $source = $method === 'POST' ? $_POST : $_GET;
    return isset($source[$key]) ? (int)$source[$key] : $default;
}

/**
 * Valida e sanitizza un parametro stringa (trim + htmlspecialchars).
 */
function strParam(string $key, string $default = '', string $method = 'GET'): string {
    $source = $method === 'POST' ? $_POST : $_GET;
    return htmlspecialchars(trim($source[$key] ?? $default), ENT_QUOTES, 'UTF-8');
}

/**
 * Controlla che la request sia POST, altrimenti risponde JSON con errore.
 */
function requirePost(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Metodo non consentito.');
    }
}

// ── Paginazione ───────────────────────────────────────────

/**
 * Calcola offset e restituisce metadati paginazione.
 * Ritorna: ['page', 'limit', 'offset', 'total_pages']
 */
function paginate(int $totalRows, int $perPage = RECORDS_PER_PAGE): array {
    $page  = max(1, intParam('page', 1));
    $total = (int)ceil($totalRows / $perPage);
    $page  = min($page, max($total, 1));
    return [
        'page'        => $page,
        'limit'       => $perPage,
        'offset'      => ($page - 1) * $perPage,
        'total_pages' => $total,
    ];
}

// ── Sicurezza aggiuntiva ──────────────────────────────────

/**
 * Verifica che la request provenga da XHR (jQuery $.ajax).
 */
function isAjax(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Genera un token CSRF e lo salva in sessione.
 * (Per form tradizionali non-AJAX.)
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica il token CSRF. Termina con errore se non valido.
 */
function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        jsonResponse(false, 'Token CSRF non valido. Ricarica la pagina.');
    }
}

// ── Utilità array ─────────────────────────────────────────

/**
 * Raggruppa un array di record per una chiave.
 * Es.: groupBy($rows, 'categoria') → ['Commerciale' => [...], ...]
 */
function groupBy(array $rows, string $key): array {
    $result = [];
    foreach ($rows as $row) {
        $result[$row[$key] ?? ''][] = $row;
    }
    return $result;
}
