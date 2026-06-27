<?php

namespace App\Http\Controllers;


use App\Services\CarEmailService;

abstract class Controller
{
    public function __construct(
        protected CarEmailService $emailService
    ) {}
}
