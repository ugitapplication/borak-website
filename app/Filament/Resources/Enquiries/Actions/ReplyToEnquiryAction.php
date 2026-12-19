<?php

namespace App\Filament\Resources\Enquiries\Actions;

use App\Models\Enquiry;
use App\Models\User;
use App\Support\Enquiries\EnquiryReplySender;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Reply to an enquiry's visitor by email, from the inbox — the reply the
 * sales notification promises ("reply from there so the follow-up is
 * recorded"). The mail is sent through the admin mail config and the
 * reply is stored in the conversation either way: a failure stays visible
 * with its error instead of vanishing. A sent reply moves a New enquiry
 * to Contacted. Disabled when the visitor gave no email address.
 */
class ReplyToEnquiryAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'reply';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Reply');
        $this->icon(Heroicon::OutlinedPaperAirplane);
        $this->authorize('update');
        $this->disabled(fn (Enquiry $record): bool => blank($record->email));
        $this->tooltip(fn (Enquiry $record): ?string => blank($record->email)
            ? 'No email address was given for this enquiry.'
            : null);

        $this->modalHeading(fn (Enquiry $record): string => 'Reply to '.$record->name);
        $this->modalDescription('The reply is emailed to the visitor and saved in the conversation.');

        $this->form([
            Placeholder::make('to')
                ->label('To')
                ->content(fn (Enquiry $record): string => (string) $record->email),
            TextInput::make('subject')
                ->label('Subject')
                ->required()
                ->maxLength(255),
            Textarea::make('message')
                ->label('Message')
                ->required()
                ->rows(8)
                ->maxLength(5000),
        ]);

        $this->fillForm(function (Enquiry $record): array {
            $projectName = $record->project?->name;

            return [
                'subject' => 'Re: New website enquiry'.($projectName !== null ? ' — '.$projectName : ''),
                'message' => 'Dear '.$record->name.",\n\n",
            ];
        });

        $this->action(function (array $data, Enquiry $record): void {
            $sender = Auth::user();
            abort_unless($sender instanceof User, 403);

            $reply = app(EnquiryReplySender::class)->send(
                $record,
                $sender,
                (string) $data['subject'],
                (string) $data['message'],
            );

            if ($reply->sent_at !== null) {
                Notification::make()
                    ->success()
                    ->title('Reply sent')
                    ->body('Your reply was emailed to '.$record->email.'.')
                    ->send();
            } else {
                Notification::make()
                    ->danger()
                    ->title('Reply could not be sent')
                    ->body($reply->email_error ?? 'The email failed. The reply is saved in the conversation — try again.')
                    ->send();
            }
        });
    }
}
