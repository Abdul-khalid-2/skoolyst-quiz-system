<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Seo;

use PHPUnit\Framework\TestCase;

/** JSON-LD helpers (items 1, 9, 10, 11 of the agent-ready task). */
final class SiteSchemaTest extends TestCase {
    private function node(array $graph, string $type): array {
        foreach ($graph['@graph'] as $n) {
            if (($n['@type'] ?? '') === $type) return $n;
        }
        $this->fail("No $type node in graph");
    }

    public function testOrganizationHasContactPointAndSameAsFromConfig(): void {
        $org = $this->node(site_schema_graph('Skoolyst MCQs'), 'Organization');

        $this->assertSame(config('seo.contact_email'), $org['email']);
        $this->assertSame(config('seo.contact_phone'), $org['telephone']);
        $this->assertSame('ContactPoint', $org['contactPoint'][0]['@type']);
        $this->assertSame(config('seo.contact_email'), $org['contactPoint'][0]['email']);
        $this->assertSame(config('seo.same_as'), $org['sameAs']);
        $this->assertSame('https://skoolyst.com', $org['parentOrganization']['url']);
    }

    public function testNoAddressIsInventedAndNoSearchAction(): void {
        $graph = site_schema_graph('Skoolyst MCQs');
        $json = schema_json($graph);

        $this->assertArrayNotHasKey('address', $this->node($graph, 'Organization'));
        $this->assertStringNotContainsString('SearchAction', $json);
        $this->assertStringNotContainsString('potentialAction', $json);
        $this->assertArrayNotHasKey('potentialAction', $this->node($graph, 'WebSite'));
    }

    public function testWebSitePublisherPointsAtOrganization(): void {
        $graph = site_schema_graph('Skoolyst MCQs');
        $this->assertSame($this->node($graph, 'Organization')['@id'], $this->node($graph, 'WebSite')['publisher']['@id']);
    }

    public function testSchemaJsonCannotBreakOutOfTheScriptTag(): void {
        $json = schema_json(['name' => 'A </script><b>&amp; x']);
        $this->assertStringNotContainsString('</script>', $json);
        $this->assertStringNotContainsString('<', $json);
        $this->assertStringNotContainsString('&', $json);
        $this->assertSame('A </script><b>&amp; x', json_decode($json, true)['name']);
    }

    public function testPageTypeSchemaPointsAtSiteNodes(): void {
        $page = page_type_schema('ContactPage', 'Contact', 'https://mcqs.test/contact');
        $this->assertSame('ContactPage', $page['@type']);
        $this->assertSame(base_url() . '/#organization', $page['about']['@id']);
        $this->assertSame(base_url() . '/#website', $page['isPartOf']['@id']);
    }

    public function testLayoutUsesTheHelperAndKeepsNoSearchActionMarkup(): void {
        $layout = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/views/layouts/app.php');
        $this->assertStringContainsString('site_schema_graph(', $layout);
        $this->assertStringNotContainsString('SearchAction', $layout);
    }

    public function testOrganizationImageIsTheExistingLogo(): void {
        $org = $this->node(site_schema_graph('Skoolyst MCQs'), 'Organization');
        $this->assertSame($org['logo'], $org['image']);
    }

    public function testQuizSchemasDoNotUseUnknownNumberOfQuestions(): void {
        // schema.org Quiz has no numberOfQuestions: the Rich Results Test reports it as an error.
        $root = dirname(__DIR__, 2) . '/resources/views/pages';
        foreach (['topics/show.php', 'practice.php', 'mock-tests/show.php'] as $file) {
            $this->assertStringNotContainsString('numberOfQuestions', (string) file_get_contents("$root/$file"), $file);
        }
    }
}
