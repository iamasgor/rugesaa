<?php

namespace App\Filament\Pages\SitePages;

use App\Enums\SitePage;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class EditDonatePage extends EditSitePage
{
    protected static ?string $slug = 'pages/donate';

    protected static ?string $title = 'Donation page';

    protected static ?string $navigationLabel = 'Donation page';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 1;

    protected static function sitePage(): SitePage
    {
        return SitePage::Donate;
    }

    protected function publicUrl(): string
    {
        return route('donate');
    }

    /**
     * @return array<Component>
     */
    protected function formComponents(): array
    {
        return [
            Section::make('Page heading')
                ->columns(2)
                ->schema([
                    TextInput::make('intro.title')->label('Title')->required()->maxLength(120),
                    Textarea::make('intro.intro')->label('Introduction')->rows(2)->maxLength(300),
                ]),

            Section::make('Payment information')
                ->description('Shown beside the donation form. Leave a field empty to hide it. Double-check the account details with the bank before publishing.')
                ->columns(2)
                ->schema([
                    TextInput::make('payment.title')->label('Heading')->required()->maxLength(120)->columnSpanFull(),
                    Textarea::make('payment.intro')->label('Introduction')->rows(2)->maxLength(400)->columnSpanFull(),
                    TextInput::make('payment.account_name')->label('Account name')->maxLength(160),
                    TextInput::make('payment.account_number')->label('Account number')->maxLength(60),
                    TextInput::make('payment.bank_name')->label('Bank name')->maxLength(120),
                    TextInput::make('payment.branch')->label('Branch')->maxLength(160),
                    TextInput::make('payment.routing_number')->label('Routing number')->maxLength(30),
                    TextInput::make('payment.branch_phone')->label('Branch contact')->maxLength(40),
                    TextInput::make('payment.branch_email')->label('Branch email')->email()->maxLength(160),
                    Textarea::make('payment.branch_address')->label('Branch address')->rows(2)->maxLength(300),
                ]),

            Section::make('Help & support')
                ->columns(2)
                ->schema([
                    TextInput::make('support.title')->label('Heading')->required()->maxLength(120),
                    Textarea::make('support.intro')->label('Introduction')->rows(2)->maxLength(300),
                    Repeater::make('support.contacts')
                        ->label('Contacts')
                        ->schema([
                            TextInput::make('name')->required()->maxLength(120),
                            TextInput::make('role')->label('Role')->maxLength(200),
                            TextInput::make('phone')->tel()->maxLength(40),
                            TextInput::make('email')->email()->maxLength(160),
                        ])
                        ->columns(2)
                        ->addActionLabel('Add contact')
                        ->maxItems(8)
                        ->columnSpanFull(),
                ]),

            Section::make('Donation transparency')
                ->columns(2)
                ->schema([
                    TextInput::make('transparency.title')->label('Heading')->required()->maxLength(120),
                    Textarea::make('transparency.intro')->label('Introduction')->rows(2)->maxLength(300),
                    TagsInput::make('transparency.points')->label('Points')->columnSpanFull(),
                ]),
        ];
    }
}
