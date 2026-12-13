<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Models\Post;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make()->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?Post $record): void {
                                if ($record === null && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Address')
                            ->prefix('arjcodes.com/blog/')
                            ->required()
                            ->maxLength(190)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->validationMessages(['regex' => 'Use lowercase letters, numbers and hyphens only.'])
                            ->unique(ignoreRecord: true)
                            ->helperText('Changing this on a live post breaks links to the old address.'),
                        Textarea::make('excerpt')
                            ->label('Summary')
                            ->rows(2)
                            ->maxLength(500)
                            ->helperText('One or two sentences for the blog list. Also used for search results if the SEO description is empty.'),
                        RichEditor::make('body')
                            ->label('Post')
                            ->required()
                            ->fileAttachmentsDisk('uploads')
                            ->fileAttachmentsDirectory(fn (): string => 'blog/'.now()->format('Y/m'))
                            ->fileAttachmentsVisibility('public')
                            ->extraInputAttributes(['style' => 'min-height: 24rem']),
                    ]),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make('Publishing')->schema([
                        Select::make('status')
                            ->options(['draft' => 'Draft', 'published' => 'Published'])
                            ->default('draft')
                            ->selectablePlaceholder(false)
                            ->required(),
                        DateTimePicker::make('published_at')
                            ->label('Publish date')
                            ->seconds(false)
                            ->helperText('Leave empty to use the moment you publish. A future date keeps it hidden until then.'),
                    ]),
                    Section::make('Cover image')->schema([
                        FileUpload::make('cover_image')
                            ->hiddenLabel()
                            ->image()
                            ->disk('uploads')
                            ->directory('blog/covers')
                            ->visibility('public')
                            ->maxSize(4096)
                            ->helperText('Shown at the top of the post and when it is shared. About 1200 by 630 pixels works best.'),
                        TextInput::make('cover_alt')
                            ->label('Describe the image')
                            ->maxLength(255),
                    ])->collapsible(),
                    Section::make('Search engines')->schema([
                        TextInput::make('meta_title')
                            ->label('SEO title')
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->helperText(fn (?string $state): string => 'Leave empty to use the post title. '.($state ? mb_strlen($state).' characters (aim for 40 to 60).' : '')),
                        Textarea::make('meta_description')
                            ->label('SEO description')
                            ->rows(3)
                            ->maxLength(320)
                            ->live(onBlur: true)
                            ->helperText(fn (?string $state): string => ($state ? mb_strlen($state) : 0).' characters (aim for 120 to 156).'),
                    ])->collapsible(),
                ])->columnSpan(['lg' => 1]),
            ]);
    }
}
