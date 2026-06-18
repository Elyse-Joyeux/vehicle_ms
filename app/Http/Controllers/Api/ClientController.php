<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MysqliDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ClientController extends Controller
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
            $where = 'WHERE names LIKE ? OR national_id LIKE ? OR telephone LIKE ?';
            $like = '%' . $search . '%';
            $types = 'sss';
            $params = [$like, $like, $like];
        }

        $total = (int) MysqliDatabase::fetchValue(
            "SELECT COUNT(*) FROM clients {$where}",
            $types,
            $params
        );

        $clients = MysqliDatabase::fetchAll(
            "SELECT id, names, national_id, telephone, address, created_at, updated_at
             FROM clients {$where}
             ORDER BY created_at DESC
             LIMIT ? OFFSET ?",
            $types . 'ii',
            array_merge($params, [$perPage, $offset])
        );

        return $this->success([
            'clients' => $clients,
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
                'names' => ['required', 'string', 'max:150'],
                'national_id' => ['required', 'string', 'max:20'],
                'telephone' => ['required', 'string', 'max:20'],
                'address' => ['required', 'string'],
            ]);
        } catch (ValidationException $e) {
            return $this->error($e->validator->errors()->first(), 422);
        }

        $names = trim($data['names']);
        $nationalId = trim($data['national_id']);
        $telephone = trim($data['telephone']);
        $address = trim($data['address']);

        try {
            $clientId = MysqliDatabase::insert(
                'INSERT INTO clients (names, national_id, telephone, address)
                 VALUES (?, ?, ?, ?)',
                'ssss',
                [$names, $nationalId, $telephone, $address]
            );
        } catch (\mysqli_sql_exception $e) {
            if (MysqliDatabase::isDuplicateKey(MysqliDatabase::connection())) {
                return $this->error('A client with this National ID already exists.', 409);
            }

            throw $e;
        }

        $client = MysqliDatabase::fetchOne(
            'SELECT * FROM clients WHERE id = ?',
            'i',
            [$clientId]
        );

        return $this->success(['client' => $client], 'Client registered successfully.', 201);
    }
}
