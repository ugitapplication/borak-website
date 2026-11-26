<?php

namespace App\Support\Pages;

use App\Support\Settings\SettingsService;

/**
 * The contact page's frequently asked questions.
 *
 * Every answer describes how this site's own enquiry process works —
 * the same promises the enquiry form already makes in its own words
 * (pricing is confirmed by the sales team; the team will contact you) —
 * plus facts read live from the site settings (the hotline, the email
 * address, the head office's hours). Nothing here states a fact about
 * the company that does not come from the settings or the form itself,
 * and any question whose facts are missing is left out entirely.
 */
final class ContactFaqs
{
    /**
     * @return array<int, array{question: string, answer: string}>
     */
    public static function items(SettingsService $settings): array
    {
        $contact = $settings->contact();
        $phone = $contact['phone'];
        $email = $contact['email'];

        $callPhrase = $phone !== null
            ? 'or call '.$phone
            : 'or call the sales hotline shown on this page';

        $items = [
            [
                'question' => 'How do I book a site visit?',
                'answer' => 'Choose the Book a site visit option in the enquiry form on this page, '
                    .$callPhrase.', and the sales team will arrange a time that suits you.',
            ],
            [
                'question' => 'How do I find out the price of a home?',
                'answer' => 'Prices are confirmed by the sales team. Send an enquiry about the '
                    .'project you are interested in, '.$callPhrase.', and the team will share the '
                    .'current price and the payment options with you.',
            ],
            [
                'question' => 'I own land. How does a joint venture begin?',
                'answer' => 'Choose the Landowner (joint venture) option in the enquiry form and '
                    .'tell us about your land. The landowner team will contact you to discuss the '
                    .'next steps.',
            ],
        ];

        $office = $settings->primaryOffice();

        if ($office !== null && filled($office['business_hours'] ?? null)) {
            $items[] = [
                'question' => 'When is the head office open?',
                'answer' => 'The head office'.(filled($office['address'] ?? null) ? ' at '.$office['address'] : '')
                    .' is open '.$office['business_hours'].'.',
            ];
        }

        if ($email !== null || $phone !== null) {
            $reach = $email !== null && $phone !== null
                ? 'Write to '.$email.' or call '.$phone
                : ($email !== null ? 'Write to '.$email : 'Call '.$phone);

            $items[] = [
                'question' => 'I am an existing customer. Who do I contact about my home?',
                'answer' => $reach.' and mention your project and apartment, and your message '
                    .'will be passed to the right team.',
            ];
        }

        return $items;
    }
}
