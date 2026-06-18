<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MysqliDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = $this->page();
        $perPage = $this->perPage();
        $search = trim($request->query('search', ''));
        $offset = ($page - 1) * $perPage;

        $where = '';
        $types = '';
        $params = [];

        if ($search !== '') {
            $where = 'WHERE chassis_number LIKE ? OR manufacturer LIKE ? OR model_name LIKE ?';
            $like = '%' . $search . '%';
            $types = 'sss';
            $params = [$like, $like, $like];
        }

        $total = (int) MysqliDatabase::fetchValue(
            "SELECT COUNT(*) FROM vehicles {$where}",
            $types,
            $params
        );

        $vehicles = MysqliDatabase::fetchAll(
            "SELECT id, chassis_number, manufacturer, manufacture_year, price, model_name, created_at
             FROM vehicles {$where}
             ORDER BY created_at DESC
             LIMIT ? OFFSET ?",
            $types . 'ii',
            array_merge($params, [$perPage, $offset])
        );

        return $this->success([
            'vehicles' => $vehicles,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => (int) ceil($total / max($perPage, 1)),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'chassis_number' => ['required', 'string', 'max:50'],
                'manufacturer' => ['required', 'string', 'max:100'],
                'manufacture_year' => ['required', 'integer'],
                'price' => ['required', 'numeric'],
                'model_name' => ['required', 'string', 'max:100'],
            ]);
        } catch (ValidationException $e) {
            return $this->error($e->validator->errors()->first(), 422);
        }

        $year = (int) $data['manufacture_year'];
        $currentYear = (int) date('Y');

        if ($year < 1900 || $year > $currentYear + 1) {
            return $this->error('Manufacture year is not valid.', 422);
        }

        $price = (float) $data['price'];

        if ($price <= 0) {
            return $this->error('Price must be greater than zero.', 422);
        }

        $chassis = strtoupper(trim($data['chassis_number']));
        $manufacturer = trim($data['manufacturer']);
        $modelName = trim($data['model_name']);

        try {
            $vehicleId = MysqliDatabase::insert(
                'INSERT INTO vehicles (chassis_number, manufacturer, manufacture_year, price, model_name)
                 VALUES (?, ?, ?, ?, ?)',
                'ssids',
                [$chassis, $manufacturer, $year, $price, $modelName]
            );
        } catch (\mysqli_sql_exception $e) {
            if (MysqliDatabase::isDuplicateKey(MysqliDatabase::connection())) {
                return $this->error('A vehicle with this chassis number already exists.', 409);
            }

            throw $e;
        }

        $vehicle = MysqliDatabase::fetchOne(
            'SELECT * FROM vehicles WHERE id = ?',
            'i',
            [$vehicleId]
        );

        return $this->success(['vehicle' => $vehicle], 'Vehicle registered successfully.', 201);
    }
}
