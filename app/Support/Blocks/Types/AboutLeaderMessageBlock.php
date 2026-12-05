<?php

namespace App\Support\Blocks\Types;

use App\Models\Person;
use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Leader message — About (ERA). One leader's full first-person
 * message in the calm ERA treatment: portrait with desktop parallax,
 * message revealing line by line, letter-style sign-off.
 *
 * The block stores only which person to feature and how to lay the
 * section out. The name, title, photograph, quote and message always
 * come from the person's record (People in the admin), so an
 * unpublished person — or one whose message has not been written yet —
 * can never be surfaced by stale block configuration: the section
 * simply does not render.
 *
 * The blade omits the unverified "Do good and do well" line from the
 * rendered message and quote (see the blade); the stored record is
 * never rewritten here.
 */
final class AboutLeaderMessageBlock extends Block
{
    public function type(): string
    {
        return 'about-leader-message';
    }

    public function label(): string
    {
        return 'Leader message — About (ERA)';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'One leader’s full message on the About page — parallax portrait and complete text from their People record.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedChatBubbleBottomCenterText;
    }

    public function defaultConfig(): array
    {
        return [
            'person_id' => null,
            'photo_side' => 'left',
            'anchor_id' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'person_id' => ['nullable', 'integer'],
            'photo_side' => ['required', 'string', Rule::in(['left', 'right'])],
            'anchor_id' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
        ];
    }

    public function formSchema(): array
    {
        return [
            Select::make('person_id')
                ->label('Leader')
                ->options(fn (): array => Person::query()
                    ->ordered()
                    ->pluck('name', 'id')
                    ->all())
                ->placeholder('Choose a leader')
                ->helperText('Photo, quote and message come from the person’s record under People. The section appears only while that person is published and has a message.')
                ->columnSpanFull(),
            Select::make('photo_side')
                ->label('Portrait side')
                ->options([
                    'left' => 'Left',
                    'right' => 'Right',
                ])
                ->required(),
            TextInput::make('anchor_id')
                ->label('Anchor ID')
                ->maxLength(60)
                ->helperText('Optional. Lets other pages link straight to this message, e.g. "message-chairperson".'),
        ];
    }

    public function summary(array $config): ?string
    {
        $personId = (int) ($config['person_id'] ?? 0);

        if ($personId <= 0) {
            return null;
        }

        $name = Person::query()->whereKey($personId)->value('name');

        return filled($name) ? 'Message — '.$name : null;
    }
}
