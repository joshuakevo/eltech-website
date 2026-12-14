<?php
/**
 * Course catalogue. Live courses have their lessons in academy/content/<slug>.php.
 * To launch another course: write its content file, then set 'status' => 'live'.
 * 'price' is the default full-course price in UGX; the admin page (Prices tab) can override it.
 */

function course_catalog(): array
{
    return [
        'ai-beyond-chatgpt' => [
            'title' => 'AI Beyond ChatGPT',
            'tagline' => 'Meet the AI tools that do more than chat.',
            'level' => 'Beginner',
            'icon' => 'bi-stars',
            'status' => 'live',
            'price' => 38000, // UGX, full course
        ],
        'automate-with-ai' => [
            'title' => 'Automate Your Business with AI',
            'tagline' => 'Let AI handle the repetitive work.',
            'level' => 'Beginner to intermediate',
            'icon' => 'bi-gear-wide-connected',
            'status' => 'live',
            'price' => 60000, // UGX, full course
        ],
        'data-analysis-with-ai' => [
            'title' => 'Data Analysis with AI',
            'tagline' => 'Turn your numbers into decisions.',
            'level' => 'Intermediate',
            'icon' => 'bi-graph-up-arrow',
            'status' => 'live',
            'price' => 60000, // UGX, full course
        ],
        'ai-for-marketing' => [
            'title' => 'AI for Marketing & Content',
            'tagline' => 'Create more, faster, in your own voice.',
            'level' => 'Beginner',
            'icon' => 'bi-megaphone',
            'status' => 'live',
            'price' => 50000, // UGX, full course
        ],
        'ai-for-managers' => [
            'title' => 'AI for Managers & Teams',
            'tagline' => 'Lead your team into AI, safely.',
            'level' => 'All levels',
            'icon' => 'bi-people',
            'status' => 'live',
            'price' => 50000, // UGX, full course
        ],
        'build-apps-with-ai' => [
            'title' => 'Build Apps with AI',
            'tagline' => 'Turn your idea into a working tool, without code.',
            'level' => 'Intermediate',
            'icon' => 'bi-phone',
            'status' => 'live',
            'price' => 60000, // UGX, full course
        ],
    ];
}

// Full course (catalogue info + lessons) for a live course, or null
function load_course(string $slug): ?array
{
    $catalog = course_catalog();
    if (!isset($catalog[$slug]) || $catalog[$slug]['status'] !== 'live' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
        return null;
    }
    $content = require dirname(__DIR__) . '/content/' . $slug . '.php';
    // Intro video, if one has been rendered: assets/video/<slug>-intro.mp4 (+ .jpg poster)
    $intro = is_file(dirname(__DIR__, 2) . "/assets/video/$slug-intro.mp4") ? "$slug-intro" : null;
    return array_merge($catalog[$slug], $content, ['slug' => $slug, 'price' => course_prices()[$slug], 'intro' => $intro]);
}

/** Current full-course prices in UGX: the admin's price if set, otherwise the default above. */
function course_prices(): array
{
    static $prices = null;
    if ($prices === null) {
        $prices = array_map(fn ($c) => (int) $c['price'], course_catalog() + lugbara_products());
        foreach (db()->query('SELECT course, price FROM academy_prices') as $row) {
            if (isset($prices[$row['course']])) {
                $prices[$row['course']] = (int) $row['price'];
            }
        }
    }
    return $prices;
}

function find_lesson(array $course, string $slug): ?int
{
    foreach ($course['lessons'] as $i => $lesson) {
        if ($lesson['slug'] === $slug) {
            return $i;
        }
    }
    return null;
}

/* ---------- Lugbara Learn (eltech-systems.com/lugbara) ----------
 * Paid through the same Marz Pay account and payment tables as the AI courses.
 * A product unlocks one or more Lugbara levels; the pass lasts a year.
 * Prices can be changed on the admin page (Prices tab), like the AI courses. */

function lugbara_products(): array
{
    return [
        'lugbara-easy' => ['title' => 'Lugbara Starter', 'price' => 15000, 'unlocks' => ['easy'], 'days' => 0],
        'lugbara-medium' => ['title' => 'Everyday Lugbara', 'price' => 25000, 'unlocks' => ['medium'], 'days' => 0],
        'lugbara-pass' => ['title' => 'Lugbara all-access pass (1 year)', 'price' => 80000, 'unlocks' => ['easy', 'medium', 'hard'], 'days' => 365],
    ];
}

function is_lugbara_product(string $slug): bool
{
    return isset(lugbara_products()[$slug]);
}

/** A Lugbara product with its current price, shaped like load_course() for the payment code. */
function lugbara_product(string $slug): ?array
{
    $products = lugbara_products();
    if (!isset($products[$slug])) {
        return null;
    }
    return array_merge($products[$slug], ['slug' => $slug, 'price' => course_prices()[$slug]]);
}

/**
 * What a student has unlocked in Lugbara Learn:
 * ['levels' => ['easy', ...], 'pass_until' => 'Y-m-d' or null]
 */
function lugbara_access(int $userId): array
{
    $products = lugbara_products();
    $stmt = db()->prepare("SELECT course, granted_at FROM academy_access WHERE user_id = ? AND course LIKE 'lugbara-%'");
    $stmt->execute([$userId]);
    $levels = [];
    $passUntil = null;
    foreach ($stmt->fetchAll() as $row) {
        $p = $products[$row['course']] ?? null;
        if (!$p) {
            continue;
        }
        if ($p['days'] > 0) {
            $until = strtotime($row['granted_at'] . ' +' . $p['days'] . ' days');
            if ($until < time()) {
                continue; // expired pass
            }
            $passUntil = date('Y-m-d', $until);
        }
        $levels = array_merge($levels, $p['unlocks']);
    }
    return ['levels' => array_values(array_unique($levels)), 'pass_until' => $passUntil];
}

/** True when buying this Lugbara product would give the student nothing new. */
function lugbara_already_has(int $userId, string $slug): bool
{
    $access = lugbara_access($userId);
    if ($slug === 'lugbara-pass') {
        return $access['pass_until'] !== null;
    }
    return !array_diff(lugbara_products()[$slug]['unlocks'], $access['levels']);
}
