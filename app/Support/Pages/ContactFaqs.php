<?php

namespace App\Support\Pages;

use App\Support\Settings\SettingsService;

/**
 * The contact page's frequently asked questions.
 *
 * The list itself is managed in Site Settings (the "Contact page"
 * section): the admin adds, edits, deletes and reorders questions, and
 * the answers are rich text. When nothing has been saved yet the five
 * standard questions below are used, so existing installs render
 * identically with no admin action.
 *
 * Answers must never hard-type a phone number, email address or office
 * hours: they use live-facts tokens instead, replaced at render time
 * from the current settings — so a changed phone number never leaves a
 * stale one in an answer.
 *
 * Tokens:
 * - {phone} — the primary phone, or "the sales hotline shown on this
 *   page" when no phone is set.
 * - {email} — the primary email, or "the email address shown on this
 *   page" when no email is set.
 * - {hours} — the head office's business hours. An answer using this
 *   token is only shown while hours are set; there is no honest
 *   fallback phrase for missing hours.
 * - {office_address} — " at <address>" when the head office has an
 *   address, nothing when it does not, so "The head office{office_address}
 *   is open {hours}." reads correctly either way.
 *
 * A question whose facts are missing is left out: the hours question
 * while no hours are set, and the existing-customer question while
 * neither an email nor a phone is set. Any answer that still contains
 * an unreplaced token after substitution is dropped too — a bare token
 * must never reach the page.
 */
final class ContactFaqs
{
    /**
     * The five standard questions, used when the admin has saved no
     * FAQs yet — and pre-filled into the settings form so the admin
     * sees them instead of an empty list. Answers use live-facts
     * tokens, never literal contact details.
     *
     * @return array<int, array{question: string, answer: string, requires_any?: list<string>}>
     */
    public static function defaults(): array
    {
        return [
            [
                'question' => 'How do I book a site visit?',
                'answer' => 'Choose the Book a site visit option in the enquiry form on this page, '
                    .'or call {phone}, and the sales team will arrange a time that suits you.',
            ],
            [
                'question' => 'How do I find out the price of a home?',
                'answer' => 'Prices are confirmed by the sales team. Send an enquiry about the '
                    .'project you are interested in, or call {phone}, and the team will share the '
                    .'current price and the payment options with you.',
            ],
            [
                'question' => 'I own land. How does a joint venture begin?',
                'answer' => 'Choose the Landowner (joint venture) option in the enquiry form and '
                    .'tell us about your land. The landowner team will contact you to discuss the '
                    .'next steps.',
            ],
            [
                'question' => 'When is the head office open?',
                'answer' => 'The head office{office_address} is open {hours}.',
            ],
            [
                'question' => 'I am an existing customer. Who do I contact about my home?',
                'answer' => 'Write to {email} or call {phone} and mention your project and apartment, '
                    .'and your message will be passed to the right team.',
                'requires_any' => ['email', 'phone'],
            ],
        ];
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    public static function items(SettingsService $settings): array
    {
        $contact = $settings->contact();
        $phone = $contact['phone'];
        $email = $contact['email'];
        $office = $settings->primaryOffice();
        $hours = $office['business_hours'] ?? null;
        $officeAddress = $office['address'] ?? null;

        $live = [
            'phone' => $phone,
            'email' => $email,
            'hours' => filled($hours) ? (string) $hours : null,
            'office_address' => filled($officeAddress) ? (string) $officeAddress : null,
        ];

        $items = [];

        foreach ($settings->contactFaqs() as $faq) {
            $question = trim((string) ($faq['question'] ?? ''));
            $answer = (string) ($faq['answer'] ?? '');

            if ($question === '' || trim(strip_tags($answer)) === '') {
                continue;
            }

            // A standard question keeps its "only while its facts exist"
            // rule even after the admin has saved the list: matched by
            // its exact question text. If the admin rewords the question
            // the rule no longer matches, but the token fallbacks still
            // keep the rendered answer truthful.
            $default = self::defaultForQuestion($question);

            if ($default !== null && isset($default['requires_any'])) {
                $hasFact = false;

                foreach ($default['requires_any'] as $token) {
                    if ($live[$token] !== null) {
                        $hasFact = true;
                        break;
                    }
                }

                if (! $hasFact) {
                    continue;
                }
            }

            $resolved = self::resolveTokens($answer, $live);

            if ($resolved === null) {
                continue;
            }

            // Answers are admin-entered rich text; run them through the
            // same sanitizer boundary as other CMS content before the
            // blade outputs them unescaped.
            $items[] = [
                'question' => $question,
                'answer' => self::sanitizeAnswer($resolved),
            ];
        }

        return $items;
    }

    /**
     * Sanitize a FAQ answer for unescaped output.
     *
     * Plain-text answers need no sanitizer: they contain no markup,
     * and skipping it keeps phone numbers and email addresses byte
     * for byte — the sanitizer encodes + and @ as numeric entities,
     * which would put &#43;880... into the page and the FAQ schema.
     * Rich-text answers go through the CMS sanitizer, then the three
     * entities it makes for characters that are inert in text and in
     * quoted attributes (+, @, =) are decoded back. Quotes and &
     * stay encoded — they are what keep the markup safe.
     */
    private static function sanitizeAnswer(string $answer): string
    {
        if (strip_tags($answer) === $answer) {
            return $answer;
        }

        return str_replace(
            ['&#43;', '&#64;', '&#61;'],
            ['+', '@', '='],
            PageContentRenderer::sanitizer()->sanitize($answer),
        );
    }

    /**
     * @return array{question: string, answer: string, requires_any?: list<string>}|null
     */
    private static function defaultForQuestion(string $question): ?array
    {
        foreach (self::defaults() as $default) {
            if ($default['question'] === $question) {
                return $default;
            }
        }

        return null;
    }

    /**
     * Replace the live-facts tokens in an answer. Returns null when the
     * answer cannot be shown honestly: it uses {hours} while no hours
     * are set, or a token is left unreplaced.
     *
     * @param  array{phone: string|null, email: string|null, hours: string|null, office_address: string|null}  $live
     */
    private static function resolveTokens(string $answer, array $live): ?string
    {
        if (str_contains($answer, '{hours}') && $live['hours'] === null) {
            return null;
        }

        $resolved = str_replace(
            [
                '{phone}',
                '{email}',
                '{hours}',
                '{office_address}',
            ],
            [
                $live['phone'] ?? 'the sales hotline shown on this page',
                $live['email'] ?? 'the email address shown on this page',
                $live['hours'] ?? '',
                $live['office_address'] !== null ? ' at '.$live['office_address'] : '',
            ],
            $answer,
        );

        // Never render a bare token: an unknown or mistyped token drops
        // the whole answer rather than leaking "{...}" onto the page.
        if (preg_match('/\{[a-z_]+\}/', $resolved) === 1) {
            return null;
        }

        return $resolved;
    }
}
