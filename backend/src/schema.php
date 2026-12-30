<?php
declare(strict_types=1);
/**
 * Describes every editable area. The admin pages are generated from this file.
 * Field: [label, type, options]. Types: text, textarea, icon, image, color, link, select, number, email, digits, switch, password.
 */

const TITLE_HINT = 'Put *stars* around words to show them in gold. Press Enter for a new line.';

function section_schema(): array
{
    $eyebrow = ['Small heading', 'text', ['max' => 160]];
    $title = ['Title', 'textarea', ['required' => true, 'hint' => TITLE_HINT, 'rows' => 3]];
    $subtitle = ['Description', 'textarea', ['rows' => 3]];
    $image = fn(string $label) => [$label, 'image', []];
    $alt = ['image_alt' => ['Picture description', 'text', ['max' => 255, 'hint' => 'Read aloud to blind visitors and used by search engines.']]];
    $button = ['button_text' => ['Button text', 'text', ['max' => 80]], 'button_link' => ['Button link', 'link', ['hint' => 'Example: #services, #contact or https://...']]];
    return [
        'hero' => ['icon' => '_flag', 'items' => ['hero_features'], 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $subtitle] + $button + ['image' => $image('Background picture')] + $alt],
        'highlights' => ['icon' => 'star', 'items' => ['highlights'], 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $subtitle]],
        'about' => ['icon' => '_info', 'items' => [], 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'body' => ['Text', 'textarea', ['rows' => 12, 'hint' => 'Leave an empty line between paragraphs.']]] + $button + ['image' => $image('Picture')] + $alt],
        'mission' => ['icon' => 'target', 'items' => ['mission_cards'], 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'body' => ['Mission text', 'textarea', ['rows' => 4]], 'image' => $image('Background picture')] + $alt],
        'services' => ['icon' => 'briefcase', 'items' => ['services'], 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $subtitle]],
        'process' => ['icon' => '_steps', 'items' => ['process_steps'], 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $subtitle]],
        'cta' => ['icon' => 'campaign', 'items' => [], 'fields' => ['title' => $title, 'subtitle' => $subtitle] + $button + ['image' => $image('Picture')] + $alt],
        'why' => ['icon' => 'shield', 'items' => ['why_cards'], 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $subtitle, 'image' => $image('Background picture')] + $alt],
        'faq' => ['icon' => '_faq', 'items' => ['faqs'], 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $subtitle, 'image' => $image('Picture')] + $alt],
        'contact' => ['icon' => 'phone', 'items' => [], 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $subtitle, 'image' => $image('Background picture')] + $alt],
    ];
}

