<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MysqliDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function signup(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'names' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150'],
                'phone' => ['required', 'string', 'max:20'],
                'national_id' => ['required', 'string', 'max:20'],
                'password' => ['required', 'string', 'min:6'],
            ]);
        } catch (ValidationException $e) {
            return $this->error($e->validator->errors()->first(), 422);
        }

        $names = trim($data['names']);
        $email = strtolower(trim($data['email']));
        $phone = trim($data['phone']);
        $nationalId = trim($data['national_id']);
        $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);

        try {
            $adminId = MysqliDatabase::insert(
                'INSERT INTO admins (names, email, phone, national_id, password_hash)
                 VALUES (?, ?, ?, ?, ?)',
                'sssss',
                [$names, $email, $phone, $nationalId, $passwordHash]
            );
        } catch (\mysqli_sql_exception $e) {
            if (MysqliDatabase::isDuplicateKey(MysqliDatabase::connection())) {
                return $this->error('Email or National ID already registered.', 422);
            }

            throw $e;
        }

        return $this->success([
            'admin' => [
                'id' => $adminId,
                'names' => $names,
                'email' => $email,
                'phone' => $phone,
                'national_id' => $nationalId,
            ],
        ], 'Admin account created successfully.', 201);
    }

    public function login(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);
        } catch (ValidationException $e) {
            return $this->error($e->validator->errors()->first(), 422);
        }

        $email = strtolower(trim($data['email']));

        $admin = MysqliDatabase::fetchOne(
            'SELECT id, names, email, phone, national_id, password_hash
             FROM admins WHERE email = ? LIMIT 1',
            's',
            [$email]
        );

        if (! $admin || ! password_verify($data['password'], $admin['password_hash'])) {
            return $this->error('Invalid email or password.', 422);
        }

        MysqliDatabase::execute(
            'DELETE FROM admin_tokens WHERE admin_id = ? AND expires_at < NOW()',
            'i',
            [(int) $admin['id']]
        );

        $token = bin2hex(random_bytes(32));
        $ttl = (int) config('vts.token_ttl_hours', 24);
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$ttl} hours"));

        MysqliDatabase::insert(
            'INSERT INTO admin_tokens (admin_id, token, expires_at) VALUES (?, ?, ?)',
            'iss',
            [(int) $admin['id'], $token, $expiresAt]
        );

        return $this->success([
            'token' => $token,
            'admin' => [
                'id' => (int) $admin['id'],
                'names' => $admin['names'],
                'email' => $admin['email'],
                'phone' => $admin['phone'],
                'national_id' => $admin['national_id'],
            ],
            'expires_at' => $expiresAt,
        ], 'Login successful.');
    }

    public function logout(Request $request): JsonResponse
    {
        $header = $request->header('Authorization', '');

        if (preg_match('/Bearer\s+(\S+)/i', $header, $matches)) {
            MysqliDatabase::execute(
                'DELETE FROM admin_tokens WHERE token = ?',
                's',
                [$matches[1]]
            );
        }

        return $this->success([], 'Logged out successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('admin');

        return $this->success([
            'admin' => [
                'id' => (int) $admin->id,
                'names' => $admin->names,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'national_id' => $admin->national_id,
            ],
        ]);
    }
}
