<?php
/**
 * JSON-LD helpers. Only describe things that are visible on the page (Google's structured data rules).
 * Contact details and profile links come from config/seo.php, the one place to change them.
 */

/** JSON for a <script type="application/ld+json"> block: safe against </script> and & inside values. */
function schema_json(array $data): string {
    return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}

/** @id of the Organization node, for other schema blocks to point at. */
function schema_organization_id(): string {
    return base_url() . '/#organization';
}

/**
 * Site-wide graph (layout): Organization + WebSite.
 * No SearchAction (Google removed the sitelinks search box and /search is blocked in robots.txt).
 * No address: none is published. Phone is the public one from config/seo.php, shown in the footer.
 */
function site_schema_graph(string $siteName): array {
    $email = (string) config('seo.contact_email', '');
    $phone = (string) config('seo.contact_phone', '');
    $sameAs = array_values(array_filter((array) config('seo.same_as', []), 'is_string'));

    $organization = [
        '@type' => 'Organization',
        '@id' => schema_organization_id(),
        'name' => $siteName,
        'url' => base_url() . '/',
        'logo' => absolute_asset('favicon.png'),
        'image' => absolute_asset('favicon.png'),
        'parentOrganization' => ['@type' => 'Organization', 'name' => 'Skoolyst', 'url' => config('seo.parent_site', 'https://skoolyst.com')],
    ];
    if ($email !== '') $organization['email'] = $email;
    if ($phone !== '') $organization['telephone'] = $phone;
    if ($email !== '' || $phone !== '') {
        $contactPoint = [
            '@type' => 'ContactPoint',
            'contactType' => 'customer support',
            'areaServed' => 'PK',
            'availableLanguage' => ['en'],
        ];
        if ($email !== '') $contactPoint['email'] = $email;
        if ($phone !== '') $contactPoint['telephone'] = $phone;
        $organization['contactPoint'] = [$contactPoint];
    }
    if ($sameAs !== []) $organization['sameAs'] = $sameAs;

    return [
        '@context' => 'https://schema.org',
        '@graph' => [
            $organization,
            [
                '@type' => 'WebSite',
                '@id' => base_url() . '/#website',
                'name' => $siteName,
                'url' => base_url() . '/',
                'inLanguage' => 'en-PK',
                'publisher' => ['@id' => schema_organization_id()],
            ],
        ],
    ];
}

/** About/Contact page node (AboutPage, ContactPage) that points at the Organization. */
function page_type_schema(string $type, string $name, string $url): array {
    return [
        '@context' => 'https://schema.org',
        '@type' => $type,
        'name' => $name,
        'url' => $url,
        'inLanguage' => 'en-PK',
        'isPartOf' => ['@id' => base_url() . '/#website'],
        'about' => ['@id' => schema_organization_id()],
    ];
}
