<?php

use App\Http\Controllers\DodoWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/dodo/webhook', [DodoWebhookController::class, 'handle']);
