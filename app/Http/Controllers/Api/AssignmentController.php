<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MysqliDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function unlinked(): JsonResponse
    {
        $vehicles = MysqliDatabase::fetchAll(
            'SELECT v.*
             FROM vehicles v
             LEFT JOIN vehicle_assignments va ON va.vehicle_id = v.id
             WHERE va.id IS NULL
             ORDER BY v.created_at DESC'
        );

        $clients = MysqliDatabase::fetchAll(
            'SELECT id, names, national_id FROM clients ORDER BY names ASC'
        );

        return $this->success([
            'vehicles' => $vehicles,
            'clients' => $clients,
        ]);
    }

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
            $where = 'WHERE va.plate_number LIKE ?
                      OR c.names LIKE ?
                      OR c.national_id LIKE ?
                      OR v.chassis_number LIKE ?
                      OR v.model_name LIKE ?';
            $like = '%' . $search . '%';
            $types = 'sssss';
            $params = [$like, $like, $like, $like, $like];
        }

        $total = (int) MysqliDatabase::fetchValue(
            "SELECT COUNT(*)
             FROM vehicle_assignments va
             JOIN clients c ON c.id = va.client_id
             JOIN vehicles v ON v.id = va.vehicle_id
             {$where}",
            $types,
            $params
        );

        $records = MysqliDatabase::fetchAll(
            "SELECT
                va.id AS assignment_id,
                va.plate_number,
                va.assigned_at,
                c.id AS client_id,
                c.names AS client_names,
                c.national_id AS client_national_id,
                c.telephone AS client_telephone,
                c.address AS client_address,
                v.id AS vehicle_id,
                v.chassis_number,
                v.manufacturer,
                v.manufacture_year,
                v.price,
                v.model_name
             FROM vehicle_assignments va
             JOIN clients c ON c.id = va.client_id
             JOIN vehicles v ON v.id = va.vehicle_id
             {$where}
             ORDER BY va.assigned_at DESC
             LIMIT ? OFFSET ?",
            $types . 'ii',
            array_merge($params, [$perPage, $offset])
        );

        return $this->success([
            'records' => $records,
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
        $vehicleId = (int) $request->input('vehicle_id', 0);
        $clientId = (int) $request->input('client_id', 0);
        $plate = strtoupper(trim((string) $request->input('plate_number', '')));

        if ($vehicleId <= 0 || $clientId <= 0 || $plate === '') {
            return $this->error('vehicle_id, client_id, and plate_number are required.', 422);
        }

        $vehicleExists = MysqliDatabase::fetchValue(
            'SELECT id FROM vehicles WHERE id = ?',
            'i',
            [$vehicleId]
        );

        if (! $vehicleExists) {
            return $this->error('Vehicle not found.', 404);
        }

        $clientExists = MysqliDatabase::fetchValue(
            'SELECT id FROM clients WHERE id = ?',
            'i',
            [$clientId]
        );

        if (! $clientExists) {
            return $this->error('Client not found.', 404);
        }

        try {
            $assignmentId = MysqliDatabase::insert(
                'INSERT INTO vehicle_assignments (vehicle_id, client_id, plate_number)
                 VALUES (?, ?, ?)',
                'iis',
                [$vehicleId, $clientId, $plate]
            );
        } catch (\mysqli_sql_exception $e) {
            if (MysqliDatabase::isDuplicateKey(MysqliDatabase::connection())) {
                return $this->error('Plate number already in use or this vehicle-client pair is already linked.', 409);
            }

            throw $e;
        }

        $record = MysqliDatabase::fetchOne(
            'SELECT va.id AS assignment_id, va.plate_number, va.assigned_at,
                    c.names AS client_names, v.chassis_number, v.model_name
             FROM vehicle_assignments va
             JOIN clients c ON c.id = va.client_id
             JOIN vehicles v ON v.id = va.vehicle_id
             WHERE va.id = ?',
            'i',
            [$assignmentId]
        );

        return $this->success(['record' => $record], 'Vehicle linked to client successfully.', 201);
    }
}
