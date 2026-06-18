<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MysqliDatabase;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $stats = [
            'clients' => (int) MysqliDatabase::fetchValue('SELECT COUNT(*) FROM clients'),
            'vehicles' => (int) MysqliDatabase::fetchValue('SELECT COUNT(*) FROM vehicles'),
            'assignments' => (int) MysqliDatabase::fetchValue('SELECT COUNT(*) FROM vehicle_assignments'),
            'unlinked' => (int) MysqliDatabase::fetchValue(
                'SELECT COUNT(*) FROM vehicles v
                 LEFT JOIN vehicle_assignments va ON va.vehicle_id = v.id
                 WHERE va.id IS NULL'
            ),
        ];

        return $this->success(['stats' => $stats]);
    }
}
