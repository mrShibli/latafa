<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\StoredFile;
use App\Services\R2ConnectionTester;
use App\Support\MediaStorage;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

/**
 * @property-read Schema $form
 */
class ManageStorage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloud;

    protected static ?string $navigationLabel = 'Storage';

    protected static ?string $title = 'Storage';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'system/storage';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var list<array{label: string, passed: bool, message: string}> */
    public array $testSteps = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem();
    }

    public function mount(): void
    {
        $r2 = MediaStorage::r2Settings();

        $this->form->fill([
            'active' => MediaStorage::active(),
            'r2_account_id' => $r2['account_id'],
            'r2_access_key_id' => $r2['access_key_id'],
            'r2_secret_access_key' => '',
            'r2_bucket' => $r2['bucket'],
            'r2_endpoint' => $r2['endpoint'],
            'r2_public_url' => $r2['public_url'],
            'r2_prefix' => $r2['prefix'],
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $isR2 = fn (Get $get): bool => $get('active') === MediaStorage::R2;

        return $schema->components([
            Section::make('Where new uploads go')
                ->description('Files keep working where they were saved: switching only changes where new uploads go.')
                ->schema([
                    Radio::make('active')
                        ->hiddenLabel()
                        ->options([
                            MediaStorage::SERVER => 'Server (this website\'s disk)',
                            MediaStorage::R2 => 'Cloudflare R2',
                        ])
                        ->descriptions([
                            MediaStorage::R2 => 'Needs a passing connection test with the settings below before it can be switched on.',
                        ])
                        ->live()
                        ->required(),
                ]),
            Section::make('Cloudflare R2')
                ->visible($isR2)
                ->schema([
                    TextInput::make('r2_account_id')
                        ->label('Account ID')
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, ?string $old, Get $get, Set $set): void {
                            $current = (string) $get('r2_endpoint');
                            if ($current === '' || $current === MediaStorage::endpointFor((string) $old)) {
                                $set('r2_endpoint', MediaStorage::endpointFor(trim((string) $state)));
                            }
                        }),
                    TextInput::make('r2_access_key_id')->label('Access Key ID'),
                    TextInput::make('r2_secret_access_key')
                        ->label('Secret Access Key')
                        ->password()
                        ->revealable(false)
                        ->placeholder(fn (): string => Setting::hasSecret(MediaStorage::SETTING_GROUP, 'r2_secret_access_key') ? 'Saved — leave blank to keep' : 'Not set')
                        ->helperText('Stored encrypted and never shown again.'),
                    TextInput::make('r2_bucket')->label('Bucket name'),
                    TextInput::make('r2_endpoint')
                        ->label('Endpoint URL')
                        ->url()
                        ->helperText('Filled in from the Account ID.'),
                    TextInput::make('r2_public_url')
                        ->label('Public URL')
                        ->url()
                        ->helperText('Your r2.dev address or custom domain, e.g. https://media.latafa.com'),
                    TextInput::make('r2_prefix')
                        ->label('Folder prefix (optional)')
                        ->helperText('Keeps the site\'s files inside one folder of the bucket.'),
                    Placeholder::make('test_status')
                        ->label('Connection test')
                        ->content(fn (): HtmlString => $this->testStatus())
                        ->columnSpanFull(),
                ])
                ->footerActions([
                    Action::make('testConnection')
                        ->label('Test connection')
                        ->icon(Heroicon::OutlinedSignal)
                        ->action(fn () => $this->testConnection()),
                ])
                ->columns(2),
            Section::make('Usage')
                ->schema([
                    Placeholder::make('usage')
                        ->hiddenLabel()
                        ->content(fn (): HtmlString => $this->usageSummary()),
                ])
                ->collapsible(),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save')
                            ->submit('save'),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    public function testConnection(): void
    {
        $result = app(R2ConnectionTester::class)->run($this->formR2Settings());
        $this->testSteps = $result['steps'];

        $notification = Notification::make()
            ->title($result['passed'] ? 'R2 connection works' : 'R2 connection test failed')
            ->body($result['passed'] ? 'You can now switch uploads to Cloudflare R2.' : (collect($result['steps'])->firstWhere('passed', false)['message'] ?? null));

        ($result['passed'] ? $notification->success() : $notification->danger())->send();
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $r2 = $this->formR2Settings();

        if ($data['active'] === MediaStorage::R2 && ! MediaStorage::isR2Verified($r2)) {
            throw ValidationException::withMessages([
                'data.active' => 'Run "Test connection" with these R2 settings and make sure it passes before switching to R2.',
            ]);
        }

        Setting::setMany(MediaStorage::SETTING_GROUP, [
            'active' => $data['active'],
            'r2_account_id' => trim((string) ($data['r2_account_id'] ?? $r2['account_id'])),
            'r2_access_key_id' => trim((string) ($data['r2_access_key_id'] ?? $r2['access_key_id'])),
            'r2_bucket' => trim((string) ($data['r2_bucket'] ?? $r2['bucket'])),
            'r2_endpoint' => trim((string) ($data['r2_endpoint'] ?? $r2['endpoint'])),
            'r2_public_url' => rtrim(trim((string) ($data['r2_public_url'] ?? $r2['public_url'])), '/'),
            'r2_prefix' => trim((string) ($data['r2_prefix'] ?? $r2['prefix']), '/ '),
        ]);

        if (filled($data['r2_secret_access_key'] ?? null)) {
            Setting::setSecret(MediaStorage::SETTING_GROUP, 'r2_secret_access_key', $data['r2_secret_access_key']);
        }

        MediaStorage::flushResolved();

        $this->form->fill([...$data, 'r2_secret_access_key' => '']);

        Notification::make()
            ->title($data['active'] === MediaStorage::R2 ? 'New uploads now go to Cloudflare R2' : 'New uploads now go to the server')
            ->success()
            ->send();
    }

    /**
     * Form values, with the saved secret when the secret field was left blank.
     *
     * @return array<string, mixed>
     */
    protected function formR2Settings(): array
    {
        $saved = MediaStorage::r2Settings();
        $data = $this->data ?? [];
        $value = fn (string $key, string $savedKey): string => trim((string) ($data[$key] ?? $saved[$savedKey]));

        return [
            'account_id' => $value('r2_account_id', 'account_id'),
            'access_key_id' => $value('r2_access_key_id', 'access_key_id'),
            'secret_access_key' => filled($data['r2_secret_access_key'] ?? null) ? (string) $data['r2_secret_access_key'] : $saved['secret_access_key'],
            'bucket' => $value('r2_bucket', 'bucket'),
            'endpoint' => $value('r2_endpoint', 'endpoint'),
            'public_url' => rtrim($value('r2_public_url', 'public_url'), '/'),
            'prefix' => trim($value('r2_prefix', 'prefix'), '/ '),
        ];
    }

    protected function testStatus(): HtmlString
    {
        if ($this->testSteps !== []) {
            $rows = collect($this->testSteps)->map(fn (array $step): string => sprintf(
                '<li>%s <strong>%s</strong> — %s</li>',
                $step['passed'] ? '✅' : '❌',
                e($step['label']),
                e($step['message']),
            ))->implode('');

            return new HtmlString('<ul class="space-y-1 text-sm">'.$rows.'</ul>');
        }

        $saved = Setting::group(MediaStorage::SETTING_GROUP);
        if (blank($saved['r2_last_test_at'] ?? null)) {
            return new HtmlString('<span class="text-sm text-gray-500">Not tested yet.</span>');
        }

        $verified = MediaStorage::isR2Verified($this->formR2Settings());

        return new HtmlString(sprintf(
            '<span class="text-sm">Last test %s: %s</span>',
            e((string) $saved['r2_last_test_at']),
            $verified ? 'passed with these settings' : 'did not pass with these settings — test again',
        ));
    }

    protected function usageSummary(): HtmlString
    {
        $usage = MediaStorage::usage();
        $recent = StoredFile::query()->with('uploader:id,name')->latest()->limit(8)->get();

        $rows = collect([MediaStorage::SERVER => 'Server', MediaStorage::R2 => 'Cloudflare R2'])
            ->map(fn (string $label, string $disk): string => sprintf(
                '<li><strong>%s</strong>: %s files · %s</li>',
                e($label),
                number_format($usage[$disk]['files']),
                e(Number::fileSize($usage[$disk]['bytes'])),
            ))
            ->implode('');

        $recentRows = $recent->map(fn (StoredFile $file): string => sprintf(
            '<li class="truncate"><span class="font-mono">%s</span> — %s · %s · %s</li>',
            e($file->path),
            $file->disk === MediaStorage::R2 ? 'R2' : 'Server',
            e($file->uploader?->name ?? 'System'),
            e($file->created_at?->diffForHumans() ?? ''),
        ))->implode('');

        return new HtmlString(
            '<ul class="space-y-1 text-sm">'.$rows.'</ul>'
            .'<p class="mt-2 text-xs text-gray-500">Counts uploads made since storage tracking started; older server files are not counted.</p>'
            .($recentRows !== '' ? '<p class="mt-4 text-sm font-semibold">Recent uploads</p><ul class="mt-1 space-y-1 text-sm">'.$recentRows.'</ul>' : '')
        );
    }
}
