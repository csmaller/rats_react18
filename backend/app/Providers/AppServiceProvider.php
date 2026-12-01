<?php

namespace App\Providers;

use App\Models\ContactMessage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('admin.layout', function ($view): void {
            $unread = 0;
            if (Schema::hasTable('contact_messages')) {
                $unread = ContactMessage::query()->whereNull('read_at')->count();
            }

            $view->with('unreadMessages', $unread);
        });
    }
}
