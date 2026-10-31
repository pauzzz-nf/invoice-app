<?php

namespace App\Filament\Resources\InvoiceResource\Pages;

use App\Domain\Invoices\Enums\InvoiceStatus;
use App\Filament\Resources\InvoiceResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditInvoice extends EditRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function authorizeAccess(): void
    {
        parent::authorizeAccess();

        abort_unless($this->getRecord()->isEditable(), 403, 'Invoice sudah dikirim dan tidak bisa diedit.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('finalize')
                ->label('Finalize & Send')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn () => $this->record->status === InvoiceStatus::Draft)
                ->action(function () {
                    $this->record->update([
                        'status' => InvoiceStatus::Sent,
                        'sent_at' => now(),
                    ]);

                    Notification::make()->title('Invoice Sent!')->success()->send();
                    $this->redirect(InvoiceResource::getUrl('view', ['record' => $this->record]));
                }),

            Actions\DeleteAction::make(),
        ];
    }
}
