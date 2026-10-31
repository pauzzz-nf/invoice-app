<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceResource\Pages;
use App\Filament\Resources\InvoiceResource\RelationManagers;
use App\Models\Invoice;
use App\Models\Product;
use App\Support\MoneyHelper;
use Brick\Money\Money;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Wizard::make([
                // STEP 1: Data Client
                Forms\Components\Wizard\Step::make('Client & Dates')
                    ->schema([
                        Forms\Components\Select::make('client_id')
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->required(),
                                Forms\Components\TextInput::make('email')->email(),
                            ])
                            ->required(),
                        Forms\Components\DatePicker::make('issue_date')
                            ->default(now())
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->default(now()->addDays(7))
                            ->required(),
                        Forms\Components\Select::make('currency')
                            ->options(['IDR' => 'IDR'])
                            ->default('IDR')
                            ->required(),
                    ]),

                // STEP 2: Input Barang (Repeater)
                Forms\Components\Wizard\Step::make('Items')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->label('Product')
                                    ->options(fn () => Product::query()->pluck('name', 'id'))
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                                        if (! $state) return;
                                        $product = Product::find($state);
                                        if ($product) {
                                            $set('unit_price', $product->price->getMinorAmount()->toInt());
                                            $set('description', $product->name);
                                            $set('quantity', 1);
                                        }
                                        self::calculateSubtotal($get, $set);
                                    }),

                                Forms\Components\TextInput::make('description')->required(),

                                Forms\Components\TextInput::make('quantity')
                                    ->numeric()->default(1)->required()->live()
                                    ->afterStateUpdated(fn (Get $get, Set $set) => self::calculateSubtotal($get, $set)),

                                Forms\Components\TextInput::make('unit_price')
                                    ->label('Price (Cents)')
                                    ->numeric()->required()->live()
                                    ->afterStateUpdated(fn (Get $get, Set $set) => self::calculateSubtotal($get, $set)),

                                Forms\Components\TextInput::make('subtotal')
                                    ->numeric()->readOnly()->dehydrated(),
                            ])
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::calculateGrandTotal($get, $set))
                            ->columnSpanFull(),
                    ]),

                // STEP 3: Review Total
                Forms\Components\Wizard\Step::make('Review')
                    ->schema([
                        Forms\Components\TextInput::make('total_amount')
                            ->label('Total (Cents)')
                            ->readOnly(),
                        Forms\Components\Placeholder::make('total_formatted')
                            ->label('Terbilang')
                            ->content(fn (Get $get) => MoneyHelper::fromInt((int)$get('total_amount'))),
                    ]),
            ])->columnSpanFull(),
        ]);
    }

    // Logic Hitung Subtotal Baris
    public static function calculateSubtotal(Get $get, Set $set): void
    {
        $qty = (int) $get('quantity');
        $price = (int) $get('unit_price');
        $set('subtotal', $qty * $price);
    }

    // Logic Hitung Grand Total
    public static function calculateGrandTotal(Get $get, Set $set): void
    {
        $items = $get('items') ?? [];
        $total = 0;
        foreach ($items as $item) {
            $total += (int) ($item['subtotal'] ?? 0);
        }
        $set('total_amount', $total);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')->searchable()->default('DRAFT'),
                Tables\Columns\TextColumn::make('client.name')->searchable(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('total_amount')
                    ->formatStateUsing(fn (Money $state) => MoneyHelper::format($state)),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (Invoice $record) => $record->isEditable()),
            ]);
    }

    public static function getRelations(): array
    {
        // Daftarkan Relation Manager yang tadi kita buat lewat CMD
        return [
            RelationManagers\ItemsRelationManager::class,
            RelationManagers\PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'view' => Pages\ViewInvoice::route('/{record}'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
