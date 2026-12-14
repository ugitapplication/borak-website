<?php

namespace Tests\Unit\Support;

use App\Support\Pages\DocumentOutline;
use Tests\TestCase;

class DocumentOutlineTest extends TestCase
{
    public function test_it_drops_a_body_heading_that_repeats_the_page_title(): void
    {
        $outline = DocumentOutline::build(
            '<h1 style="text-align: center;">Cookie Policy</h1><p>Body.</p>',
            'Cookie Policy',
        );

        $this->assertStringNotContainsString('<h1', $outline['html']);
        $this->assertStringContainsString('<p>Body.</p>', $outline['html']);
    }

    public function test_title_comparison_ignores_case_and_extra_whitespace(): void
    {
        $outline = DocumentOutline::build(
            "<h1>\n  privacy   POLICY\n</h1><p>Body.</p>",
            'Privacy Policy',
        );

        $this->assertStringNotContainsString('<h1', $outline['html']);
    }

    public function test_it_keeps_a_heading_that_is_not_the_page_title(): void
    {
        $outline = DocumentOutline::build('<h1>Our commitments</h1><p>Body.</p>', 'Sustainability');

        $this->assertStringContainsString('<h1>Our commitments</h1>', $outline['html']);
    }

    public function test_it_numbers_every_h2_with_a_unique_slug_id(): void
    {
        $outline = DocumentOutline::build(
            '<h2>1. Introduction</h2><p>Text.</p><h2>1. Introduction</h2>',
            'Cookie Policy',
        );

        $this->assertSame([
            ['id' => 'section-1-introduction', 'label' => '1. Introduction'],
            ['id' => 'section-1-introduction-2', 'label' => '1. Introduction'],
        ], $outline['headings']);

        $this->assertStringContainsString('<h2 id="section-1-introduction">', $outline['html']);
        $this->assertStringContainsString('<h2 id="section-1-introduction-2">', $outline['html']);
    }

    public function test_it_keeps_an_author_supplied_anchor_id(): void
    {
        $outline = DocumentOutline::build('<h2 id="what-we-collect">What we collect</h2>', 'Privacy Policy');

        $this->assertSame([
            ['id' => 'what-we-collect', 'label' => 'What we collect'],
        ], $outline['headings']);
    }

    public function test_it_returns_the_body_unchanged_when_there_is_nothing_to_index(): void
    {
        $html = '<p>This page will be published once the information is supplied.</p>';

        $outline = DocumentOutline::build($html, 'Sustainability');

        $this->assertSame([], $outline['headings']);
        $this->assertStringContainsString('<p>This page will be published', $outline['html']);
    }
}
