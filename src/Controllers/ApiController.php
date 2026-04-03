<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;

class ApiController extends Controller
{
    public function users(Request $request): Response
    {
        $users = User::all();

        return $this->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    public function user(Request $request): Response
    {
        $id = (int) $request->getParam('id');
        $user = User::find($id);

        if ($user === null) {
            return $this->json([
                'success' => false,
                'error' => 'User not found',
            ], 404);
        }

        return $this->json([
            'success' => true,
            'data' => $user,
        ]);
    }

    public function createUser(Request $request): Response
    {
        $data = $request->getJson();

        if (empty($data['name']) || empty($data['email'])) {
            return $this->json([
                'success' => false,
                'error' => 'Name and email are required',
            ], 400);
        }

        $user = User::create($data);

        return $this->json([
            'success' => true,
            'data' => $user,
        ], 201);
    }
}
