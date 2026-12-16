<?php

namespace Platform\Servicepoint;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Livewire;
use Platform\Core\PlatformCore;
use Platform\Core\Routing\ModuleRouter;
use Platform\Crm\Events\CommsInboundReceived;
use Platform\Crm\Events\CommsWhatsAppInboundReceived;
use Platform\Servicepoint\Listeners\HandleCommsInbound;
use Platform\Servicepoint\Listeners\HandleWhatsAppInbound;

// Optional: Models und Policies absichern
use Platform\Servicepoint\Models\ServicepointTicket;
use Platform\Servicepoint\Models\ServicepointBoard;
use Platform\Servicepoint\Policies\ServicepointTicketPolicy;
use Platform\Servicepoint\Policies\ServicepointBoardPolicy;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Platform\Servicepoint\Contracts\ErrorTrackerContract;
use Platform\Servicepoint\Services\ErrorTrackingService;
use Platform\Notifications\NotificationTypeRegistry;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ServicepointServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Muss vor boot() geladen sein, da registerModule() die Werte liest
        $this->mergeConfigFrom(__DIR__.'/../config/servicepoint.php', 'servicepoint');

        // Error Tracking Service registrieren
        $this->app->singleton('servicepoint.error-tracker', ErrorTrackingService::class);
        $this->app->singleton(ErrorTrackerContract::class, ErrorTrackingService::class);

        // Commands registrieren
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Platform\Servicepoint\Console\Commands\CheckTicketEscalationsCommand::class,
                \Platform\Servicepoint\Console\Commands\BuildBoardSnapshotsCommand::class,
            ]);

            // Scheduler: nightly Board-Snapshots
            $this->app->afterResolving(\Illuminate\Console\Scheduling\Schedule::class, function (\Illuminate\Console\Scheduling\Schedule $schedule) {
                $schedule->command('servicepoint:build-board-snapshots --trigger=cron')
                    ->dailyAt('03:15')
                    ->withoutOverlapping()
                    ->runInBackground()
                    ->appendOutputTo(storage_path('logs/servicepoint-snapshots.log'));
            });
        }
    }

    public function boot(): void
    {
        // Morph-Map für Extra-Fields (damit core.extra_fields.PUT die Entity findet)
        Relation::morphMap([
            'servicepoint_ticket' => \Platform\Servicepoint\Models\ServicepointTicket::class,
            'servicepoint_board' => \Platform\Servicepoint\Models\ServicepointBoard::class,
        ]);

        // EntityLinkProvider registrieren (loose Kopplung mit Organization-Modul)
        try {
            resolve(\Platform\Organization\Services\EntityLinkRegistry::class)
                ->register(new \Platform\Servicepoint\Organization\ServicepointEntityLinkProvider());
        } catch (\Throwable $e) {
            // Organization-Modul nicht geladen
        }

        // PersonActivityProvider registrieren (Dashboard Person-Metriken)
        try {
            resolve(\Platform\Organization\Services\PersonActivityRegistry::class)
                ->register(new \Platform\Servicepoint\Organization\ServicepointPersonActivityProvider());
        } catch (\Throwable $e) {
            // Organization-Modul nicht geladen
        }

        // Modul-Registrierung nur, wenn Config & Tabelle vorhanden
        if (
            Schema::hasTable('modules')
        ) {
            PlatformCore::registerModule([
                'key'        => 'servicepoint',
                'title'      => 'Servicepoint',
                'group'      => 'tools',
                'routing'    => config('servicepoint.routing'),
                'guard'      => config('servicepoint.guard'),
                'navigation' => config('servicepoint.navigation'),
                'sidebar'    => config('servicepoint.sidebar'),
                'billables'  => config('servicepoint.billables'),
            ]);
        }

        // Routen nur laden, wenn das Modul registriert wurde
        if (PlatformCore::getModule('servicepoint')) {
            ModuleRouter::group('servicepoint', function () {
                $this->loadRoutesFrom(__DIR__.'/../routes/guest.php');
            }, requireAuth: false);

            ModuleRouter::group('servicepoint', function () {
                $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
            });

            // API-Routen registrieren
            ModuleRouter::apiGroup('servicepoint', function () {
                $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
            });
        }

        // Config veröffentlichen & zusammenführen
        $this->publishes([
            __DIR__.'/../config/servicepoint.php' => config_path('servicepoint.php'),
        ], 'config');


        // Migrations, Views, Livewire-Komponenten
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'servicepoint');
        $this->registerLivewireComponents();

        // Policies nur registrieren, wenn Klassen vorhanden sind
        if (class_exists(ServicepointTicket::class) && class_exists(ServicepointTicketPolicy::class)) {
            Gate::policy(ServicepointTicket::class, ServicepointTicketPolicy::class);
        }

        if (class_exists(ServicepointBoard::class) && class_exists(ServicepointBoardPolicy::class)) {
            Gate::policy(ServicepointBoard::class, ServicepointBoardPolicy::class);
        }

        // Inbound-Listener registrieren (Ticket-Erstellung bei E-Mail-/WhatsApp-Eingang)
        Event::listen(CommsInboundReceived::class, HandleCommsInbound::class);
        Event::listen(CommsWhatsAppInboundReceived::class, HandleWhatsAppInbound::class);

        // Observer registrieren
        ServicepointTicket::observe(\Platform\Servicepoint\Observers\ServicepointTicketObserver::class);

        // Notification-Typen registrieren (loose - für User-Preferences)
        $this->registerNotificationTypes();

        // Tools registrieren (loose gekoppelt - für AI/Chat)
        $this->registerTools();

        // Error Reporter Registration
        try {
            resolve(\Platform\Core\Services\ErrorReporterRegistry::class)
                ->register('servicepoint', 'Platform\\Servicepoint');
        } catch (\Throwable $e) {}

        // Error Tracking in Exception Handler integrieren
        $this->registerErrorTracking();
    }
    
    protected function registerNotificationTypes(): void
    {
        NotificationTypeRegistry::register('servicepoint.ticket.created', [
            'label'            => 'Neues Ticket',
            'description'      => 'Wenn ein neues Ticket erstellt wird',
            'group'            => 'servicepoint',
            'default_channels' => ['database', 'pushover'],
        ]);

        NotificationTypeRegistry::register('servicepoint.ticket.assigned', [
            'label'            => 'Ticket zugewiesen',
            'description'      => 'Wenn dir ein Ticket zugewiesen wird',
            'group'            => 'servicepoint',
            'default_channels' => ['database', 'pushover'],
        ]);

        NotificationTypeRegistry::register('servicepoint.ticket.escalated', [
            'label'            => 'Ticket eskaliert',
            'description'      => 'Wenn ein Ticket eskaliert wird',
            'group'            => 'servicepoint',
            'default_channels' => ['database', 'pushover'],
        ]);
    }

    /**
     * Registriert Servicepoint-Tools für die AI/Chat-Funktionalität
     * 
     * HINWEIS: Tools werden auch automatisch via Auto-Discovery gefunden,
     * aber manuelle Registrierung stellt sicher, dass sie verfügbar sind.
     */
    protected function registerTools(): void
    {
        try {
            $registry = resolve(\Platform\Core\Tools\ToolRegistry::class);
            
            // Overview-Tool
            $registry->register(new \Platform\Servicepoint\Tools\ServicepointOverviewTool());
            
            // Board-Tools
            $registry->register(new \Platform\Servicepoint\Tools\CreateBoardTool());
            $registry->register(new \Platform\Servicepoint\Tools\ListBoardsTool());
            $registry->register(new \Platform\Servicepoint\Tools\GetBoardTool());
            $registry->register(new \Platform\Servicepoint\Tools\UpdateBoardTool());
            $registry->register(new \Platform\Servicepoint\Tools\DeleteBoardTool());
            
            // Board-Slot-Tools
            $registry->register(new \Platform\Servicepoint\Tools\ListBoardSlotsTool());
            $registry->register(new \Platform\Servicepoint\Tools\GetBoardSlotTool());
            $registry->register(new \Platform\Servicepoint\Tools\CreateBoardSlotTool());
            $registry->register(new \Platform\Servicepoint\Tools\UpdateBoardSlotTool());
            $registry->register(new \Platform\Servicepoint\Tools\DeleteBoardSlotTool());

            // Ticket-Tools
            $registry->register(new \Platform\Servicepoint\Tools\CreateTicketTool());
            $registry->register(new \Platform\Servicepoint\Tools\ListTicketsTool());
            $registry->register(new \Platform\Servicepoint\Tools\GetTicketTool());
            $registry->register(new \Platform\Servicepoint\Tools\UpdateTicketTool());
            $registry->register(new \Platform\Servicepoint\Tools\DeleteTicketTool());
            $registry->register(new \Platform\Servicepoint\Tools\TicketDodTool());

            // Ticket Bulk-Tools
            $registry->register(new \Platform\Servicepoint\Tools\BulkCreateTicketsTool());
            $registry->register(new \Platform\Servicepoint\Tools\BulkUpdateTicketsTool());
            $registry->register(new \Platform\Servicepoint\Tools\BulkDeleteTicketsTool());

            // GitHub-Tools
            $registry->register(new \Platform\Servicepoint\Tools\ListGithubRepositoriesTool());
            $registry->register(new \Platform\Servicepoint\Tools\LinkTicketGithubRepositoryTool());
            $registry->register(new \Platform\Servicepoint\Tools\UnlinkTicketGithubRepositoryTool());
            $registry->register(new \Platform\Servicepoint\Tools\BulkLinkTicketGithubRepositoriesTool());

            // Kombi-Tool (Ticket + DODs + Repos in einem Call)
            $registry->register(new \Platform\Servicepoint\Tools\CreateTicketWithRelationsTool());

            // Board-Snapshots (Health-Pipeline)
            $registry->register(new \Platform\Servicepoint\Tools\GetBoardSnapshotTool());
            $registry->register(new \Platform\Servicepoint\Tools\GetBoardSnapshotTrendTool());
            $registry->register(new \Platform\Servicepoint\Tools\ListBoardSnapshotsSummaryTool());
        } catch (\Throwable $e) {
            // Silent fail - ToolRegistry möglicherweise nicht verfügbar
            \Log::warning('Servicepoint: Tool-Registrierung fehlgeschlagen', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Registriert Error Tracking im Exception Handler
     *
     * Sobald das Servicepoint-Modul installiert ist, werden Exceptions
     * automatisch erfasst (sofern Error Tracking für ein Board aktiviert ist).
     */
    protected function registerErrorTracking(): void
    {
        try {
            $handler = $this->app->make(ExceptionHandler::class);

            // Laravel 8+ hat reportable() Methode
            if (method_exists($handler, 'reportable')) {
                $handler->reportable(function (\Throwable $e) {
                    $this->captureException($e);
                });
            }
        } catch (\Throwable $e) {
            // Silent fail - Exception Handler möglicherweise nicht verfügbar
            \Log::debug('Servicepoint: Error Tracking Registrierung übersprungen', [
                'reason' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Erfasst eine Exception über den Error Tracking Service
     */
    protected function captureException(\Throwable $e): void
    {
        try {
            // Error Tracker Service holen
            if (!$this->app->bound('servicepoint.error-tracker')) {
                return;
            }

            $tracker = $this->app->make('servicepoint.error-tracker');

            // HTTP Status Code ermitteln
            $httpCode = null;
            if ($e instanceof HttpExceptionInterface) {
                $httpCode = $e->getStatusCode();
            } elseif (method_exists($e, 'getStatusCode')) {
                $httpCode = $e->getStatusCode();
            }

            // Prüfen ob Console-Errors erfasst werden sollen
            $isConsole = $this->app->runningInConsole() && !$this->app->runningUnitTests();

            // Exception erfassen (Console-Flag wird an Service übergeben)
            $tracker->capture($e, [
                'http_code' => $httpCode,
                'is_console' => $isConsole,
            ]);
        } catch (\Throwable $captureError) {
            // Fehler beim Erfassen dürfen die App nicht beeinträchtigen
            \Log::debug('Servicepoint: Exception konnte nicht erfasst werden', [
                'error' => $captureError->getMessage(),
            ]);
        }
    }

    protected function registerLivewireComponents(): void
    {
        $basePath = __DIR__ . '/Livewire';
        $baseNamespace = 'Platform\\Servicepoint\\Livewire';
        $prefix = 'servicepoint';

        if (!is_dir($basePath)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basePath)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relativePath = str_replace($basePath . DIRECTORY_SEPARATOR, '', $file->getPathname());
            $classPath = str_replace(['/', '.php'], ['\\', ''], $relativePath);
            $class = $baseNamespace . '\\' . $classPath;

            // Versuche die Klasse zu prüfen, mit Fehlerbehandlung für Autoloader-Probleme
            try {
                if (!class_exists($class)) {
                    continue;
                }
            } catch (\Throwable $e) {
                // Wenn beim Laden ein Fehler auftritt (z.B. fehlende Datei), überspringe diese Datei
                \Log::warning('Servicepoint: Konnte Livewire-Komponente nicht laden', [
                    'class' => $class,
                    'file' => $file->getPathname(),
                    'error' => $e->getMessage(),
                ]);
                continue;
            }

            // servicepoint.ticket.index aus servicepoint + ticket/index.php
            $aliasPath = str_replace(['\\', '/'], '.', Str::kebab(str_replace('.php', '', $relativePath)));
            $alias = $prefix . '.' . $aliasPath;

            Livewire::component($alias, $class);
        }
    }
}