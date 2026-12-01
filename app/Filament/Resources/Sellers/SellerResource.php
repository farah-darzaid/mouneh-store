<?php

namespace App\Filament\Resources\Sellers;

use App\Filament\Resources\Sellers\Pages\CreateSeller;
use App\Filament\Resources\Sellers\Pages\EditSeller;
use App\Filament\Resources\Sellers\Pages\ListSellers;
use App\Models\Seller;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SellerResource extends Resource
{
    protected static ?string $model = Seller::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $modelLabel = 'بائع';

    protected static ?string $pluralModelLabel = 'البائعون';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('اسم المتجر')
                ->required()
                ->maxLength(255),
            TextInput::make('slug')
                ->label('الرابط')
                ->helperText('يظهر بالرابط: /s/اسم-الرابط (حروف إنجليزية وأرقام وشرطة فقط)')
                ->required()
                ->alphaDash()
                ->unique(ignoreRecord: true)
                ->maxLength(255),
            TextInput::make('whatsapp')
                ->label('رقم واتساب')
                ->helperText('مثال: 0791234567 (بيتحول تلقائياً للصيغة الدولية)')
                ->required()
                ->tel()
                ->dehydrateStateUsing(function (?string $state): string {
                    $digits = preg_replace('/\D+/', '', (string) $state);
                    if (str_starts_with($digits, '00')) {
                        $digits = substr($digits, 2);
                    } elseif (str_starts_with($digits, '0')) {
                        $digits = '962' . substr($digits, 1);
                    }

                    return $digits;
                })
                ->rule('regex:/^[0-9+\s-]{9,16}$/'),
            TextInput::make('delivery_fee')
                ->label('رسوم التوصيل')
                ->numeric()->minValue(0)->default(1)->required()->suffix('دينار'),
            TextInput::make('free_delivery_over')
                ->label('توصيل مجاني للطلبات من')
                ->helperText('اتركيه فاضي إذا ما في توصيل مجاني')
                ->numeric()->minValue(0)->suffix('دينار'),
            TextInput::make('min_order')
                ->label('الحد الأدنى للطلب')
                ->numeric()->minValue(0)->default(0)->required()->suffix('دينار'),
            Toggle::make('accepting_orders')
                ->label('استقبال الطلبات')
                ->helperText('أطفئيه لإيقاف الطلبات مؤقتاً (إجازة، نفاد المنتجات...)')
                ->default(true),
            Textarea::make('description')
                ->label('وصف المتجر')
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('المتجر')->searchable(),
                TextColumn::make('slug')->label('الرابط')->copyable(),
                TextColumn::make('whatsapp')->label('واتساب'),
                TextColumn::make('products_count')->counts('products')->label('المنتجات'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSellers::route('/'),
            'create' => CreateSeller::route('/create'),
            'edit' => EditSeller::route('/{record}/edit'),
        ];
    }
}
