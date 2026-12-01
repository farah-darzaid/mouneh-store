<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $modelLabel = 'طلب';

    protected static ?string $pluralModelLabel = 'الطلبات';

    public const STATUSES = [
        'new' => 'جديد',
        'preparing' => 'قيد التجهيز',
        'delivered' => 'تم التوصيل',
        'cancelled' => 'ملغي',
    ];

    public static function getNavigationBadge(): ?string
    {
        return Order::where('status', 'new')->count() ?: null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('tracking_code')->label('رقم الطلب')->disabled(),
            Select::make('status')->label('الحالة')->options(self::STATUSES)->required(),
            TextInput::make('total')->label('المجموع')->numeric()->suffix('دينار'),
            TextInput::make('customer_name')->label('اسم الزبون')->required(),
            TextInput::make('phone')->label('الهاتف')->required(),
            TextInput::make('area')->label('المنطقة')->required(),
            Textarea::make('notes')->label('ملاحظات')->rows(2)->columnSpanFull(),
            Repeater::make('items')
                ->label('المنتجات')
                ->relationship()
                ->schema([
                    TextInput::make('name')->label('المنتج')->required(),
                    TextInput::make('price')->label('السعر')->numeric()->required(),
                    TextInput::make('quantity')->label('الكمية')->numeric()->required(),
                ])
                ->columns(3)
                ->addable(false)
                ->deletable(false)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->columns([
                TextColumn::make('tracking_code')->label('رقم الطلب')->searchable()->copyable(),
                TextColumn::make('customer_name')->label('الزبون')->searchable(),
                TextColumn::make('phone')->label('الهاتف')->searchable(),
                TextColumn::make('area')->label('المنطقة'),
                TextColumn::make('total')->label('المجموع')->suffix(' دينار')->sortable(),
                SelectColumn::make('status')->label('الحالة')->options(self::STATUSES)->selectablePlaceholder(false),
                TextColumn::make('created_at')->label('التاريخ')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
