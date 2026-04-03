<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;

class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('home/index', [
            'title' => 'Welcome to FrankenPHP',
            'message' => 'Native PHP OOP Application',
        ]);
    }

    public function about(Request $request): Response
    {
        return $this->view('home/about', [
            'title' => 'About Us',
        ]);
    }
}
