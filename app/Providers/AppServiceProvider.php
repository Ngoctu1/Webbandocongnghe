<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::before(function (User $user, string $ability) {
            if (str_contains($ability, '.')) {
                return $user->hasPermission($ability) ? true : null;
            }

            return null;
        });

        View::composer(['layouts.shop', 'layouts.account'], function ($view) {
            $cartCount = 0;
            $menuCategories = collect();

            if (Schema::hasTable('categories')) {
                $menuCategories = Category::whereNull('parent_id')
                    ->with('children')
                    ->orderBy('sort_order')
                    ->get();
            }

            if (auth()->check() && auth()->user()->hasRole('customer')) {
                $cartCount = app(CartService::class)->count(auth()->user());
            }

            $view->with('cartCount', $cartCount);
            $view->with('menuCategories', $menuCategories);
        });
    }
}
