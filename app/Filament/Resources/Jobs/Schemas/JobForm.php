<?php

namespace App\Filament\Resources\Jobs\Schemas;

use App\Enums\JobType;
use App\Support\Permissions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * The job form HR uses to add and edit open roles.
 *
 * The Published toggle is the two-tier publish gate (D1): only an
 * actor holding jobs.publish can change it. Without that permission
 * the toggle is disabled and the create/edit pages force the record
 * to stay unpublished, so an editor can draft a role but never put
 * it on the public page by accident.
 */
class JobForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Role')
                    ->description('The role as visitors see it on the Careers page.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Job title')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                if (blank($get('slug')) && filled($state)) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->helperText('Lowercase letters, numbers and single hyphens. This is the public address: /careers/your-slug.'),
                        TextInput::make('department')
                            ->label('Department')
                            ->required()
                            ->maxLength(100)
                            ->helperText('The team the role belongs to, for example Sales or Engineering.'),
                        TextInput::make('location')
                            ->label('Location')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Where the role is based, for example Banani, Dhaka.'),
                        Select::make('type')
                            ->label('Employment type')
                            ->options(JobType::options())
                            ->required()
                            ->native(false),
                        TextInput::make('experience')
                            ->label('Experience')
                            ->maxLength(100)
                            ->placeholder('e.g. 3–5 years')
                            ->helperText('Plain text, for example 3–5 years. Leave blank if experience does not matter.'),
                        TextInput::make('vacancies')
                            ->label('Openings')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->helperText('How many people are being hired for this role.'),
                        DatePicker::make('deadline')
                            ->label('Application deadline')
                            ->native(false)
                            ->helperText('Leave blank for a rolling vacancy. Roles past their deadline stop appearing on the public page.'),
                    ])
                    ->columns(2),
                Section::make('Details')
                    ->description('What the role involves and what the applicant needs. Use the editor toolbar for bold text and lists.')
                    ->schema([
                        RichEditor::make('summary')
                            ->label('Summary')
                            ->fileAttachments(false)
                            ->toolbarButtons([
                                ['bold', 'italic', 'link'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->maxLength(2000)
                            ->required()
                            ->columnSpanFull()
                            ->helperText('One or two sentences shown on the role card and at the top of the detail page. Use bold for emphasis where it helps.'),
                        RichEditor::make('responsibilities')
                            ->label('What you will do')
                            ->fileAttachments(false)
                            ->toolbarButtons([
                                ['bold', 'italic', 'link'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->maxLength(10000)
                            ->required()
                            ->columnSpanFull()
                            ->helperText('Use the numbered list button for responsibilities. Each list item appears as a numbered point on the public page.'),
                        RichEditor::make('requirements')
                            ->label('What you will bring')
                            ->fileAttachments(false)
                            ->toolbarButtons([
                                ['bold', 'italic', 'link'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->maxLength(10000)
                            ->required()
                            ->columnSpanFull()
                            ->helperText('Use the numbered list button for requirements. Each list item appears as a numbered point on the public page.'),
                        RichEditor::make('nice_to_have')
                            ->label('Nice to have')
                            ->fileAttachments(false)
                            ->toolbarButtons([
                                ['bold', 'italic', 'link'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->maxLength(10000)
                            ->columnSpanFull()
                            ->helperText('Optional. Use the numbered list button for items. Each list item appears as a numbered point on the public page.'),
                    ]),
                Section::make('Pay')
                    ->description('The salary HR entered for this role. The public page shows the figure exactly as entered here.')
                    ->schema([
                        TextInput::make('salary_min')
                            ->label('Salary from (BDT)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->helperText('Leave both salary fields blank to hide the salary on the public page. The page never prints "Negotiable".'),
                        TextInput::make('salary_max')
                            ->label('Salary to (BDT)')
                            ->numeric()
                            ->integer()
                            ->minValue(0),
                    ])
                    ->columns(2),
                Section::make('Publishing')
                    ->description('Whether the role is live on the public Careers page.')
                    ->schema([
                        Toggle::make('is_published')
                            ->label('Published')
                            ->default(false)
                            ->disabled(fn (): bool => ! auth()->user()?->can(Permissions::JOBS_PUBLISH))
                            ->helperText(fn (): string => auth()->user()?->can(Permissions::JOBS_PUBLISH)
                                ? 'Published roles appear on the public Careers page. Unpublish to hide a role without deleting it.'
                                : 'Only staff with the publish permission can publish a role. Save it now and an approver will publish it.'),
                        Toggle::make('is_open')
                            ->label('Open for applications')
                            ->default(true)
                            ->helperText('Turn off to close a role for applications while keeping it visible, for example while a shortlist is being made.'),
                        TextInput::make('sort_order')
                            ->label('Order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first on the public page.'),
                    ])
                    ->columns(2),
            ])
            ->columns(1);
    }
}