function item_schema(): array
{
    $title = ['Title', 'text', ['required' => true, 'max' => 160]];
    $description = ['Description', 'textarea', ['required' => true, 'rows' => 5]];
    $icon = ['Icon', 'icon', []];
    $image = ['Picture', 'image', ['required' => true]];
    $alt = ['Picture description', 'text', ['max' => 255, 'hint' => 'Read aloud to blind visitors and used by search engines.']];
    return [
        'hero_features' => ['name' => 'Hero features', 'one' => 'Feature', 'label' => 'title', 'section' => 'hero', 'fields' => ['title' => ['Title', 'text', ['required' => true, 'max' => 120]], 'icon' => $icon]],
        'highlights' => ['name' => 'Highlight cards', 'one' => 'Highlight', 'label' => 'title', 'section' => 'highlights', 'fields' => ['title' => $title, 'icon' => $icon, 'image' => $image, 'image_alt' => $alt]],
        'mission_cards' => ['name' => 'Mission cards', 'one' => 'Card', 'label' => 'title', 'section' => 'mission', 'fields' => ['title' => $title, 'description' => $description, 'icon' => $icon]],
        'services' => ['name' => 'Services', 'one' => 'Service', 'label' => 'title', 'section' => 'services', 'fields' => ['title' => $title, 'description' => $description, 'details' => ['"Learn more" text', 'textarea', ['rows' => 6, 'hint' => 'Opens in a pop-up when a visitor clicks the button. Leave empty to use the button as a normal link.']], 'icon' => $icon, 'image' => $image, 'image_alt' => $alt, 'button_text' => ['Button text', 'text', ['max' => 80]], 'button_link' => ['Button link', 'link', ['hint' => '#contact opens the contact form with this service selected.']]]],
        'process_steps' => ['name' => 'Process steps', 'one' => 'Step', 'label' => 'title', 'section' => 'process', 'fields' => ['title' => $title, 'description' => $description, 'image' => $image, 'image_alt' => $alt]],
        'why_cards' => ['name' => 'Reason cards', 'one' => 'Card', 'label' => 'title', 'section' => 'why', 'fields' => ['title' => $title, 'description' => $description, 'icon' => $icon]],
        'faqs' => ['name' => 'Questions', 'one' => 'Question', 'label' => 'question', 'section' => 'faq', 'fields' => ['question' => ['Question', 'text', ['required' => true, 'max' => 255]], 'answer' => ['Answer', 'textarea', ['required' => true, 'rows' => 9, 'hint' => 'Put **two stars** around text to make it bold.']]]],
        'nav_links' => ['name' => 'Menu links', 'one' => 'Menu link', 'label' => 'label', 'icon' => '_link', 'extra' => 'location', 'fields' => ['label' => ['Text', 'text', ['required' => true, 'max' => 80]], 'url' => ['Link', 'link', ['required' => true, 'hint' => 'Sections: #home #highlights #about #mission #services #process #why #faq #contact']], 'location' => ['Show in', 'select', ['options' => ['header' => 'Top menu', 'footer' => 'Footer']]]]],
        'social_links' => ['name' => 'Social links', 'one' => 'Social link', 'label' => 'label', 'icon' => '_share', 'extra' => 'url', 'fields' => ['label' => ['Name', 'text', ['required' => true, 'max' => 80]], 'icon' => $icon, 'url' => ['Profile link', 'link', ['required' => true]]]],
        'floating_buttons' => ['name' => 'Floating icons', 'one' => 'Floating icon', 'label' => 'label', 'icon' => '_float', 'extra' => 'url', 'fields' => ['label' => ['Name', 'text', ['required' => true, 'max' => 80]], 'icon' => $icon, 'url' => ['Link', 'link', ['required' => true, 'hint' => 'Use {phone} or {email} to insert your contact settings. Example: tel:{phone}']], 'color' => ['Colour', 'color', []]]],
    ];
}

