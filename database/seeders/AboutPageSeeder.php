<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Models\LeadershipGroup;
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
 * two leaders only while no person carries their slug or name.
 *
 * Re-running the seeder on an already-seeded page applies the 2026-11-26
 * design upgrade in place (see syncExistingPage): empty image slots are
 * filled from the media library (a first seed whose downloads failed
 * heals itself), the Foundation section trades its stock photograph for
 * the founder's portrait, Who We Are gains its magazine treatment, and
 * the statistics strip is replaced by the Our Journey timeline. Edited
 * copy is never touched — only empty slots are filled and the two
 * structural changes above are made.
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

        if (! $page->blocks()->exists()) {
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

            return;
        }

        $this->syncExistingPage($page, $media);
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
    /**
     * Find a leader by the slug their name generates, falling back to
     * the exact name, and create them only when neither matches. A
     * name-only lookup misses rows whose stored name differs slightly
     * (e.g. "Mrs. Salina Ali" on the office database), and the insert
     * then collides on the unique slug (MySQL 1062). Matching on the
     * slug reuses the existing row; the earliest match wins, so a
     * re-seed never adds another duplicate. An existing row is never
     * rewritten — only its photo slot is filled, as before.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function findOrCreatePerson(string $slug, string $name, array $attributes): Person
    {
        $person = Person::query()
            ->where('slug', $slug)
            ->orWhere('name', $name)
            ->orderBy('id')
            ->first();

        return $person ?? Person::query()->create(array_merge(
            ['name' => $name, 'slug' => $slug],
            $attributes,
        ));
    }

    private function seedPeople(array $media): array
    {
        $boardId = LeadershipGroup::board()?->getKey()
            ?? LeadershipGroup::firstOrCreate(
                ['slug' => 'board'],
                ['name' => 'Board of Directors', 'sort_order' => 10, 'is_active' => true, 'is_board' => true],
            )->getKey();

        $chairperson = $this->findOrCreatePerson(
            'mrs-salina-ali',
            'Mrs Salina Ali',
            [
                'position_title' => 'Chairperson',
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

        $md = $this->findOrCreatePerson(
            'mr-mohd-noor-ali',
            'Mr Mohd Noor Ali',
            [
                'position_title' => 'Managing Director',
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

        // A first seed whose photo downloads failed leaves the people
        // photoless; complete them on a later run. A photo an admin set
        // (or removed on purpose and replaced) is never overwritten —
        // only an empty slot is filled.
        foreach ([[$chairperson, $media['chairperson']], [$md, $media['md']]] as [$person, $photo]) {
            if ($photo !== null && empty($person->photo_media_id)) {
                $person->forceFill(['photo_media_id' => $photo->getKey()])->save();
            }
        }

        // Board membership is attached only when the person has none —
        // a re-seed never clobbers memberships an admin changed.
        foreach ([$chairperson, $md] as $person) {
            if (! $person->groups()->exists()) {
                $person->groups()->attach($boardId, [
                    'designation' => $person->position_title,
                    'display_order' => (int) $person->display_order,
                    'is_primary' => true,
                ]);
            }
        }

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
                'block_type' => 'about-editorial',
                'label' => 'Who We Are',
                'config' => [
                    'eyebrow' => 'Who We Are',
                    'heading' => 'Setting trends, shaping new standards of lifestyle',
                    'body' => <<<'HTML'
<p>BORAK REAL ESTATE has been setting trend &amp; shaping new standards of lifestyle in real estate development in Bangladesh since the company's inception. For more than two decades Borak Real Estate has been delivering iconic and luxury Residential, Commercial, Retail &amp; Five Star Hotels/ buildings throughout strategic and premier points of the capital city and beyond.</p>
<p>BORAK REAL ESTATE is credited with introducing and pioneering the revolutionary concept of developing the state-of-the-art 20 storied Unique Trade Centre “UTC BUILDING”, the very first intelligent commercial complex with multi-level basements at the heart of the Dhaka metropolitan city. It has successfully developed a 23 storied, first ever in the country self-owned real 5 Star hotel “THE WESTIN DHAKA” in Bangladesh.</p>
<blockquote><p>Exceeding today's blueprint is our passion.</p></blockquote>
<p>Borak Real Estate is at the forefront of exquisite architectural design, ensuring super structural strength with the highest standards of customer service and excellence. With a proven track record of delivering the most exclusive none-to-second buildings in the capital city, Borak Real Estate has been established, chosen and trusted as one of the largest private luxury developers in Bangladesh.</p>
HTML,
                    'media_id' => $media['who_we_are']?->getKey(),
                    'media_position' => 'right',
                    'secondary_media_id' => $media['profile']?->getKey(),
                    'secondary_media_caption' => 'Borak Mehnur — Banani, Dhaka',
                    'drop_cap' => true,
                    'highlights' => [
                        ['title' => 'Residential', 'description' => 'Apartments & condominiums'],
                        ['title' => 'Commercial', 'description' => 'Offices, malls & retail'],
                        ['title' => 'Hospitality', 'description' => 'Five-star hotels & resorts'],
                    ],
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'default',
                ],
            ],
            [
                'block_type' => 'about-editorial',
                'label' => 'We Belong',
                'config' => [
                    'eyebrow' => 'We Belong',
                    'heading' => 'A concern of the Unique Group',
                    'body' => <<<'HTML'
<p>The Unique Group (UG) is one of the largest and foremost diversified business entities in Bangladesh. Its journey started in early 1980's, and over the years, it has diversified into many new businesses in order to meet the needs of the stakeholders, while contributing significantly to the economy. UG developed a unique business model of creating synergized companies that enjoy the best of entrepreneurial independence and Group wide synergies. This principle has led UG to becoming one of the most powerful business conglomerates.</p>
<p>Today, the span of UG operations is diversified into more than fifteen different business areas. These include Hospitality, Real Estate, Construction &amp; Infrastructure Development, Telecommunication, Share Management, Bank, Insurance, Financial Institution, Manpower Development &amp; Export, Ceramics Industry, Power Plant, International Trade, Media &amp; Publications and Economic Zones.</p>
HTML,
                    'media_id' => $media['we_belong']?->getKey(),
                    // The Unique Group mark is a logo, not a photograph:
                    // it renders whole, never cropped into a frame.
                    'media_fit' => 'contain',
                    'media_position' => 'left',
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'subtle',
                ],
            ],
            [
                'block_type' => 'about-editorial',
                'label' => 'Foundation of Passion',
                'config' => [
                    'eyebrow' => 'Foundation of Passion',
                    'heading' => 'The dream started in 1991',
                    'body' => <<<'HTML'
<p>The dream started in 1991. A visionary and dynamic entrepreneur Mr. Mohd. Noor Ali started the real estate business to change the lifestyle of city dwellers as well as to set trend in this industry in terms of innovation, quality workmanship and the capacity in a massive scale.</p>
<p>At BORAK REAL ESTATE, exceeding today's blue print is our passion. Here we believe construction is not only all about building structures, but also an art. We look for breathtaking innovation, capacity enhancement and unique architectural wonders for different types of projects and these are always reflected in all our business endeavors.</p>
HTML,
                    // The section is the founder's own story, so it carries
                    // his portrait — not the old site's stock photograph.
                    'media_id' => $media['md']?->getKey(),
                    'media_caption' => 'Mr Mohd Noor Ali — Founder & Managing Director',
                    'media_position' => 'right',
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'default',
                ],
            ],
            [
                'block_type' => 'about-feature-list',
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
                    'tone' => 'dark',
                    'anchor_id' => 'core-values',
                ],
            ],
            $this->visionMissionBlock(),
            [
                'block_type' => 'about-editorial',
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
                    // The company logo itself: whole and uncropped, like
                    // the group mark above.
                    'media_fit' => 'contain',
                    'media_position' => 'left',
                    'cta_label' => null,
                    'cta_url' => null,
                    'tone' => 'default',
                ],
            ],
            [
                'block_type' => 'about-editorial',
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
            $this->journeyBlock(),
            [
                'block_type' => 'about-editorial',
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
                    'anchor_id' => 'company-charter',
                ],
            ],
            [
                'block_type' => 'about-leader-message',
                'label' => 'Message from the Chairperson',
                'config' => [
                    'person_id' => $people['chairperson']->getKey(),
                    'photo_side' => 'left',
                    'anchor_id' => 'message-chairperson',
                ],
            ],
            [
                'block_type' => 'about-leader-message',
                'label' => 'Message from the MD',
                'config' => [
                    'person_id' => $people['md']->getKey(),
                    'photo_side' => 'right',
                    'anchor_id' => 'message-md',
                ],
            ],
            $this->closingCtaBlock($media['who_we_are']?->getKey()),
        ];
    }

    /**
     * The page's closing invitation. A reader who has finished the
     * company's story — its history, values and leaders — is offered the
     * two natural next steps: see the proof (the projects) or start a
     * conversation (the contact page). It renders as the call-to-action
     * block's full-width band over the dusk photograph of the head
     * office tower: compact enough to close the page in a single
     * screenful, where the contained panel's stacked contact rows ran
     * long on a phone. Shared by the fresh seed and the upgrade sync.
     *
     * @return array{block_type: string, label: string, config: array<string, mixed>}
     */
    private function closingCtaBlock(mixed $backgroundMediaId = null): array
    {
        return [
            'block_type' => 'cta',
            'label' => 'Closing CTA',
            'config' => [
                'style' => 'band',
                'eyebrow' => 'Since 1991',
                'heading' => 'Become part of',
                'heading_accent' => 'Borak\'s Blueprint',
                'description' => 'Explore the residences and commercial landmarks we are building, or speak with our sales team about finding your place in one.',
                'background_media_id' => $backgroundMediaId,
                'button_label' => 'Explore projects',
                'button_url' => '/projects',
                'secondary_button_label' => 'Contact',
                'secondary_button_url' => '/contact',
            ],
        ];
    }

    /**
     * Vision and Mission are two parallel statements, so they render as
     * two panels under one heading — the feature list's panel layout —
     * instead of one long editorial column where the two blur together.
     * Photographs an editor gave the old editorial column are carried
     * onto the matching panel, never dropped. Shared by the fresh seed
     * and the upgrade sync.
     *
     * @return array{block_type: string, label: string, config: array<string, mixed>}
     */
    private function visionMissionBlock(mixed $visionImageId = null, mixed $missionImageId = null): array
    {
        return [
            'block_type' => 'about-feature-list',
            'label' => 'Vision and Mission',
            'config' => [
                'eyebrow' => 'Vision and Mission',
                'heading' => 'Built for life',
                'intro' => null,
                'items' => [
                    ['title' => 'Vision', 'description' => 'Our vision for BORAK REAL ESTATE is to sustainably standout as a trend setter lifestyle developer brand in the country as well as across the globe with highest level of growth and reputation.', 'image_media_id' => $visionImageId, 'link_label' => null, 'link_url' => null],
                    ['title' => 'Mission', 'description' => 'Our mission is to transform BORAK REAL ESTATE in to an aspired global standard real estate brand with a diversified product innovation including Apartments, Condominiums, Commercial Spaces, Shopping Malls, 5 Star Hotels, Lifestyle Resort, Township Development and many more. To become one of the most valuable companies, BORAK REAL ESTATE will adopt a strategy of business segmentation to create different business clusters functioning as different growth engines. These growth engines will grow and converge into a single entity known as “Borak\'s Blueprint”.', 'image_media_id' => $missionImageId, 'link_label' => null, 'link_url' => null],
                ],
                'columns' => 2,
                'presentation' => 'panels',
                'tone' => 'default',
                'anchor_id' => 'vision-mission',
            ],
        ];
    }

    /**
     * Our Journey — the company's verified milestones as a timeline.
     * Every date is from the company's own published record: the Group's
     * 1982 start is stated in its charter, the rest in the company
     * profile. Shared by the fresh seed and the upgrade sync.
     *
     * @return array{block_type: string, label: string, config: array<string, mixed>}
     */
    private function journeyBlock(): array
    {
        return [
            'block_type' => 'about-timeline',
            'label' => 'Our Journey',
            'config' => [
                'eyebrow' => 'Our Journey',
                'heading' => 'Our journey',
                'intro' => 'Verified milestones in the company’s history.',
                'items' => [
                    [
                        'year' => '1982',
                        'title' => 'The Unique Group begins',
                        'description' => 'Unique Group began its operation in 1982, starting by exporting human resources and pioneering skill development.',
                    ],
                    [
                        'year' => '1991',
                        'title' => 'Incorporated',
                        'description' => 'BORAK was incorporated on 18 August 1991.',
                    ],
                    [
                        'year' => '1996',
                        'title' => 'Commercial operations',
                        'description' => 'The company began commercial operations.',
                    ],
                    [
                        'year' => '2010',
                        'title' => 'Public limited company',
                        'description' => 'BORAK became a public limited company on 28 August 2010. The same year, each share was split from Tk. 100 to Tk. 10 (12 July 2010).',
                    ],
                ],
            ],
        ];
    }

    /**
     * Bring a page seeded by the first version up to the current design
     * without disturbing editorial work: fill image slots that are still
     * empty (a first seed whose downloads failed heals itself), give the
     * Foundation section the founder's portrait and Who We Are its
     * magazine treatment, replace the seeded statistics strip with the
     * Our Journey timeline, turn the seeded Vision and Mission column
     * into its two panels, append the closing invitation when the page
     * has none (or turn the seeded closing panel into the band), and
     * tidy the block order afterwards.
     *
     * @param  array<string, Media|null>  $media
     */
    private function syncExistingPage(Page $page, array $media): void
    {
        $blocks = $page->blocks()->orderBy('sort_order')->get();
        $structureChanged = false;

        // The stock photograph the first version seeded for Foundation.
        $stockPhotoId = Media::query()
            ->where('title', 'About — Foundation of Passion')
            ->value('id');

        foreach ($blocks as $block) {
            $config = (array) ($block->config ?? []);
            $changed = false;

            $fill = function (string $key, ?Media $image) use (&$config, &$changed): void {
                if ($image !== null && empty($config[$key])) {
                    $config[$key] = $image->getKey();
                    $changed = true;
                }
            };

            if ($block->block_type === 'hero') {
                $fill('background_media_id', $media['hero']);
            }

            if (in_array($block->block_type, ['editorial', 'about-editorial'], true)) {
                match ($block->label) {
                    'Who We Are' => $this->syncWhoWeAre($config, $media, $changed),
                    'We Belong' => $fill('media_id', $media['we_belong']),
                    'Foundation of Passion' => $this->syncFoundation($config, $media, $stockPhotoId, $changed),
                    'Our Logo and Statement' => $fill('media_id', $media['logo']),
                    'Company Charter' => $fill('media_id', $media['charter']),
                    default => null,
                };

                // The two logo sections render their mark whole, never
                // cropped into a photograph's frame — set the fit only
                // while the editor has not chosen one themselves.
                if (in_array($block->label, ['We Belong', 'Our Logo and Statement'], true) && empty($config['media_fit'])) {
                    $config['media_fit'] = 'contain';
                    $changed = true;
                }
            }

            if ($changed) {
                $block->forceFill(['config' => $config])->save();
            }
        }

        // Vision and Mission began as one long editorial column; as two
        // parallel statements they belong in two panels. Convert only
        // while the body still holds the seeded text — an edited column
        // is the editor's, not the seeder's — and carry any photographs
        // the editor chose onto the matching panel.
        $visionMission = $blocks->first(
            fn (PageBlock $block): bool => $block->block_type === 'editorial' && $block->label === 'Vision and Mission',
        );

        if ($visionMission !== null) {
            $config = (array) ($visionMission->config ?? []);
            $body = (string) ($config['body'] ?? '');

            if (str_contains($body, 'sustainably standout') && str_contains($body, 'growth engines will grow and converge')) {
                $converted = $this->visionMissionBlock($config['media_id'] ?? null, $config['secondary_media_id'] ?? null);

                $visionMission->forceFill([
                    'block_type' => $converted['block_type'],
                    'config' => $converted['config'],
                ])->save();
            }
        }

        // The statistics strip repeats the journey's dates; remove it
        // only while it still holds exactly the seeded facts — an edited
        // strip is the editor's, not the seeder's.
        $statistics = $blocks->firstWhere('block_type', 'statistics');

        if ($statistics !== null) {
            $labels = collect((array) ($statistics->config['items'] ?? []))
                ->pluck('label')
                ->all();

            if ($labels === ['Incorporated', 'Commercial operations', 'Public limited company', 'Ready-mix concrete units']) {
                $statistics->delete();
                $structureChanged = true;
            }
        }

        if (! $blocks->contains('label', 'Our Journey')) {
            $journey = $this->journeyBlock();

            PageBlock::query()->create([
                'page_id' => $page->getKey(),
                'block_type' => $journey['block_type'],
                'sort_order' => $this->journeySortOrder($page),
                'schema_version' => 1,
                'config' => $journey['config'],
                'label' => $journey['label'],
                'is_enabled' => true,
            ]);

            $structureChanged = true;
        }

        // The closing invitation goes last, after the leaders' messages,
        // and is only ever appended when the page has none — an existing
        // one (and any edits to it) is the editor's.
        if (! $blocks->contains('block_type', 'cta')) {
            $cta = $this->closingCtaBlock($media['who_we_are']?->getKey());

            PageBlock::query()->create([
                'page_id' => $page->getKey(),
                'block_type' => $cta['block_type'],
                'sort_order' => (int) $page->blocks()->max('sort_order') + 1,
                'schema_version' => 1,
                'config' => $cta['config'],
                'label' => $cta['label'],
                'is_enabled' => true,
            ]);

            $structureChanged = true;
        }

        // The first closing invitation was the contained panel; the page
        // now closes with the full-width band. Upgrade only while the
        // panel still holds the seeded words word for word — an edited
        // heading means the editor has taken ownership of the section.
        $closingCta = $blocks->firstWhere('block_type', 'cta');

        if ($closingCta !== null
            && ($closingCta->config['heading'] ?? null) === 'Become part of Borak\'s Blueprint'
            && empty($closingCta->config['style'])) {
            $closingCta->forceFill([
                'config' => $this->closingCtaBlock($media['who_we_are']?->getKey())['config'],
            ])->save();
        }

        // The ERA rebuild (2026-12-05): the About page's sections render
        // in the calm ERA treatment. Convert the generic blocks to the
        // about-* types by (type, label) — type change only, config is
        // never touched, so editor edits survive. Runs after every other
        // upgrade above, because those still match on the generic types
        // (the Vision/Mission conversion, the journey sort order).
        // The feature lists also gain their tone here when the editor
        // has not chosen one: the Values band is dark, Vision and
        // Mission are light panels.
        foreach ($page->blocks()->orderBy('sort_order')->get() as $block) {
            $config = (array) ($block->config ?? []);
            $changed = false;

            $target = match ([$block->block_type, $block->label]) {
                ['editorial', 'Who We Are'],
                ['editorial', 'We Belong'],
                ['editorial', 'Foundation of Passion'],
                ['editorial', 'Our Logo and Statement'],
                ['editorial', 'Company Profile'],
                ['editorial', 'Company Charter'] => 'about-editorial',
                ['feature_list', 'Our Values'],
                ['feature_list', 'Vision and Mission'] => 'about-feature-list',
                ['timeline', 'Our Journey'] => 'about-timeline',
                ['leader_message', 'Message from the Chairperson'],
                ['leader_message', 'Message from the MD'] => 'about-leader-message',
                default => null,
            };

            if ($target !== null && $block->block_type !== $target) {
                $block->forceFill(['block_type' => $target]);
                $changed = true;
            }

            if ($target === 'about-feature-list' && empty($config['tone'])) {
                $config['tone'] = $block->label === 'Our Values' ? 'dark' : 'default';
                $changed = true;
            }

            if ($changed) {
                $block->forceFill(['config' => $config])->save();
            }
        }

        if ($structureChanged) {
            $page->blocks()
                ->orderBy('sort_order')
                ->get()
                ->values()
                ->each(fn (PageBlock $block, int $index) => $block->forceFill(['sort_order' => $index])->save());
        }
    }

    /**
     * Who We Are's magazine treatment for an existing block: its second
     * photograph, the drop cap, the sector cards, and the creed pull-quote
     * inside the copy — each only where the editor has not already set
     * their own.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, Media|null>  $media
     */
    private function syncWhoWeAre(array &$config, array $media, bool &$changed): void
    {
        if (empty($config['media_id']) && $media['who_we_are'] !== null) {
            $config['media_id'] = $media['who_we_are']->getKey();
            $changed = true;
        }

        if (empty($config['secondary_media_id']) && $media['profile'] !== null) {
            $config['secondary_media_id'] = $media['profile']->getKey();
            $changed = true;
        }

        if (empty($config['secondary_media_caption'])) {
            $config['secondary_media_caption'] = 'Borak Mehnur — Banani, Dhaka';
            $changed = true;
        }

        if (empty($config['drop_cap'])) {
            $config['drop_cap'] = true;
            $changed = true;
        }

        if (empty($config['highlights'])) {
            $config['highlights'] = [
                ['title' => 'Residential', 'description' => 'Apartments & condominiums'],
                ['title' => 'Commercial', 'description' => 'Offices, malls & retail'],
                ['title' => 'Hospitality', 'description' => 'Five-star hotels & resorts'],
            ];
            $changed = true;
        }

        $body = (string) ($config['body'] ?? '');

        if (! str_contains($body, 'blueprint is our passion')) {
            $quote = '<blockquote><p>Exceeding today\'s blueprint is our passion.</p></blockquote>';
            $secondParagraphEnd = $this->nthPosition($body, '</p>', 2);
            $config['body'] = $secondParagraphEnd !== null
                ? substr_replace($body, $quote, $secondParagraphEnd, 0)
                : $body.$quote;
            $changed = true;
        }
    }

    /**
     * The Foundation section is the founder's story: swap the old site's
     * stock photograph (or an empty slot) for his portrait, and caption
     * it, unless the editor has already chosen their own image.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, Media|null>  $media
     */
    private function syncFoundation(array &$config, array $media, mixed $stockPhotoId, bool &$changed): void
    {
        $current = $config['media_id'] ?? null;

        if (($current === null || ($stockPhotoId !== null && (int) $current === (int) $stockPhotoId)) && $media['md'] !== null) {
            $config['media_id'] = $media['md']->getKey();
            $changed = true;
        }

        if (empty($config['media_caption'])) {
            $config['media_caption'] = 'Mr Mohd Noor Ali — Founder & Managing Director';
            $changed = true;
        }
    }

    /**
     * Where the journey belongs: directly after the Company Profile
     * section (the slot the statistics strip occupied), or at the end
     * of the page when the profile section cannot be found.
     */
    private function journeySortOrder(Page $page): int
    {
        $profile = $page->blocks()
            ->whereIn('block_type', ['editorial', 'about-editorial'])
            ->where('label', 'Company Profile')
            ->first();

        if ($profile !== null) {
            $page->blocks()
                ->where('sort_order', '>', $profile->sort_order)
                ->increment('sort_order');

            return (int) $profile->sort_order + 1;
        }

        return (int) $page->blocks()->max('sort_order') + 1;
    }

    /**
     * Byte offset just after the nth occurrence of $needle, or null.
     */
    private function nthPosition(string $haystack, string $needle, int $n): ?int
    {
        $offset = 0;

        for ($i = 0; $i < $n; $i++) {
            $position = strpos($haystack, $needle, $offset);

            if ($position === false) {
                return null;
            }

            $offset = $position + strlen($needle);
        }

        return $offset;
    }
}
