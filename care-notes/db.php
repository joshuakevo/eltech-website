<?php
/**
 * Care notes for Mum - shared database setup for save.php and view.php.
 * Uses the same database as Eltech Academy (config lives above public_html).
 */
declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'db.php') {
    http_response_code(404);
    exit;
}

header('X-Robots-Tag: noindex, nofollow');

function care_db(): PDO
{
    $pdo = db();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS care_notes (
            id VARCHAR(40) NOT NULL PRIMARY KEY,
            nurse VARCHAR(190) NOT NULL DEFAULT '',
            started TINYINT UNSIGNED NOT NULL DEFAULT 0,
            view_json MEDIUMTEXT NOT NULL,
            data_json MEDIUMTEXT NOT NULL,
            sent_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    return $pdo;
}

// The answers as plain text, section by section (for email and "Copy as text")
function care_text(array $view, string $nurse): string
{
    $out = ['CARE NOTES FOR MUM'];
    if ($nurse !== '') {
        $out[] = 'From ' . $nurse;
    }
    foreach ($view as $sec) {
        if (empty($sec['items'])) {
            continue;
        }
        $out[] = '';
        $out[] = ($sec['n'] ?? '') . '. ' . strtoupper((string) ($sec['title'] ?? ''));
        foreach ($sec['items'] as $it) {
            $a = (string) ($it['a'] ?? '');
            $out[] = ($it['q'] ?? '') . ':' . (str_contains($a, "\n") ? "\n" : ' ') . $a;
        }
    }
    return implode("\n", $out);
}