function settings_schema(): array
{
    $text = fn(string $label, bool $required = true) => [$label, 'text', ['required' => $required, 'max' => 160]];
    return [
        'brand' => ['name' => 'Logo & Favicon', 'icon' => '_image', 'fields' => [
            'logo' => ['Logo', 'image', ['required' => true, 'hint' => 'A PNG or WebP with a transparent background looks best.']],
            'logo_alt' => ['Logo description', 'text', ['max' => 160, 'hint' => 'Read aloud to blind visitors and used by search engines.']],
            'favicon' => ['Favicon (browser tab icon)', 'image', ['required' => true, 'hint' => 'Square picture, 64 x 64 or larger.']],
            'company_name' => $text('Company name'), 'company_suffix' => $text('Second line', false),
            'header_button_text' => $text('Header button text'), 'header_button_link' => ['Header button link', 'link', ['required' => true]],
        ]],
        'seo' => ['name' => 'SEO', 'icon' => '_seo', 'fields' => [
            'meta_title' => ['SEO title', 'text', ['required' => true, 'max' => 120, 'hint' => 'Shown in Google and the browser tab. About 60 characters is ideal.']],
            'meta_keywords' => ['SEO keywords', 'textarea', ['rows' => 3, 'hint' => 'Separate keywords with commas.']],
            'meta_description' => ['SEO description', 'textarea', ['required' => true, 'rows' => 3, 'hint' => 'Shown under the title in Google. About 155 characters is ideal.']],
        ]],
        'contact' => ['name' => 'Contact details', 'icon' => 'phone', 'fields' => [
            'phone' => ['Phone number', 'phone', ['required' => true]],
            'email' => ['Email', 'email', ['required' => true]], 'address' => $text('Address'), 'map_link' => ['Map link', 'link', []],
            'label_phone' => $text('Phone label'), 'label_email' => $text('Email label'), 'label_address' => $text('Address label'),
        ]],
        'form' => ['name' => 'Contact form', 'icon' => 'message', 'fields' => [
            'form_title' => $text('Form title'), 'form_name' => $text('Name field'), 'form_email' => $text('Email field'), 'form_phone' => $text('Phone field'),
            'form_service' => $text('Service field'), 'form_message' => $text('Message field'), 'form_button' => $text('Button text'),
            'phone_min_digits' => ['Phone: minimum digits', 'number', ['required' => true, 'min' => 4, 'maxval' => 15]],
            'phone_max_digits' => ['Phone: maximum digits', 'number', ['required' => true, 'min' => 4, 'maxval' => 15]],
            'form_success' => ['Message after sending', 'textarea', ['required' => true, 'rows' => 2]],
        ]],
        'footer' => ['name' => 'Footer', 'icon' => 'document', 'fields' => [
            'footer_tagline' => $text('Tagline', false), 'footer_about' => ['Text under the tagline', 'textarea', ['rows' => 3, 'max' => 400]],
            'footer_logo_alt' => ['Footer logo description', 'text', ['max' => 160, 'hint' => 'Read aloud to blind visitors and used by search engines.']],
            'footer_links_title' => $text('Links title'), 'footer_services_title' => $text('Services title'),
            'footer_social_title' => $text('Social title'), 'copyright' => $text('Copyright text'),
            'credit_text' => $text('Developer credit', false), 'credit_link' => ['Developer credit link', 'link', []],
        ]],
        'colors' => ['name' => 'Colours', 'icon' => 'star', 'fields' => [
            'color_navy' => ['Navy', 'color', []], 'color_gold' => ['Gold', 'color', []], 'color_gold_light' => ['Light gold', 'color', []],
        ]],
        'smtp' => ['name' => 'Email', 'icon' => '_smtp', 'fields' => [
            'smtp_enabled' => ['Email me every new enquiry', 'switch', []],
            'smtp_host' => ['Mail server (SMTP host)', 'text', ['max' => 160, 'hint' => 'Example: smtp.your-domain.com']],
            'smtp_port' => ['Port', 'number', ['required' => true, 'min' => 1, 'maxval' => 65535, 'hint' => 'Usually 587 with TLS, or 465 with SSL.']],
            'smtp_encryption' => ['Security', 'select', ['options' => ['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL', 'none' => 'None']]],
            'smtp_username' => ['Email address you send from', 'text', ['max' => 160, 'hint' => 'The full address, for example name@your-domain.com']],
            'smtp_password' => ['Password', 'password', ['hint' => 'Stored encrypted. Leave empty to keep the saved one.']],
            'smtp_from_email' => ['Sender address, if different', 'email', ['hint' => 'Leave empty to use the email address from step 2.']], 'smtp_from_name' => ['Sender name', 'text', ['max' => 100, 'hint' => 'The name shown in your inbox.']],
            'smtp_to_email' => ['Send enquiries to', 'email', ['hint' => 'New enquiries arrive in this inbox.']], 'smtp_subject' => ['Email subject', 'text', ['max' => 160, 'hint' => '{name} and {service} are filled in for you.']],
            'autoreply_enabled' => ['Send a thank-you email to the visitor', 'switch', []], 'autoreply_subject' => ['Reply subject', 'text', ['max' => 160]],
            'autoreply_body' => ['Reply message', 'textarea', ['rows' => 7, 'hint' => '{name} and {service} are filled in for you.']],
        ]],
    ];
}
