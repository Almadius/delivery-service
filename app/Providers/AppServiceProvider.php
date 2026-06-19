<?php

namespace App\Providers;

use App\Application\Contracts\AssignmentRepositoryInterface;
use App\Application\Contracts\CourierRepositoryInterface;
use App\Application\Contracts\OrderRepositoryInterface;
use App\Application\Contracts\OrderStatusHistoryRepositoryInterface;
use App\Application\Contracts\TenantRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentAssignmentRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentCourierRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentOrderRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentOrderStatusHistoryRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentTenantRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantRepositoryInterface::class, EloquentTenantRepository::class);
        $this->app->scoped(\App\Application\Services\TenantContext::class);
        $this->app->singleton(OrderRepositoryInterface::class, EloquentOrderRepository::class);
        $this->app->singleton(CourierRepositoryInterface::class, EloquentCourierRepository::class);
        $this->app->singleton(AssignmentRepositoryInterface::class, EloquentAssignmentRepository::class);
        $this->app->singleton(OrderStatusHistoryRepositoryInterface::class, EloquentOrderStatusHistoryRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
