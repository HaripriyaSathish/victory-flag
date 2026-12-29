<?php
declare(strict_types=1);

/** Everything the public website needs. SMTP and auto-reply settings are never included. */
function site_content(): array
{
    $settings = array_filter(
        settings(),
        fn($key) => !str_starts_with($key, 'smtp_') && !str_starts_with($key, 'autoreply_'),
        ARRAY_FILTER_USE_KEY
    );
    $rows = fn(string $table) => q("SELECT * FROM $table WHERE is_active = 1 ORDER BY sort_order, id")->fetchAll();
    $tokens = [
        '{phone}' => preg_replace('/[^+\d]/', '', $settings['phone'] ?? ''),
        '{email}' => $settings['email'] ?? '',
    ];
    return [
        'settings' => $settings,
        'sections' => $rows('sections'),
        'nav' => $rows('nav_links'),
        'heroFeatures' => $rows('hero_features'),
        'highlights' => $rows('highlights'),
        'missionCards' => $rows('mission_cards'),
        'services' => $rows('services'),
        'processSteps' => $rows('process_steps'),
        'whyCards' => $rows('why_cards'),
        'faqs' => $rows('faqs'),
        'social' => $rows('social_links'),
        'floating' => array_map(fn($row) => ['url' => strtr($row['url'], $tokens)] + $row, $rows('floating_buttons')),
    ];
}
