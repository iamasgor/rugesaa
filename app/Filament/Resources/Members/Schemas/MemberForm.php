<?php

namespace App\Filament\Resources\Members\Schemas;

use App\Actions\RegisterMember;
use App\Enums\Degree;
use App\Enums\Sector;
use App\Enums\Specialization;
use App\Models\MemberProfile;
use App\Models\MembershipPlan;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;

class MemberForm
{
    public static function configure(Schema $schema): Schema
    {
        if ($schema->getOperation() === 'create') {
            return self::configureCreate($schema);
        }

        return self::configureEdit($schema);
    }

    /**
     * The same sections, labels and order as the create form, with the membership shown read-only
     * (it is managed under Memberships) and the extra profile fields kept in a collapsed section.
     */
    private static function configureEdit(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Membership')
                    ->description('The member logs in with their member ID. Change or renew a membership under Memberships.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('member_no')
                            ->label('Member ID')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Issued when the membership is activated'),
                        TextEntry::make('current_membership')
                            ->label('Current Membership')
                            ->state(fn (User $record): string => $record->currentMembership?->plan->name ?? 'No current membership'),
                    ]),

                Section::make('Personal Information')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Full Name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email Address')
                            ->email()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => 'This email is already registered.']),
                        Group::make()
                            ->relationship('profile')
                            ->columns(2)
                            ->columnSpanFull()
                            ->schema([
                                TextInput::make('phone')
                                    ->label('Mobile Number')
                                    ->helperText('(Please Provide Your WhatsApp Number, If Available)')
                                    ->tel()
                                    ->placeholder('01XXXXXXXXX')
                                    ->required()
                                    ->maxLength(32)
                                    ->regex('/^\+?[0-9\s\-]{8,20}$/')
                                    ->unique(ignoreRecord: true)
                                    ->validationMessages([
                                        'regex' => 'Enter a valid mobile number, for example 01712345678.',
                                        'unique' => 'This mobile number is already registered.',
                                    ])
                                    ->columnSpanFull(),
                                Textarea::make('address')
                                    ->label('Current / Permanent Address')
                                    ->maxLength(500)
                                    ->rows(3)
                                    ->columnSpanFull(),
                                FileUpload::make('photo_path')
                                    ->label('Profile Photo')
                                    ->helperText('(Maximum file size: 2 MB. Supported formats: JPG, JPEG, PNG and WEBP.)')
                                    ->image()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->disk('public')
                                    ->directory('profile-photos')
                                    ->maxSize(2048),
                            ]),
                    ]),

                Section::make('Academic & Professional Details')
                    ->relationship('profile')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('degree')
                            ->label('Degree Earned')
                            ->placeholder('Select Your Degree')
                            ->options(fn (?string $state): array => self::withCurrentOption(
                                RegisterMember::degreeOptions(),
                                $state,
                                fn (string $value): string => Degree::tryFrom($value)?->getLabel() ?? $value,
                            ))
                            ->required(),
                        Select::make('batch')
                            ->label('Passing Year')
                            ->helperText('(As Mentioned on Your Certificate)')
                            ->placeholder('Select Passing Year')
                            ->options(fn (?string $state): array => self::withCurrentOption(
                                collect(RegisterMember::passingYears())->mapWithKeys(fn (int $year): array => [(string) $year => (string) $year])->all(),
                                $state,
                            ))
                            ->required(),
                        TextInput::make('position')
                            ->label('Current Profession / Designation (Optional)')
                            ->maxLength(255),
                        TextInput::make('organization')
                            ->label('Current Organization / Workplace')
                            ->maxLength(255),
                    ]),

                Section::make('Additional Details')
                    ->description('Other profile details. Members can change everything here except the student ID from their portal profile.')
                    ->relationship('profile')
                    ->collapsed()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('student_id')
                            ->label('Student ID')
                            ->maxLength(50),
                        TextInput::make('hall')
                            ->maxLength(255),
                        Select::make('specialization')
                            ->options(Specialization::class),
                        Select::make('sector')
                            ->options(Sector::class),
                        TextInput::make('location')
                            ->label('City / Location')
                            ->maxLength(255),
                        Toggle::make('show_in_directory')
                            ->label('Show in member directory'),
                        Toggle::make('mentor_opt_in')
                            ->label('Open to mentoring'),
                        Toggle::make('newsletter_opt_in')
                            ->label('Receives newsletter'),
                    ]),
            ]);
    }

    /**
     * Keep a saved value selectable even when it is not one of the registration choices,
     * such as an older "1999-00" batch or the current-student degree.
     *
     * @param  array<int|string, string>  $options
     * @param  (callable(string): string)|null  $label
     * @return array<int|string, string>
     */
    private static function withCurrentOption(array $options, ?string $current, ?callable $label = null): array
    {
        if (blank($current) || array_key_exists($current, $options)) {
            return $options;
        }

        return [$current => $label ? $label($current) : $current] + $options;
    }

    /**
     * The same fields, labels and choices as the public membership registration form.
     * The member gets their member ID and password by SMS and email once it is created.
     */
    private static function configureCreate(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Membership Registration')
                    ->description('Select the membership category that applies to the member. It is activated immediately, and the member ID and password are sent by SMS and email.')
                    ->columnSpanFull()
                    ->schema([
                        Radio::make('membership_plan_id')
                            ->hiddenLabel()
                            ->options(fn (): array => self::registrationPlans()
                                ->mapWithKeys(fn (MembershipPlan $plan): array => [$plan->id => $plan->name.' — BDT '.number_format($plan->price)])
                                ->all())
                            ->descriptions(fn (): array => self::registrationPlans()
                                ->filter(fn (MembershipPlan $plan): bool => filled($plan->description))
                                ->mapWithKeys(fn (MembershipPlan $plan): array => [$plan->id => (string) $plan->description])
                                ->all())
                            ->columns(2)
                            ->required()
                            ->validationMessages(['required' => 'Please select a membership category.']),
                    ]),

                Section::make('Personal Information')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Full Name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email Address')
                            ->email()
                            ->maxLength(255)
                            ->unique(User::class, 'email')
                            ->validationMessages(['unique' => 'This email is already registered.']),
                        TextInput::make('phone')
                            ->label('Mobile Number')
                            ->helperText('(Please Provide Your WhatsApp Number, If Available)')
                            ->tel()
                            ->placeholder('01XXXXXXXXX')
                            ->required()
                            ->maxLength(32)
                            ->regex('/^\+?[0-9\s\-]{8,20}$/')
                            ->unique(MemberProfile::class, 'phone')
                            ->validationMessages([
                                'regex' => 'Enter a valid mobile number, for example 01712345678.',
                                'unique' => 'This mobile number is already registered.',
                            ])
                            ->columnSpanFull(),
                        Textarea::make('address')
                            ->label('Current / Permanent Address')
                            ->maxLength(500)
                            ->rows(3)
                            ->columnSpanFull(),
                        FileUpload::make('photo_path')
                            ->label('Profile Photo')
                            ->helperText('(Maximum file size: 2 MB. Supported formats: JPG, JPEG, PNG and WEBP.)')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->disk('public')
                            ->directory('profile-photos')
                            ->maxSize(2048),
                    ]),

                Section::make('Academic & Professional Details')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('degree')
                            ->label('Degree Earned')
                            ->placeholder('Select Your Degree')
                            ->options(RegisterMember::degreeOptions())
                            ->required(),
                        Select::make('passing_year')
                            ->label('Passing Year')
                            ->helperText('(As Mentioned on Your Certificate)')
                            ->placeholder('Select Passing Year')
                            ->options(collect(RegisterMember::passingYears())->mapWithKeys(fn (int $year): array => [$year => (string) $year])->all())
                            ->required(),
                        TextInput::make('position')
                            ->label('Current Profession / Designation (Optional)')
                            ->maxLength(255),
                        TextInput::make('organization')
                            ->label('Current Organization / Workplace')
                            ->maxLength(255),
                    ]),
            ]);
    }

    /**
     * The plans a new member can register with: open, and not a renewal.
     *
     * @return Collection<int, MembershipPlan>
     */
    private static function registrationPlans(): Collection
    {
        return MembershipPlan::query()->forJoining()->get();
    }
}
