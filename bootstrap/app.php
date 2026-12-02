<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'forbid.superadmin' => \App\Http\Middleware\ForbidSuperadminTarget::class,
            'approved' => \App\Http\Middleware\EnsureUserApproved::class,
            'tahun.aktif' => \App\Http\Middleware\EnsureTahunAjaranAktif::class,
            'guru.mode' => \App\Http\Middleware\GuruModeMiddleware::class,
            'operator.mode' => \App\Http\Middleware\OperatorModeMiddleware::class,
            'feature' => \App\Http\Middleware\FeatureAccessMiddleware::class,
            'menu.route' => \App\Http\Middleware\MenuRouteAccessMiddleware::class,
            'penugasan' => \App\Http\Middleware\EnsureHasPenugasan::class,
            'jabatan' => \App\Http\Middleware\EnsureHasJabatan::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //

    })->create();
