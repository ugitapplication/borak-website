<?php

namespace Tests\Feature\Blocks;

use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use App\Support\Blocks\Types\ButtonBlock;
use App\Support\Blocks\Types\ButtonGroupBlock;
use App\Support\Blocks\Types\ColumnBlock;
use App\Support\Blocks\Types\ColumnsBlock;
use App\Support\Blocks\Types\CompanyIntroBlock;
use App\Support\Blocks\Types\CtaBlock;
use App\Support\Blocks\Types\DividerBlock;
use App\Support\Blocks\Types\DoorsBlock;
use App\Support\Blocks\Types\EditorialBlock;
use App\Support\Blocks\Types\EnquiryFormBlock;
use App\Support\Blocks\Types\FaqBlock;
use App\Support\Blocks\Types\FeatureListBlock;
use App\Support\Blocks\Types\GalleryBlock;
use App\Support\Blocks\Types\GroupBlock;
use App\Support\Blocks\Types\HeadingBlock;
use App\Support\Blocks\Types\HeroBlock;
use App\Support\Blocks\Types\HeroEraBlock;
use App\Support\Blocks\Types\IconBlock;
use App\Support\Blocks\Types\ImageBlock;
use App\Support\Blocks\Types\LeaderMessageBlock;
use App\Support\Blocks\Types\LeadershipGridBlock;
use App\Support\Blocks\Types\ListBlock;
use App\Support\Blocks\Types\MapBlock;
use App\Support\Blocks\Types\MortgageCalculatorBlock;
use App\Support\Blocks\Types\NoticeBlock;
use App\Support\Blocks\Types\ProjectGridBlock;
use App\Support\Blocks\Types\ProjectMapBlock;
use App\Support\Blocks\Types\PropertySearchBlock;
use App\Support\Blocks\Types\QuoteBlock;
use App\Support\Blocks\Types\RichTextBlock;
use App\Support\Blocks\Types\SectionBlock;
use App\Support\Blocks\Types\SpacerBlock;
use App\Support\Blocks\Types\StatisticsBlock;
use App\Support\Blocks\Types\TimelineBlock;
use App\Support\Blocks\Types\VideoBlock;
use InvalidArgumentException;
use Tests\TestCase;

class BlockRegistryTest extends TestCase
{
    public function test_the_v1_block_set_is_registered_and_resolvable(): void
    {
        $registry = app(BlockRegistry::class);

        $expected = [
            'hero' => HeroBlock::class,
            'hero-era' => HeroEraBlock::class,
            'rich_text' => RichTextBlock::class,
            'project_grid' => ProjectGridBlock::class,
            'statistics' => StatisticsBlock::class,
            'cta' => CtaBlock::class,
            'enquiry_form' => EnquiryFormBlock::class,
            'gallery' => GalleryBlock::class,
            'editorial' => EditorialBlock::class,
            'company_intro' => CompanyIntroBlock::class,
            'feature_list' => FeatureListBlock::class,
            'leadership_grid' => LeadershipGridBlock::class,
            'leader_message' => LeaderMessageBlock::class,
            'notice' => NoticeBlock::class,
            'heading' => HeadingBlock::class,
            'button' => ButtonBlock::class,
            'button_group' => ButtonGroupBlock::class,
            'list' => ListBlock::class,
            'quote' => QuoteBlock::class,
            'divider' => DividerBlock::class,
            'spacer' => SpacerBlock::class,
            'icon' => IconBlock::class,
            'image' => ImageBlock::class,
            'video' => VideoBlock::class,
            'map' => MapBlock::class,
            'section' => SectionBlock::class,
            'columns' => ColumnsBlock::class,
            'column' => ColumnBlock::class,
            'group' => GroupBlock::class,
            'property_search' => PropertySearchBlock::class,
            'mortgage_calculator' => MortgageCalculatorBlock::class,
            'faq' => FaqBlock::class,
            'timeline' => TimelineBlock::class,
            'project_map' => ProjectMapBlock::class,
            'doors' => DoorsBlock::class,
        ];

        $this->assertSame(array_keys($expected), array_keys($registry->all()));

        foreach ($expected as $type => $class) {
            $this->assertTrue($registry->has($type), "Missing block [{$type}]");
            $this->assertInstanceOf($class, $registry->get($type));
        }
    }

    public function test_unknown_block_types_fail_closed(): void
    {
        $registry = app(BlockRegistry::class);

        $this->assertFalse($registry->has('evil_script'));
        $this->assertFalse($registry->has(''));
        $this->assertNull($registry->get('evil_script'));
        $this->assertNull($registry->get(''));
    }

    public function test_registering_a_duplicate_type_throws(): void
    {
        $registry = new BlockRegistry([new HeroBlock]);

        $this->expectException(InvalidArgumentException::class);

        $registry->register(new HeroBlock);
    }

    public function test_every_registered_block_declares_a_complete_contract(): void
    {
        $registry = app(BlockRegistry::class);

        foreach ($registry->all() as $type => $block) {
            $this->assertSame($type, $block->type(), "Registry key must match the block's type identifier");
            $this->assertNotSame('', trim($block->label()), "{$type} needs a label");
            $this->assertNotSame('', trim($block->category()), "{$type} needs a category");
            $this->assertNotSame('', trim($block->description()), "{$type} needs a description");
            $this->assertSame(Block::SCHEMA_VERSION, $block->schemaVersion(), "{$type} schema version drifted");
            $this->assertSame('pages.blocks.'.str_replace('_', '-', $type), $block->view(), "{$type} view convention drifted");
            $this->assertNotEmpty($block->formSchema(), "{$type} needs form components");
            $this->assertNotEmpty($block->rules(), "{$type} needs validation rules");
            $this->assertNotEmpty($block->allowedKeys(), "{$type} needs an allow-list");
        }
    }

    public function test_grouped_categories_are_stable_and_complete(): void
    {
        $registry = app(BlockRegistry::class);

        $grouped = $registry->grouped();

        $this->assertSame(array_keys($grouped), array_values(array_unique(array_keys($grouped))));

        $sorted = array_keys($grouped);
        sort($sorted);
        $this->assertSame($sorted, array_keys($grouped));
        $this->assertSame(count($registry->all()), collect($grouped)->flatten()->count());
    }
}
