<?php
declare(strict_types=1);

/**
 * Plain HTML, structured data and text files for search engines and AI crawlers.
 * Most AI crawlers do not run JavaScript, so everything here is written by PHP from the database.
 */

/** Public address of the site: SITE_URL on a live server, otherwise the address in the browser. */
function base_url(): string
{
    $configured = rtrim(env('SITE_URL'), '/');
    if ($configured !== '' && !preg_match('~^https?://(localhost|127\.|\[::1\])~i', $configured)) {
        return $configured;
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^[a-z0-9.-]+(:\d+)?$/i', $host)) {
        $host = 'localhost';
    }
    return (is_https() ? 'https' : 'http') . '://' . $host;
}

/** Titles use *text* for gold and new lines for line breaks. */
function plain_title(string $text): string
{
    return trim((string) preg_replace('/\s+/', ' ', str_replace('*', '', $text)));
}

function plain_answer(string $text): string
{
    return trim(str_replace('**', '', $text));
}

function paragraphs(string $text): string
{
    $html = '';
    foreach (preg_split('/\n\s*\n/', trim($text)) as $part) {
        if (trim($part) !== '') {
            $html .= '<p>' . preg_replace('/\*\*([^*]+)\*\*/', '<b>$1</b>', nl2br(e(trim($part)), false)) . '</p>';
        }
    }
    return $html;
}

/** The items that belong to each section: key in site_content(), title column, text column. */
function section_items(): array
{
    return [
        'hero' => ['heroFeatures', 'title', ''],
        'highlights' => ['highlights', 'title', ''],
        'mission' => ['missionCards', 'title', 'description'],
        'services' => ['services', 'title', 'description'],
        'process' => ['processSteps', 'title', 'description'],
        'why' => ['whyCards', 'title', 'description'],
        'faq' => ['faqs', 'question', 'answer'],
    ];
}

/** Every visible section as simple HTML. React replaces it as soon as it starts. */
function prerender(array $content): string
{
    $s = $content['settings'];
    $link = fn(string $url, string $text) => $url === '' ? e($text) : '<a href="' . e($url) . '">' . e($text) . '</a>';
    $list = fn(array $rows) => '<ul>' . implode('', array_map(fn($row) => '<li>' . $link($row['url'], $row['label']) . '</li>', $rows)) . '</ul>';
    $company = trim($s['company_name'] . ' ' . ($s['company_suffix'] ?? ''));
    $tel = 'tel:' . preg_replace('/[^+\d]/', '', $s['phone']);
    $contact = '<address><ul><li>' . e($s['label_phone']) . ': ' . $link($tel, $s['phone']) . '</li><li>' . e($s['label_email']) . ': ' . $link('mailto:' . $s['email'], $s['email']) . '</li><li>' . e($s['label_address']) . ': ' . $link($s['map_link'] ?? '', $s['address']) . '</li></ul></address>';

    $html = '<div class="prerender"><header><p><b>' . e($company) . '</b></p><nav aria-label="Main">' . $list(array_filter($content['nav'], fn($row) => $row['location'] === 'header')) . '</nav></header><main>';
    foreach ($content['sections'] as $section) {
        $key = $section['section_key'];
        $tag = $key === 'hero' ? 'h1' : 'h2';
        $html .= '<section id="' . ($key === 'hero' ? 'home' : e($key)) . '">';
        if ($section['eyebrow'] !== '') {
            $html .= '<p>' . e($section['eyebrow']) . '</p>';
        }
        $html .= "<$tag>" . e(plain_title($section['title'])) . "</$tag>" . paragraphs($section['subtitle']) . paragraphs($section['body']);
        [$list_key, $title, $text] = section_items()[$key] ?? ['', '', ''];
        foreach ($content[$list_key] ?? [] as $item) {
            $html .= '<article><h3>' . e($item[$title]) . '</h3>' . ($text !== '' ? paragraphs($item[$text]) : '');
            if (!empty($item['image'])) {
                $html .= '<img loading="lazy" src="/' . e($item['image']) . '" alt="' . e($item['image_alt'] ?? '') . '">';
            }
            $html .= '</article>';
        }
        if ($key === 'contact') {
            $html .= $contact;
        }
        if ($section['button_text'] !== '') {
            $html .= '<p>' . $link($section['button_link'], $section['button_text']) . '</p>';
        }
        $html .= '</section>';
    }
    $html .= '</main><footer><p>' . e($s['footer_tagline'] ?? '') . '</p>' . $contact
        . '<h2>' . e($s['footer_links_title']) . '</h2>' . $list(array_filter($content['nav'], fn($row) => $row['location'] === 'footer'))
        . ($content['social'] ? '<h2>' . e($s['footer_social_title']) . '</h2>' . $list($content['social']) : '')
        . '<p>' . e($s['copyright']) . '</p>' . (!empty($s['credit_text']) ? '<p>' . $link($s['credit_link'] ?? '', $s['credit_text']) . '</p>' : '') . '</footer></div>';
    return $html;
}

