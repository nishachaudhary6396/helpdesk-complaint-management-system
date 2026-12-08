<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Provides $this->authorize() for policy checks (not included by default in Laravel 12).
    use AuthorizesRequests;
}
