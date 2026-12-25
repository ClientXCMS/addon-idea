<?php

use App\Addons\Idea\IdeaServiceProvider;
use App\Extensions\ExtensionManager;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Schema;

trait LoadsIdea
{
    use RefreshDatabase;

    // Loaded before the database is refreshed, so that the tables of the addon are migrated with the others.
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        ExtensionManager::writeExtensionJson([
            'addons' => [[
                'uuid' => 'idea',
                'version' => '1.0',
                'type' => 'addon',
                'installed' => true,
                'enabled' => true,
                'api' => ['providers' => [['provider' => IdeaServiceProvider::class]]],
            ]],
        ]);
        $app['extension']->autoload($app);
        $app['router']->getRoutes()->refreshNameLookups();
        $app['router']->getRoutes()->refreshActionLookups();
        $app->afterResolving('migrator', fn ($migrator) => $migrator->path(addon_path('idea', 'database/migrations')));

        return $app;
    }

    // An earlier class of the same run may have refreshed the database without the tables of the addon: migrate again.
    protected function beforeRefreshingDatabase(): void
    {
        RefreshDatabaseState::$migrated = RefreshDatabaseState::$migrated && Schema::hasTable('addon_idea_posts');
    }

    protected function setUpLoadsIdea(): void
    {
        $this->assertArrayHasKey(IdeaServiceProvider::class, app()->getLoadedProviders());
        $this->assertTrue(Schema::hasTable('addon_idea_posts'));
    }
}
