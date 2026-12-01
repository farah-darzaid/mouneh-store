<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $modelLabel = 'منتج';

    protected static ?string $pluralModelLabel = 'المنتجات';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('seller_id')
                ->label('البائع')
                ->relationship('seller', 'name')
                ->required()
                ->searchable()
                ->preload(),
            TextInput::make('name')
                ->label('اسم المنتج')
                ->required()
                ->maxLength(255),
            TextInput::make('price')
                ->label('السعر')
                ->required()
                ->numeric()
                ->minValue(0)
                ->suffix('دينار'),
            TextInput::make('stock')
                ->label('الكمية المتوفرة')
                ->helperText('اتركيها فاضية إذا الكمية غير محدودة. صفر = نفدت الكمية.')
                ->numeric()
                ->integer()
                ->minValue(0),
            Toggle::make('is_available')
                ->label('متوفر')
                ->default(true),
            Textarea::make('description')
                ->label('الوصف')
                ->rows(3)
                ->columnSpanFull(),
            FileUpload::make('image')
                ->label('صورة المنتج')
                ->image()
                ->disk('public')
                ->directory('products')
                ->visibility('public')
                ->imageEditor()
                ->maxSize(4096)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->label('الصورة')->disk('public')->square(),
                TextColumn::make('name')->label('المنتج')->searchable(),
                TextColumn::make('seller.name')->label('البائع')->sortable(),
                TextColumn::make('price')->label('السعر')->suffix(' دينار')->sortable(),
                TextColumn::make('stock')
                    ->label('المتوفر')
                    ->placeholder('غير محدود')
                    ->sortable()
                    ->color(fn ($state) => $state !== null && $state <= 0 ? 'danger' : null),
                IconColumn::make('is_available')->label('متوفر')->boolean(),
            ])
            ->filters([
                SelectFilter::make('seller_id')->label('البائع')->relationship('seller', 'name'),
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
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
