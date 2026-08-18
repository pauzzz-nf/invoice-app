<?php

namespace App\Filament\Resources\InvoiceResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('paid_at')->default(now())->required(),
            Forms\Components\TextInput::make('amount')->numeric()->required(),
            Forms\Components\Select::make('method')
                ->options(['Transfer' => 'Transfer', 'Cash' => 'Cash'])
                ->required(),
            Forms\Components\TextInput::make('reference'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('paid_at')->date(),
                Tables\Columns\TextColumn::make('amount')
                    ->formatStateUsing(fn ($state) => \App\Support\MoneyHelper::format($state)),
                Tables\Columns\TextColumn::make('method'),
                Tables\Columns\TextColumn::make('reference'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Catat Pembayaran'),
            ]);
    }

}
