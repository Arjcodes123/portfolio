<?php

namespace App\Filament\Resources\Leads;

use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Models\Lead;
use App\Support\GeoCountry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Everyone who left their details, or whom you add by hand after a WhatsApp or email enquiry. */
class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Lead::query()->where('status', 'new')->where('kind', '!=', 'updates')->count();

        return $n ? (string) $n : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kind')->options(Lead::KINDS)->default('enquiry')->required(),
            Select::make('status')->options(Lead::STATUSES)->default('new')->required(),
            TextInput::make('name')->maxLength(120),
            TextInput::make('email')->email()->maxLength(190),
            TextInput::make('phone')->maxLength(40),
            Select::make('service')->options(Lead::SERVICES),
            TextInput::make('source')->label('Came from')->maxLength(80)->helperText('For example whatsapp, referral, linkedin.'),
            TextInput::make('value')->label('Value in rupees')->numeric()->minValue(0),
            Textarea::make('message')->rows(5)->columnSpanFull(),
            Textarea::make('note')->label('Your notes')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll('60s')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('M j, H:i')->timezone('Asia/Karachi')->sortable(),
                TextColumn::make('kind')->badge()->formatStateUsing(fn (string $state): string => Lead::KINDS[$state] ?? $state),
                TextColumn::make('name')->searchable()->placeholder('-')
                    ->description(fn (Lead $r): string => implode(' · ', array_filter([$r->email, $r->phone]))),
                TextColumn::make('message')->limit(60)->wrap()->searchable()->placeholder('-'),
                TextColumn::make('source')->label('Came from')->placeholder('Direct')
                    ->description(fn (Lead $r): ?string => $r->country ? GeoCountry::name($r->country) : null),
                SelectColumn::make('status')->options(Lead::STATUSES)->selectablePlaceholder(false),
                TextColumn::make('value')->label('Rs')->numeric()->placeholder('-')->sortable(),
            ])
            ->filters([
                SelectFilter::make('kind')->options(Lead::KINDS),
                SelectFilter::make('status')->options(Lead::STATUSES),
            ])
            ->recordActions([
                Action::make('whatsapp')->label('WhatsApp')->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->visible(fn (Lead $r): bool => filled($r->phone))
                    ->url(fn (Lead $r): string => 'https://wa.me/'.self::international((string) $r->phone), shouldOpenInNewTab: true),
                Action::make('email')->icon(Heroicon::OutlinedEnvelope)
                    ->visible(fn (Lead $r): bool => filled($r->email))
                    ->url(fn (Lead $r): string => 'mailto:'.$r->email),
                EditAction::make()->label('Open'),
                DeleteAction::make(),
            ]);
    }

    /** A number as wa.me wants it: digits with the country code; a leading 0 is taken as Pakistan. */
    public static function international(string $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone);

        return str_starts_with($digits, '00') ? substr($digits, 2) : (str_starts_with($digits, '0') ? '92'.substr($digits, 1) : $digits);
    }

    public static function getPages(): array
    {
        return ['index' => ListLeads::route('/')];
    }
}
