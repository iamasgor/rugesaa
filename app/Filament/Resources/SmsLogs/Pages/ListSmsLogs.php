<?php

namespace App\Filament\Resources\SmsLogs\Pages;

use App\Enums\SmsStatus;
use App\Exceptions\SmsException;
use App\Filament\Resources\SmsLogs\SmsLogResource;
use App\Models\SmsLog;
use App\Services\Sms\SmsMessenger;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListSmsLogs extends ListRecords
{
    protected static string $resource = SmsLogResource::class;

    /**
     * Send a test SMS to check the gateway settings.
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTestSms')
                ->label('Send test SMS')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->schema([
                    TextInput::make('mobile')
                        ->label('Mobile number')
                        ->tel()
                        ->placeholder('01XXXXXXXXX')
                        ->required()
                        ->regex('/^\+?[0-9\s\-]{8,20}$/'),
                    Textarea::make('message')
                        ->required()
                        ->maxLength(480)
                        ->default('This is a test SMS.'),
                ])
                ->action(function (array $data, SmsMessenger $messenger): void {
                    try {
                        $log = $messenger->send($data['mobile'], $data['message'], 'test');
                    } catch (SmsException $exception) {
                        Notification::make()->title('SMS failed')->body($exception->getMessage())->danger()->send();

                        return;
                    }

                    $notification = Notification::make()->title($log->status === SmsStatus::Sent ? 'SMS sent' : 'SMS not sent')->body($log->response);
                    $log->status === SmsStatus::Sent ? $notification->success() : $notification->warning();
                    $notification->send();
                }),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $countsByStatus = SmsLog::query()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $tabs = ['all' => Tab::make('All')->badge($countsByStatus->sum())];

        foreach (SmsStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->badge($countsByStatus->get($status->value, 0))
                ->badgeColor($status->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status));
        }

        return $tabs;
    }
}
