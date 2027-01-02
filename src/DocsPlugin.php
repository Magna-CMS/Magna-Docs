<?php

declare(strict_types=1);

namespace Magna\Docs;

use Illuminate\Console\Command;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Translation\Translator;
use Magna\Contracts\RegistersAdminResources;
use Magna\Contracts\RegistersCommands;
use Magna\Contracts\RegistersDashboardWidgets;
use Magna\Contracts\RegistersSettingsPages;
use Magna\Docs\Commands\DocsExportCommand;
use Magna\Docs\Commands\DocsImportCommand;
use Magna\Docs\Commands\DocsSyncCommand;
use Magna\Docs\Filament\Pages\DocsSettingsPage;
use Magna\Docs\Filament\Pages\DocsTransferPage;
use Magna\Docs\Filament\Resources\DocCollectionResource;
use Magna\Docs\Filament\Resources\DocPageResource;
use Magna\Docs\Filament\Widgets\DocsStatsWidget;
use Magna\Docs\Seo\DocsSeoSource;
use Magna\Docs\Seo\SeoDefaultShareImage;
use Magna\Plugins\Plugin;
use Magna\Seo\Registry\SeoSourceRegistry;

class DocsPlugin extends Plugin implements RegistersAdminResources, RegistersCommands, RegistersDashboardWidgets, RegistersSettingsPages
{
    /** @return list<class-string> */
    public function dashboardWidgets(): array
    {
        return [DocsStatsWidget::class];
    }

    /** @return list<class-string<Command>> */
    public function commands(): array
    {
        return [
            DocsSyncCommand::class,
            DocsExportCommand::class,
            DocsImportCommand::class,
        ];
    }

    public function boot(): void
    {
        $this->loadViewsFrom('resources/views', 'docs');
        $this->loadRoutesFrom('routes/web.php', 'web');
        $this->loadRoutesFrom('routes/spaces.php', 'web');

        // Public docs strings, as `docs::docs.<key>` — rendered in the reader's
        // docs language, not the app locale. The SDK leaves translation
        // registration to a plain container call (it lives only on Laravel's
        // concrete Translator).
        /** @var Translator $translator */
        $translator = $this->app->make('translator');
        $translator->addNamespace('docs', $this->basePath.'/resources/lang');

        // With Magna SEO present, its default social image is the share image
        // of last resort for docs pages that have none of their own.
        SeoDefaultShareImage::register($this->app->make(ViewFactory::class));

        $this->registerSeoSource();
    }

    /**
     * With Magna SEO present, published docs pages join its sitemap index,
     * llms.txt and site scan. Neither plugin depends on the other: the
     * Magna\Seo names only autoload behind the class_exists guard, and the
     * source is added only when SEO has actually bound its registry.
     */
    private function registerSeoSource(): void
    {
        if (! class_exists(SeoSourceRegistry::class)) {
            return;
        }

        $app = $this->app;
        $register = static function (SeoSourceRegistry $registry) use ($app): void {
            if (! $registry->has('docs')) {
                $registry->register($app->make(DocsSeoSource::class));
            }
        };

        // SEO binds its registry in register(); depending on boot order it may
        // already be resolved by now, in which case afterResolving never fires.
        if ($app->resolved(SeoSourceRegistry::class)) {
            $register($app->make(SeoSourceRegistry::class));
        } else {
            $app->afterResolving(SeoSourceRegistry::class, $register);
        }
    }

    public function adminResources(): array
    {
        return [
            DocCollectionResource::class,
            DocPageResource::class,
        ];
    }

    /**
     * Returns the Filament page classes that should be registered in the admin
     * panel. AdminPanelProvider calls this via resolvePluginPages().
     * The Settings button in the Installed Plugins page links to settingsPages()[0],
     * so DocsSettingsPage must stay first.
     *
     * @return list<class-string>
     */
    public function settingsPages(): array
    {
        return [
            DocsSettingsPage::class,
            DocsTransferPage::class,
        ];
    }
}
