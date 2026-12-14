<?php

use Illuminate\Support\Facades\Route;

// The public reader is a separate Vue SPA (see /frontend). The backend only
// serves the admin panel and the API.
Route::get('/', fn () => redirect(config('app.frontend_url')));

require __DIR__.'/admin.php';
