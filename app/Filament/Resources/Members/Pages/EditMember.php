<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\Actions\MemberPasswordActions;
use App\Filament\Resources\Members\MemberResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMember extends EditRecord
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            MemberPasswordActions::setPassword(),
            MemberPasswordActions::sendResetLink(),
            DeleteAction::make(),
        ];
    }

    /**
     * The member ID is not mass assignable, so it is set here before the rest of the form is saved.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (array_key_exists('member_no', $data)) {
            $record->forceFill(['member_no' => $data['member_no']]);
            unset($data['member_no']);
        }

        return parent::handleRecordUpdate($record, $data);
    }
}
