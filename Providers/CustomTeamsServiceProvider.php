<?php

namespace Modules\CustomTeams\Providers;

use Illuminate\Support\ServiceProvider;

define('CUSTOM_TEAMS', 'customteams');

class CustomTeamsServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadRoutesFrom(__DIR__ . '/../Http/routes.php');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'customteams');
        $this->registerHooks();
    }

    public function registerHooks()
    {
        // Add "Teams" link under Manage menu for Admins
        \Eventy::addAction('menu.manage.after_mailboxes', function () {
            if (auth()->check() && auth()->user()->isAdmin()) {
                $active = request()->is('manage/custom-teams*') ? 'class="active"' : '';
                echo '<li ' . $active . '><a href="' . route('customteams.index') . '">' . __('Teams') . '</a></li>';
            }
        });
    }

    public function register()
    {
        //
    }
}
