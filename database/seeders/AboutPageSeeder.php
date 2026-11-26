<?php

namespace Database\Seeders;

use App\Enums\LeadershipType;
use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Person;
use App\Support\Media\MediaStorageService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Seeds the About page (`/about-us`) with the sections of the company's
 * long-standing about page: who we are, the Unique Group, the founding
 * story, values, vision and mission, the logo statement, the company
 * profile and charter, and the Chairperson's and Managing Director's
 * messages.
 *
 * Every word is the company's own published copy, taken from
 * borakbd.com/about.html — nothing is invented here. The section
 * photographs are downloaded from the same page into the media library
 * (they are the company's own assets); if a download fails, the section
 * is seeded without its photograph rather than failing the seed. All of
 * it stays editable in the admin panel afterwards.
 *
 * Like the homepage seeder, existing records are never overwritten:
 * the page is created once, its blocks only while it has none, and the
 * two leaders only while no person carries their name.
 */
class AboutPageSeeder extends Seeder
{
    /**
     * Section photographs on the live about page, keyed for the blocks
     * and people that use them.
     *
     * @var array<string, array{file: string, title: string, alt: string}>
     */
    private const IMAGE_SOURCES = [
        'hero' => [
            'file' => 'about_company_profile.jpg',
            'title' => 'About — Borak Mehnur',
            'alt' => 'Borak Mehnur, the Borak Real Estate head office tower in Banani, Dhaka',
        ],
        'who_we_are' => [
            'file' => 'about_who_we_are.jpg',
            'title' => 'About — Who We Are',
            'alt' => 'A Borak Real Estate tower at dusk',
        ],
        'we_belong' => [
            'file' => 'about_we_belong.png',
            'title' => 'About — Unique Group logo',
            'alt' => 'Unique Group logo',
        ],
        'foundation' => [
            'file' => 'about_foundation_of_passion.jpg',
            'title' => 'About — Foundation of Passion',
            'alt' => 'A finger about to press a glowing button — the founding vision',
        ],
        'values' => [
            'file' => 'about_our_values.jpg',
            'title' => 'About — Our Values',
            'alt' => 'Borak Real Estate values',
        ],
        'vision_mission' => [
            'file' => 'about_vision_and_mission.jpg',
            'title' => 'About — Vision and Mission',
            'alt' => 'Borak Real Estate vision and mission',
        ],
        'logo' => [
            'file' => 'about_our_logo_and_statement.png',
            'title' => 'About — Borak logo',
            'alt' => 'The Borak Real Estate logo — a high-rise built from blue and black blocks',
        ],
        'profile' => [
            'file' => 'about_company_profile.jpg',
            'title' => 'About — Borak Mehnur',
            'alt' => 'Borak Mehnur, the Borak Real Estate head office tower in Banani, Dhaka',
        ],
        'charter' => [
            'file' => 'about_company_charter.png',
            'title' => 'About — Company Charter',
            'alt' => 'The Charter of the Unique Group',
        ],
        'chairperson' => [
            'file' => 'about_mesg_from_the_chairperson.jpg',
            'title' => 'About — Chairperson portrait',
            'alt' => 'Mrs Salina Ali, Chairperson of Borak Real Estate Limited',
        ],
        'md' => [
            'file' => 'about_mesg_from_the_md.jpg',
            'title' => 'About — Managing Director portrait',
            'alt' => 'Mr Mohd Noor Ali, Managing Director of Borak Real Estate Limited',
        ],
    ];

    public function run(): void
    {
        $media = $this->seedImages();
        $people = $this->seedPeople($media);

        $page = Page::query()->firstOrCreate(
            ['slug' => 'about-us'],
            [
                'title' => 'About Us',
                'excerpt' => 'Borak Real Estate has been setting trends and shaping new standards of lifestyle in real estate development in Bangladesh since 1991.',
                'content' => null,
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'content_version' => 1,
                'template' => 'blocks',
                'status' => PageStatus::Published,
                'meta_title' => 'About Us | BORAK',
                'meta_description' => 'Borak Real Estate has been setting trends and shaping new standards of lifestyle in real estate development in Bangladesh since 1991 — who we are, our values, our vision, and messages from the Chairperson and the Managing Director.',
                'canonical_url' => null,
                'published_at' => now(),
            ],
        );

        if ($page->blocks()->exists()) {
            return;
        }

        foreach ($this->blocks($media, $people) as $index => $block) {
            PageBlock::query()->create([
                'page_id' => $page->getKey(),
                'block_type' => $block['block_type'],
                'sort_order' => $index,
                'schema_version' => 1,
                'config' => $block['config'],
                'label' => $block['label'],
                'is_enabled' => true,
            ]);
        }
    }

    /**
     * Download the live page's photographs into the media library.
     * Idempotent by title; a failed download yields null for that key
     * and the seed continues without the photograph.
     *
     * @return array<string, Media|null>
     */
    private function seedImages(): array
    {
        $storage = app(MediaStorageService::class);
        $media = [];

        foreach (self::IMAGE_SOURCES as $key => $source) {
            $media[$key] = Media::query()->where('title', $source['title'])->first();

            if ($media[$key] !== null) {
                continue;
            }

            try {
                $response = Http::timeout(30)->get('https://borakbd.com/storage/app/page_images/'.$source['file']);

                if (! $response->successful()) {
                    continue;
                }

                $path = tempnam(sys_get_temp_dir(), 'about-');

                if ($path === false) {
                    continue;
                }

                file_put_contents($path, $response->body());

                $media[$key] = $storage->store(
                    new UploadedFile($path, $source['file'], null, null, true),
                    [
                        'title' => $source['title'],
                        'alt_text' => $source['alt'],
                        'visibility' => Media::VISIBILITY_PUBLIC,
                    ],
                );
            } catch (Throwable) {
                $media[$key] = null;
            }
        }

        return $media;
    }

    /**
     * The two leaders whose messages close the page. Created only when
     * no person carries the name yet — admin edits are never overwritten.
     *
     * @param  array<string, Media|null>  $media
     * @return array{chairperson: Person, md: Person}
     */
    private function seedPeople(array $media): array
    {
        $chairperson = Person::query()->firstOrCreate(
            ['name' => 'Mrs Salina Ali'],
            [
                'position_title' => 'Chairperson',
                'leadership_type' => LeadershipType::Board,
                'bio' => null,
                'quote' => 'Following our philosophy of ‘Do good and do well’, we are committed to supporting the nation’s growth and progress.',
                'message' => <<<'TEXT'
Borak Real Estate has always aimed to redefine the Real Estate landscape of Bangladesh through quality, innovation, and integrity. Our vision is to create developments that not only meet but exceed expectations—delivering value to our clients, partners, and the community.

As we grow, our focus remains on sustainable practices, modern designs, and customer satisfaction. With the dedication of our team and the trust of our stakeholders, we will continue to build a legacy of excellence.

Following our philosophy of 'DO GOOD AND DO WELL', we are committed to using our capabilities to support the nation's growth and progress, creating a positive impact on the environment and society even as we grow our business.
TEXT,
                'photo_media_id' => $media['chairperson']?->getKey(),
                'display_order' => 1,
                'publication_status' => PublicationStatus::Published,
            ],
        );

        $md = Person::query()->firstOrCreate(
            ['name' => 'Mr Mohd Noor Ali'],
            [
                'position_title' => 'Managing Director',
                'leadership_type' => LeadershipType::Board,
                'bio' => null,
                'quote' => 'Real estate is more than just constructing buildings — it is about enhancing lives and creating lasting value.',
                'message' => <<<'TEXT'
Borak Real Estate began its journey in 1991 with a mission to revolutionize the Real Estate Industry in Bangladesh. Over the years, this journey of excellence has been marked by numerous iconic and masterfully executed projects, each a testament to our unwavering commitment to quality and innovation.

At Borak Real Estate, we believe that Real Estate is more than just constructing buildings—it is about enhancing lives and creating lasting value. Guided by innovation, sustainability, and a customer-focused approach, we remain dedicated to delivering developments that stand the test of time.

I extend my sincere gratitude to our clients, partners, and dedicated team members for their trust and continued support. Together, we will take on the challenges for the future without waiving our core values as well as uncompromising quality to attain the goals.
TEXT,
                'photo_media_id' => $media['md']?->getKey(),
                'display_order' => 2,
                'publication_status' => PublicationStatus::Published,
            ],
        );

        return ['chairperson' => $chairperson, 'md' => $md];
    }

    /**
     * The page's sections, in the live about page's order.
     *
     * @param  array<string, Media|null>  $media
     * @param  array{chairperson: Person, md: Person}  $people
     * @return array<int, array{block_type: string, label: string, config: array<string, mixed>}>
     */
    private function blocks(array $media, array $people): array
    {
        return [
            [
                'block_type' => 'hero',
                'label' => 'Hero',
                'config' => [
                    'eyebrow' => 'About Us',
                    'heading' => 'Shaping new standards of lifestyle in Real Estate',
                    'description' => 'Setting trends and shaping new standards of lifestyle in real estate development in Bangladesh since 1991.',
                    'background_media_id' => $media['hero']?->getKey(),
                    'cta_label' => null,
                    'cta_url' => null,
                    'secondary_cta_label' => null,
                    'secondary_cta_url' => null,
                    'spotlight_project_id' => null,
                    'align' => 'left',
                ],
            ],
            [
                'block_type' => 'editorial',
                'label' => 'Who We Are',
                'config' => [
                    'eyebrow' => 'Who We Are',
                    'heading' => 'Setting trends, shaping new standards of lifestyle',
                    'body' => <<<'HTML'
<p>BORAK REAL ESTATE has been setting trend &amp; shaping new standards of lifestyle in real estate development in Bangladesh since the company's inception. For more than two decades Borak Real Estate has been delivering iconic and luxury Residential, Commercial, Retail &amp; Five Star Hotels/ buildings throughout strategic and premier points of the capital city and beyond.</p>
<p>BORAK REAL ESTATE is credited with introducing and pioneering the revolutionary concept of developing the state-of-the-art 20 storied Unique Trade Centre “UTC BUILDING”, the very first intelligent commercial complex with multi-level basements at the heart of the Dhaka metropolitan city. It has successfully developed a 23 storied, first ever in the country self-owned real 5 Star hotel “THE WESTIN DHAKA” in Bangladesh.</p>
<p>Borak Real Estate is at the forefront of exquisite architectural design, ensuring super structural strength with the highest standards of customer service and excellence. With a proven track record of delivering the most exclusive none-to-second buildings in the capital city, Borak Real Estate has been established, chosen and trusted as one of the largest private luxury developers in Bangladesh.</p>
HTML,
                    'media_id' => $media['who_we_are']?->getKey(),
                    'media_position' => 'right',
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'default',
                ],
            ],
            [
                'block_type' => 'editorial',
                'label' => 'We Belong',
                'config' => [
                    'eyebrow' => 'We Belong',
                    'heading' => 'A concern of the Unique Group',
                    'body' => <<<'HTML'
<p>The Unique Group (UG) is one of the largest and foremost diversified business entities in Bangladesh. Its journey started in early 1980's, and over the years, it has diversified into many new businesses in order to meet the needs of the stakeholders, while contributing significantly to the economy. UG developed a unique business model of creating synergized companies that enjoy the best of entrepreneurial independence and Group wide synergies. This principle has led UG to becoming one of the most powerful business conglomerates.</p>
<p>Today, the span of UG operations is diversified into more than fifteen different business areas. These include Hospitality, Real Estate, Construction &amp; Infrastructure Development, Telecommunication, Share Management, Bank, Insurance, Financial Institution, Manpower Development &amp; Export, Ceramics Industry, Power Plant, International Trade, Media &amp; Publications and Economic Zones.</p>
HTML,
                    'media_id' => $media['we_belong']?->getKey(),
                    'media_position' => 'left',
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'subtle',
                ],
            ],
            [
                'block_type' => 'editorial',
                'label' => 'Foundation of Passion',
                'config' => [
                    'eyebrow' => 'Foundation of Passion',
                    'heading' => 'The dream started in 1991',
                    'body' => <<<'HTML'
<p>The dream started in 1991. A visionary and dynamic entrepreneur Mr. Mohd. Noor Ali started the real estate business to change the lifestyle of city dwellers as well as to set trend in this industry in terms of innovation, quality workmanship and the capacity in a massive scale.</p>
<p>At BORAK REAL ESTATE, exceeding today's blue print is our passion. Here we believe construction is not only all about building structures, but also an art. We look for breathtaking innovation, capacity enhancement and unique architectural wonders for different types of projects and these are always reflected in all our business endeavors.</p>
HTML,
                    'media_id' => $media['foundation']?->getKey(),
                    'media_position' => 'right',
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'default',
                ],
            ],
            [
                'block_type' => 'feature_list',
                'label' => 'Our Values',
                'config' => [
                    'eyebrow' => 'Our Values',
                    'heading' => 'We value you more than anything else',
                    'intro' => null,
                    'items' => [
                        ['title' => 'Attitude', 'description' => 'We are setting new trends of real estate development — each project is an example of extraordinary care in this industry.', 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
                        ['title' => 'Innovation', 'description' => 'New and sustainable ideas.', 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
                        ['title' => 'Quality', 'description' => 'Our renowned craftsmanship.', 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
                        ['title' => 'Integrity', 'description' => 'Doing the right thing.', 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
                        ['title' => 'Safety', 'description' => 'Never compromised.', 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
                        ['title' => 'Ensure', 'description' => 'We ensure your purposeful return on investment.', 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
                        ['title' => 'CSR', 'description' => 'It is not charity, it is our responsibility.', 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
                    ],
                    'columns' => 3,
                    'presentation' => 'panels',
                ],
            ],
            [
                'block_type' => 'editorial',
                'label' => 'Vision and Mission',
                'config' => [
                    'eyebrow' => 'Vision and Mission',
                    'heading' => 'Built for life',
                    'body' => <<<'HTML'
<h3>Vision</h3>
<p>Our vision for BORAK REAL ESTATE is to sustainably standout as a trend setter lifestyle developer brand in the country as well as across the globe with highest level of growth and reputation.</p>
<h3>Mission</h3>
<p>Our mission is to transform BORAK REAL ESTATE in to an aspired global standard real estate brand with a diversified product innovation including Apartments, Condominiums, Commercial Spaces, Shopping Malls, 5 Star Hotels, Lifestyle Resort, Township Development and many more. To become one of the most valuable companies, BORAK REAL ESTATE will adopt a strategy of business segmentation to create different business clusters functioning as different growth engines. These growth engines will grow and converge into a single entity known as “Borak's Blueprint”.</p>
HTML,
                    'media_id' => null,
                    'media_position' => 'right',
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'dark',
                ],
            ],
            [
                'block_type' => 'editorial',
                'label' => 'Our Logo and Statement',
                'config' => [
                    'eyebrow' => 'Our Logo and Statement',
                    'heading' => 'The symbolic reflection of our passion',
                    'body' => <<<'HTML'
<p>The name “Borak Real Estate” calls to mind all that is positive in business and in life. It exemplifies innovation, integrity, quality, performance, perfection and service above all character.</p>
<p>Our logo is the symbolic reflection of our passion. It is the cornerstone of our corporate identity. It helps us leverage the unique Borak Real Estate and endows us with a distinctive visual image.</p>
<p>The high rise building reflects our passion towards development and represents our personality in the industry. Each block of the building is our unity that has earned the combined achievement. This particular font has been chosen to support our heritage and progression towards the most modern age. The blue &amp; black color has been chosen from our group essence.</p>
<p>Through its wide use, we create a consistent impact in building our corporate image. This undoubtedly enhances our profile among our internal and external stakeholders. Our corporate logo thus serves as an identity for our company. It signals the common values and beliefs that guide our behavior in all of our entrepreneurial activities. It embeds a sense of pride, unity and belonging in all of us.</p>
HTML,
                    'media_id' => $media['logo']?->getKey(),
                    'media_position' => 'left',
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'default',
                ],
            ],
            [
                'block_type' => 'editorial',
                'label' => 'Company Profile',
                'config' => [
                    'eyebrow' => 'Company Profile',
                    'heading' => 'Borak Real Estate Limited',
                    'body' => <<<'HTML'
<p>Borak Real Estate Limited was incorporated in Bangladesh as a Private Limited Company with the issuance of Certificate of incorporation bearing no. Reg. No. C-20980(719)/91 dated on 18-Aug-1991 by the Registrar of Joint Stock Companies &amp; Firms, Dhaka, Bangladesh. The Company has started its Commercial operation from 1996. The Company Converted into public Limited Company dated on August 28, 2010 and split of Share value from Tk. 100.00 to Tk. 10.00 dated on 12-Jul-2010.</p>
<p>The principal activities of the Company are acquiring land to develop and construction of commercial and residential buildings to sell or to earn rentals. The Company also purchases land for construction of multi-storied apartment buildings, shopping malls and office spaces. The Company constructs buildings on a fully owned or on a sharing basis by virtue of agreement with the owners of the land. The Company has two RMC unit located at Patira-Khilkhet, Dhaka and Nillnagar-Konabari, Gazipur, in which the Company sells Ready Mix Concreate (RMC).</p>
<p>In the way of its three decades journey, it has transformed itself from good to better and it has been moving towards the great from better through an integrated brand and sales management to widen the reach of the product &amp; services.</p>
HTML,
                    'media_id' => null,
                    'media_position' => 'right',
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'subtle',
                ],
            ],
            [
                'block_type' => 'statistics',
                'label' => 'Company facts',
                'config' => [
                    'items' => [
                        ['label' => 'Incorporated', 'value' => '1991', 'description' => 'Reg. No. C-20980(719)/91 — 18 August 1991, Dhaka'],
                        ['label' => 'Commercial operations', 'value' => '1996', 'description' => 'The company began its commercial operation'],
                        ['label' => 'Public limited company', 'value' => '2010', 'description' => 'Converted 28 August 2010; share value split from Tk. 100 to Tk. 10'],
                        ['label' => 'Ready-mix concrete units', 'value' => '2', 'description' => 'Patira-Khilkhet, Dhaka and Nillnagar-Konabari, Gazipur'],
                    ],
                ],
            ],
            [
                'block_type' => 'editorial',
                'label' => 'Company Charter',
                'config' => [
                    'eyebrow' => 'Company Charter',
                    'heading' => 'The Charter of the Unique Group',
                    'body' => <<<'HTML'
<p>Borak Real Estate Limited also adhere to the Charter of the Unique Group.</p>
<p>Unique Group, a business conglomerate in Bangladesh, began its operation in 1982. It started its journey by exporting human resources and then pioneered skill development. It has spearheaded luxury hotel industry in Bangladesh.</p>
<p>Over the years, the Group has diversified its business into many sectors including real estate and facilities management, tours and travels, power generation, education, financial institutions, ceramics, media, telecommunications, and agro based business. Today it is contributing to the national economy immensely.</p>
<ul>
<li>We value our customers under all and any circumstances.</li>
<li>We deliver quality products on time, ensuring secure and good return on investment with excellent service.</li>
<li>The direction of our future is set by our customers.</li>
<li>The purpose of Unique Group is to act boldly by pioneering new business opportunities. We exist to provide world-class experiences to our distinguished customers.</li>
</ul>
<h3>We value…</h3>
<ul>
<li><strong>Integrity:</strong> We stand to honor our word.</li>
<li><strong>Innovation:</strong> We are creative and take on new challenges.</li>
<li><strong>Quality:</strong> We are uncompromising in delivering customer satisfaction.</li>
<li><strong>Synergy:</strong> We take ownership and work collectively.</li>
<li><strong>Excellence:</strong> We pursue the journey of breaking barriers in producing extraordinary products and services.</li>
<li><strong>Leadership:</strong> We take continuous initiatives for developing individuals and teams to their full potential.</li>
</ul>
<p><strong><em>This is who we are. This is what you can trust us for.</em></strong></p>
HTML,
                    'media_id' => $media['charter']?->getKey(),
                    'media_position' => 'right',
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'default',
                ],
            ],
            [
                'block_type' => 'leader_message',
                'label' => 'Message from the Chairperson',
                'config' => [
                    'person_id' => $people['chairperson']->getKey(),
                    'photo_side' => 'left',
                    'anchor_id' => 'message-chairperson',
                ],
            ],
            [
                'block_type' => 'leader_message',
                'label' => 'Message from the MD',
                'config' => [
                    'person_id' => $people['md']->getKey(),
                    'photo_side' => 'right',
                    'anchor_id' => 'message-md',
                ],
            ],
        ];
    }
}