/** schema.org data for the company, its services and the FAQs. Hidden sections are left out. */
function structured_data(array $content): array
{
    $s = $content['settings'];
    $base = base_url();
    $shown = array_column($content['sections'], 'section_key');
    $company = trim($s['company_name'] . ' ' . ($s['company_suffix'] ?? ''));
    $business = [
        '@type' => 'ProfessionalService',
        '@id' => "$base/#company",
        'name' => $company,
        'url' => "$base/",
        'logo' => "$base/{$s['logo']}",
        'image' => "$base/{$s['logo']}",
        'description' => $s['meta_description'],
        'telephone' => $s['phone'],
        'email' => $s['email'],
        'address' => $s['address'],
        'areaServed' => 'United Arab Emirates',
    ];
    // Links that only point to a platform's home page are placeholders, not company profiles.
    $profiles = array_values(array_filter(array_column($content['social'], 'url'), fn($url) => trim((string) parse_url($url, PHP_URL_PATH), '/') !== ''));
    if ($profiles) {
        $business['sameAs'] = $profiles;
    }
    if (in_array('services', $shown, true)) {
        $business['hasOfferCatalog'] = ['@type' => 'OfferCatalog', 'name' => $s['footer_services_title'], 'itemListElement' => array_map(
            fn($row) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $row['title'], 'description' => $row['description']]],
            $content['services']
        )];
    }
    $graph = [$business, ['@type' => 'WebSite', '@id' => "$base/#website", 'name' => $company, 'url' => "$base/", 'publisher' => ['@id' => "$base/#company"]]];
    if (in_array('faq', $shown, true) && $content['faqs']) {
        $graph[] = ['@type' => 'FAQPage', '@id' => "$base/#faq", 'mainEntity' => array_map(
            fn($row) => ['@type' => 'Question', 'name' => $row['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => plain_answer($row['answer'])]],
            $content['faqs']
        )];
    }
    return ['@context' => 'https://schema.org', '@graph' => $graph];
}

/** The whole site as Markdown for AI assistants (llmstxt.org). */
function llms_text(array $content): string
{
    $s = $content['settings'];
    $text = '# ' . trim($s['company_name'] . ' ' . ($s['company_suffix'] ?? '')) . "\n\n> {$s['meta_description']}\n";
    foreach ($content['sections'] as $section) {
        $key = $section['section_key'];
        $text .= "\n## " . plain_title($section['title']) . "\n";
        foreach (['subtitle', 'body'] as $column) {
            $text .= $section[$column] !== '' ? "\n{$section[$column]}\n" : '';
        }
        [$list_key, $title, $body] = section_items()[$key] ?? ['', '', ''];
        foreach ($content[$list_key] ?? [] as $item) {
            $text .= $body === '' ? "\n- {$item[$title]}" : "\n### {$item[$title]}\n\n" . plain_answer($item[$body]) . "\n";
        }
        $text .= $list_key !== '' && $body === '' ? "\n" : '';
    }
    return $text . "\n## Contact details\n\n- {$s['label_phone']}: {$s['phone']}\n- {$s['label_email']}: {$s['email']}\n- {$s['label_address']}: {$s['address']}\n- Website: " . base_url() . "/\n";
}

function robots_text(): string
{
    $bots = ['*', 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-User', 'Claude-SearchBot', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Googlebot', 'Bingbot', 'Applebot', 'Applebot-Extended', 'Amazonbot', 'meta-externalagent', 'DuckAssistBot', 'MistralAI-User', 'CCBot'];
    return "# Search engines and AI assistants may read the whole website.\n"
        . implode('', array_map(fn($bot) => "User-agent: $bot\n", $bots))
        . "Allow: /\nDisallow: /admin/\n\nSitemap: " . base_url() . "/sitemap.xml\n";
}

function sitemap_xml(): string
{
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\"><url><loc>" . e(base_url()) . "/</loc></url></urlset>\n";
}

/** Where security researchers can report a problem (RFC 9116). */
function security_text(): string
{
    return 'Contact: mailto:' . setting('email') . "\nExpires: " . gmdate('Y-m-d\T00:00:00\Z', time() + 330 * 86400) . "\nPreferred-Languages: en\nCanonical: " . base_url() . "/.well-known/security.txt\n";
}
