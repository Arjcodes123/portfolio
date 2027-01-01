<?php

namespace App\Filament\Resources\Players;

use App\Filament\Resources\Players\Pages\ListPlayers;
use App\Models\Career;
use App\Models\CareerVersion;
use App\Models\Player;
use App\Support\Games;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Everybody who keeps a career here. An older version of a career can be put back. */
class PlayerResource extends Resource
{
    protected static ?string $model = Player::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Players';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('careers'))
            ->defaultSort('seen_at', 'desc')
            ->columns([
                TextColumn::make('email')->searchable(),
                TextColumn::make('progress')->wrap()
                    ->state(fn (Player $r): array => $r->careers->map(fn (Career $c): string => (Games::ALL[$c->game]['name'] ?? $c->game).', '.Career::describe($c->game, $c->save))->all())
                    ->listWithLineBreaks()->placeholder('Nothing yet'),
                TextColumn::make('paid')->state(fn (Player $r): string => collect(Games::ALL)->filter(fn (array $g, string $slug): bool => $r->unlockCode($slug) !== null)->pluck('name')->implode(', '))->placeholder('-'),
                TextColumn::make('seen_at')->label('Last played')->dateTime('M j, H:i')->timezone('Asia/Karachi')->sortable(),
            ])
            ->recordActions([
                Action::make('restore')
                    ->label('Older versions')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->visible(fn (Player $r): bool => self::versions($r) !== [])
                    ->modalDescription('The version you pick goes to the player the next time they open the game. What they have now is kept in this list.')
                    ->modalSubmitActionLabel('Put this one back')
                    ->schema(fn (Player $r): array => [Radio::make('version')->options(self::versions($r))->required()])
                    ->action(function (Player $r, array $data): void {
                        $version = CareerVersion::query()->whereIn('career_id', $r->careers->pluck('id'))->findOrFail($data['version']);
                        Career::query()->findOrFail($version->career_id)->restore($version);
                        Notification::make()->success()->title('Put back.')->send();
                    }),
                DeleteAction::make()->modalHeading('Delete this player and all their progress?')->modalDescription('Use this when somebody asks for their data to be deleted. It cannot be undone.'),
            ]);
    }

    /** @return array<int, string> */
    private static function versions(Player $player): array
    {
        $games = $player->careers->pluck('game', 'id');

        return CareerVersion::query()->whereIn('career_id', $games->keys())->orderByDesc('id')->get()
            ->mapWithKeys(fn (CareerVersion $v): array => [$v->id => $v->created_at->timezone('Asia/Karachi')->format('M j, H:i').'  '.Career::describe($games[$v->career_id], $v->save).' ('.$v->why.')'])->all();
    }

    public static function getPages(): array
    {
        return ['index' => ListPlayers::route('/')];
    }
}
