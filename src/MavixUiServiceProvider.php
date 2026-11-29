<?php

namespace MavixUi;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\ComponentAttributeBag;
use MavixUi\Support\Toast;
use MavixUi\Console\InstallCommand;
use MavixUi\Support\ClassMerger;
use MavixUi\Support\PassthroughMerger;
use MavixUi\Support\TagPrefixer;
use MavixUi\Support\TailwindClassMerger;

class MavixUiServiceProvider extends ServiceProvider
{
    /**
     * Private namespace used by package components to reference one another (<x-mavix-ui::ui.icon>).
     * Always fixed: unaffected by the configured prefix or by application components with the same names.
     */
    public const INTERNAL_NAMESPACE = 'mavix-ui';

    /** View namespace pointing to the components directory (target for component aliases). */
    public const COMPONENT_VIEWS = 'mavix-ui-components';

    public function register(): void
    {
        $this->mergeConfigFrom($this->root('config/mavix-ui.php'), 'mavix-ui');

        $this->app->singleton(ClassMerger::class, fn(Application $app) => $this->makeClassMerger($app));
    }

    public function boot(): void
    {
        // Package views (demo and pagination): view('mavix-ui::demo')
        $this->loadViewsFrom($this->root('resources/views'), 'mavix-ui');

        // Translations: __('mavix-ui::messages.close')
        $this->loadTranslationsFrom($this->root('lang'), 'mavix-ui');

        $this->registerComponents();
        $this->registerClassMerging();
        $this->registerToastMacro();

        if (config('mavix-ui.pagination.default')) {
            Paginator::defaultView('mavix-ui::pagination');
            Paginator::defaultSimpleView('mavix-ui::pagination');
        }

        $this->registerDemoRoute();

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
            $this->registerPublishing();
        }
    }

    /**
     * Without prefix: <x-ui.button> and <x-forms.input>         (anonymous component path)
     * Prefix "mui":   <x-mui::button> and <x-mui::ui.button>    (explicit aliases, no unprefixed tags)
     *
     * Explicit component aliases (Blade::component) are used in prefix mode instead of anonymous
     * component paths: an alias matches literally and is checked first, so it never hijacks a generic
     * application tag such as <x-button>, and an application component cannot shadow an internal reference.
     */
    protected function registerComponents(): void
    {
        $root = $this->root('resources/components');
        $prefix = TagPrefixer::normalize(config('mavix-ui.prefix'));

        // View namespace for package components: view('mavix-ui-components::ui.button')
        $this->loadViewsFrom($root, self::COMPONENT_VIEWS);

        foreach ($this->discoverComponents($root) as ['group' => $group, 'name' => $name]) {
            $view = self::COMPONENT_VIEWS . "::{$group}.{$name}";

            // Always register fixed internal references: <x-mavix-ui::ui.icon>
            Blade::component($view, self::INTERNAL_NAMESPACE . "::{$group}.{$name}");

            if ($prefix !== null) {
                Blade::component($view, "{$prefix}::{$name}");
                Blade::component($view, "{$prefix}::{$group}.{$name}");
            }
        }

        if ($prefix === null) {
            Blade::anonymousComponentPath($root);
        }
    }

    /** @return list<array{group: string, name: string}> */
    protected function discoverComponents(string $root): array
    {
        $components = [];

        foreach (TagPrefixer::GROUPS as $group) {
            foreach (glob($root . DIRECTORY_SEPARATOR . $group . DIRECTORY_SEPARATOR . '*.blade.php') ?: [] as $file) {
                $components[] = ['group' => $group, 'name' => basename($file, '.blade.php')];
            }
        }

        return $components;
    }

    /**
     * Adds $attributes->twClass([...]) to component attribute bags: merges component classes
     * with caller classes and resolves conflicts (caller wins) via ClassMerger.
     */
    protected function registerClassMerging(): void
    {
        // Fail early with a clear message if class merging is explicitly required without the package installed.
        TailwindClassMerger::shouldUse(config('mavix-ui.merge_classes', 'auto'), TailwindClassMerger::isInstalled());

        ComponentAttributeBag::macro('twClass', function ($classList) {
            /** @var ComponentAttributeBag $this */
            $merged = app(ClassMerger::class)->merge(
                Arr::toCssClasses(Arr::wrap($classList)),
                (string) $this->get('class', '')
            );

            $attributes = $this->getAttributes();

            if ($merged === '') {
                unset($attributes['class']);
            } else {
                $attributes['class'] = $merged;
            }

            return new static($attributes);
        });
    }

    /** Registers redirect()->toast('Saved') and ->toast('Failed', 'danger', title: 'Error'). */
    protected function registerToastMacro(): void
    {
        RedirectResponse::macro('toast', function (string|array $toast, string $type = 'success', ?string $title = null, ?int $duration = null) {
            /** @var RedirectResponse $this */
            Toast::flash($toast, $type, $title, $duration);

            return $this;
        });
    }

    protected function makeClassMerger(Application $app): ClassMerger
    {
        $useTailwind = TailwindClassMerger::shouldUse(
            config('mavix-ui.merge_classes', 'auto'),
            TailwindClassMerger::isInstalled()
        );

        return $useTailwind ? TailwindClassMerger::make($app) : new PassthroughMerger;
    }

    protected function registerDemoRoute(): void
    {
        if (!config('mavix-ui.demo.enabled') || $this->app->routesAreCached()) {
            return;
        }

        Route::middleware(config('mavix-ui.demo.middleware', ['web']))
            ->get(config('mavix-ui.demo.path', 'components-demo'), function () {
                // Keep the demo view written in default syntax and rewrite tags to the configured prefix at render time.
                $source = (string) file_get_contents(view()->getFinder()->find('mavix-ui::demo'));

                return Blade::render(TagPrefixer::rewrite($source, config('mavix-ui.prefix')));
            })
            ->name('mavix-ui.demo');
    }

    protected function registerPublishing(): void
    {
        $this->publishes([
            $this->root('config/mavix-ui.php') => config_path('mavix-ui.php'),
        ], 'mavix-ui-config');

        // Copy components into the application for customization.
        $this->publishes([
            $this->root('resources/components') => resource_path('views/components'),
        ], 'mavix-ui-components');

        $this->publishes([
            $this->root('resources/views') => resource_path('views/vendor/mavix-ui'),
        ], 'mavix-ui-views');

        $this->publishes([
            $this->root('lang') => $this->app->langPath('vendor/mavix-ui'),
        ], 'mavix-ui-lang');

        $this->publishes([
            $this->root('stubs/login.blade.php') => resource_path('views/auth/login.blade.php'),
        ], 'mavix-ui-login');

        // All authentication pages: login, register, forgot-password, reset-password.
        $this->publishes([
            $this->root('stubs/login.blade.php') => resource_path('views/auth/login.blade.php'),
            $this->root('stubs/register.blade.php') => resource_path('views/auth/register.blade.php'),
            $this->root('stubs/forgot-password.blade.php') => resource_path('views/auth/forgot-password.blade.php'),
            $this->root('stubs/reset-password.blade.php') => resource_path('views/auth/reset-password.blade.php'),
        ], 'mavix-ui-auth');

        $this->publishes([
            $this->root('stubs/dashboard.blade.php') => resource_path('views/dashboard.blade.php'),
        ], 'mavix-ui-dashboard');
    }

    protected function root(string $path = ''): string
    {
        return dirname(__DIR__) . ($path === '' ? '' : DIRECTORY_SEPARATOR . $path);
    }
}
