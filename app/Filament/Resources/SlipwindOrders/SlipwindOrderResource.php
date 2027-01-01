<?php

namespace App\Filament\Resources\SlipwindOrders;

use App\Filament\Resources\SlipwindOrders\Pages\ListSlipwindOrders;
use App\Models\SlipwindOrder;
use App\Support\Games;
use App\Support\SlipwindShop;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use RuntimeException;
use UnitEnum;

/** Payments for the full games: look at the screenshot, type the transaction ID, approve. */
class SlipwindOrderResource extends Resource
{
    protected static ?string $model = SlipwindOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Game payments';

    protected static ?string $modelLabel = 'payment';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = SlipwindOrder::query()->where('status', 'waiting')->count();

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll('60s')
            ->columns([
                TextColumn::make('id')->label('Order')->prefix('#'),
                TextColumn::make('game')->formatStateUsing(fn (string $state): string => Games::ALL[$state]['name'] ?? $state),
                TextColumn::make('email')->searchable()
                    ->description(fn (SlipwindOrder $r): ?string => ($o = $r->sameShot()) ? "Same screenshot as order #{$o->id}" : null),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'approved' => 'success', 'rejected' => 'danger', default => 'warning',
                }),
                TextColumn::make('txn_id')->label('Transaction ID')->searchable()->placeholder('-'),
                TextColumn::make('mailed_at')->label('Buyer told')->dateTime('M j, H:i')->timezone('Asia/Karachi')
                    ->placeholder(fn (SlipwindOrder $r): string => $r->status === 'approved' ? 'Email not sent' : '-'),
                TextColumn::make('created_at')->label('Sent')->dateTime('M j, H:i')->timezone('Asia/Karachi'),
            ])
            ->recordActions([
                Action::make('screenshot')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->modalContent(fn (SlipwindOrder $r): HtmlString => self::shot($r))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Action::make('approve')
                    ->color('success')
                    ->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (SlipwindOrder $r): bool => $r->status !== 'approved')
                    ->modalDescription('Type the transaction ID as your own SadaPay app shows it, after you see the money there.')
                    ->schema([TextInput::make('txn_id')->label('Transaction ID')->required()->maxLength(100)])
                    ->action(function (SlipwindOrder $r, array $data, Action $action): void {
                        try {
                            SlipwindShop::approve($r, $data['txn_id']);
                        } catch (RuntimeException $e) {
                            Notification::make()->danger()->title($e->getMessage())->persistent()->send();
                            $action->halt();
                        }
                        $r->mailed_at
                            ? Notification::make()->success()->title('Approved. The buyer has been emailed.')->send()
                            : Notification::make()->warning()->title('Approved, but the email did not go out. Press Send again in a minute.')->persistent()->send();
                    }),
                Action::make('again')
                    ->label('Send again')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->visible(fn (SlipwindOrder $r): bool => $r->status === 'approved')
                    ->requiresConfirmation()
                    ->modalHeading('Send the approval email again?')
                    ->modalDescription(fn (SlipwindOrder $r): string => "It goes to {$r->email}.")
                    ->action(fn (SlipwindOrder $r) => SlipwindShop::sendUnlock($r)
                        ? Notification::make()->success()->title('Sent.')->send()
                        : Notification::make()->danger()->title('The email did not go out. Try again in a minute.')->send()),
                Action::make('reject')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXMark)
                    ->visible(fn (SlipwindOrder $r): bool => $r->status === 'waiting')
                    ->schema([TextInput::make('note')->label('Reason, sent to the buyer')->required()->maxLength(300)
                        ->default('No payment with these details has reached my account.')])
                    ->action(fn (SlipwindOrder $r, array $data) => SlipwindShop::reject($r, $data['note'])),
            ]);
    }

    private static function shot(SlipwindOrder $r): HtmlString
    {
        $file = SlipwindShop::folder('shots/'.basename($r->screenshot));
        if (! is_file($file)) {
            return new HtmlString('<p>The picture is missing.</p>');
        }

        return new HtmlString('<img alt="Payment screenshot" style="max-width:100%;margin:auto" src="data:'
            .e((string) mime_content_type($file)).';base64,'.base64_encode((string) file_get_contents($file)).'">');
    }

    public static function getPages(): array
    {
        return ['index' => ListSlipwindOrders::route('/')];
    }
}
