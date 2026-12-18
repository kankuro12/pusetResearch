<?php

namespace App\Console\Commands;

use App\Http\Controllers\admin\BoardMessageController;
use App\Http\Controllers\admin\BookController;
use App\Http\Controllers\admin\ContactController;
use App\Http\Controllers\admin\FaqController;
use App\Http\Controllers\admin\GuidelineController;
use App\Http\Controllers\admin\PopupController;
use App\Http\Controllers\admin\SettingController;
use App\Http\Controllers\admin\TeamController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

class RerenderCachedPages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:rerender
                            {--url= : Base URL for assets/links baked into cached pages (defaults to APP_URL from .env)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rerender all cached front pages (resources/views/front/cache) using APP_URL from .env for assets';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $appUrl = rtrim((string) ($this->option('url') ?: env('APP_URL') ?: config('app.url')), '/');

        if ($appUrl === '') {
            $this->error('APP_URL is empty. Set APP_URL in .env or pass --url=https://example.com');

            return self::FAILURE;
        }

        // Bake APP_URL into every asset()/route()/vasset() call made while
        // rendering the cached blades, so links stay correct when the
        // cached files are served later without a request context.
        config(['app.url' => $appUrl]);
        URL::forceRootUrl($appUrl);

        $this->info("Rerendering cached pages with APP_URL: {$appUrl}");

        $steps = [
            'Books, archive, home & articles' => fn () => (new BookController())->render(),
            'Team' => fn () => TeamController::render(),
            'FAQ' => fn () => (new FaqController())->render(),
            'Contact & contact footer' => fn () => (new ContactController())->render(),
            'Popups' => fn () => PopupController::cache(),
            'Guidelines' => fn () => GuidelineController::cache(),
            'Board messages' => fn () => (new BoardMessageController())->render(),
            'Sidebar (associates)' => fn () => (new SettingController())->render(),
            'Meta' => fn () => SettingController::metaRender(),
            'Policy' => fn () => SettingController::policyRender(),
            'About' => fn () => SettingController::aboutRender(),
        ];

        $failed = [];

        foreach ($steps as $label => $render) {
            try {
                $render();
                $this->line("  <info>[OK]</info> {$label}");
            } catch (\Throwable $e) {
                $failed[] = $label;
                $this->line("  <error>[FAILED]</error> {$label}: {$e->getMessage()}");
            }
        }

        // Cached blades changed on disk; drop compiled views so they recompile.
        // Use $this->callSilently so nested Artisan::call('cache:rerender')
        // (e.g. from the MCP endpoint) keeps this command's output intact.
        $this->callSilently('view:clear');

        if ($failed !== []) {
            $this->error('Rerender finished with failures: ' . implode(', ', $failed));

            return self::FAILURE;
        }

        $this->info('All cached pages rerendered successfully.');

        return self::SUCCESS;
    }
}
