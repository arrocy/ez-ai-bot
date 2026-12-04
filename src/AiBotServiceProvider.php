<?php

namespace Arrocy\AiBot;

use Illuminate\Support\ServiceProvider;

class AiBotServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai-bot.php', 'ai-bot');
    }

    public function boot(): void
    {
        $this->loadJsonTranslationsFrom(__DIR__.'/../lang');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'ai-bot');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->injectSidebarMenu();
        $this->registerDashboardCard();
    }

    protected function injectSidebarMenu(): void
    {
        $items = config('menu.sidebar.workspace.items');

        if (isset($items)) {
            $items[] = ['label' => 'Ai Bots', 'icon' => 'fa-brands fa-openai', 'route' => 'ai-bot.index'];
            config(['menu.sidebar.workspace.items' => $items]);
        }
    }

    protected function registerDashboardCard(): void
    {
        $cards = config('dashboard.cards', []);
        $cards[] = 'ai-bot::dashboard-card';

        config(['dashboard.cards' => $cards]);
    }
}