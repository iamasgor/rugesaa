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

        return $schema
            ->columns(2)
            ->components([
                Section::make('Account')
                    ->description('The member logs in with their member ID, issued when the membership is activated.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Full name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('member_no')
                            ->label('Member ID')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Issued when the membership is activated'),
                        TextInput::make('email')
                            ->email()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                    ]),

                Section::make('Profile')
                    ->relationship('profile')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('phone')
                            ->tel()
                            ->placeholder('+8801712345678')
                            ->required()
                            ->maxLength(32)
                            ->regex('/^\+?[0-9\s\-]{8,20}$/'),
                        FileUpload::make('photo_path')
                            ->label('Photo')
                            ->image()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('profile-photos')
                            ->maxSize(2048),
                        Select::make('degree')
                            ->options(Degree::class)
                            ->required(),
                        TextInput::make('batch')
                            ->label('Passing year / batch')
                            ->placeholder('e.g. 2002')
                            ->required()
                            ->maxLength(20),
                        TextInput::make('student_id')
                            ->label('Student ID')
                            ->maxLength(50),
                        TextInput::make('hall')
                            ->maxLength(255),
                        Select::make('specialization')
                            ->options(Specialization::class),
                        Select::make('sector')
                            ->options(Sector::class),
                        TextInput::make('position')
                            ->maxLength(255),
                        TextInput::make('organization')
                            ->maxLength(255),
                        TextInput::make('location')
                            ->maxLength(255),
                        Textarea::make('address')
                            ->label('Current / Permanent Address')
                            ->maxLength(500)
                            ->rows(2)
                            ->columnSpanFull(),
                        Toggle::make('show_in_directory')
                            ->label('Show in member directory')
                            ->default(true),
                        Toggle::make('mentor_opt_in')
                            ->label('Open to mentoring'),
                        Toggle::make('newsletter_opt_in')
                            ->label('Receives newsletter')
                            ->default(true),
                    ]),

            ]);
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
