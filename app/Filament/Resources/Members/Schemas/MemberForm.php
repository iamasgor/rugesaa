<?php

namespace App\Filament\Resources\Members\Schemas;

use App\Enums\Degree;
use App\Enums\Sector;
use App\Enums\Specialization;
use App\Models\MembershipPlan;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class MemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Account')
                    ->description('The member logs in with their member ID (issued when the membership is activated). Leave the password empty to send one by SMS and email.')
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
                            ->placeholder('Issued when the membership is activated')
                            ->visibleOn('edit'),
                        TextInput::make('email')
                            ->email()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->rule(Password::default())
                            ->confirmed()
                            ->visibleOn('create'),
                        TextInput::make('password_confirmation')
                            ->label('Confirm password')
                            ->password()
                            ->revealable()
                            ->requiredWith('password')
                            ->dehydrated(false)
                            ->visibleOn('create'),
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

                Section::make('Membership')
                    ->description('Activated immediately, since the committee has already verified this member. Leave the plan empty to only create the account.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->visibleOn('create')
                    ->schema([
                        Select::make('membership_plan_id')
                            ->label('Plan')
                            ->options(fn (): array => MembershipPlan::query()->active()->pluck('name', 'id')->all()),
                        DatePicker::make('membership_starts_at')
                            ->label('Membership starts')
                            ->default(now())
                            ->required(fn ($get): bool => filled($get('membership_plan_id'))),
                    ]),
            ]);
    }
}
