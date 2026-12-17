<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class SupabaseRest
{
    public function configured(): bool
    {
        return (bool) config('services.supabase.url') && (bool) config('services.supabase.service_role_key');
    }

    public function list(string $table): array
    {
        return $this->request('get', "/rest/v1/{$table}", [
            'select' => '*',
            'order' => 'created_at.desc',
        ]);
    }

    public function find(string $table, int|string $id): ?array
    {
        $rows = $this->request('get', "/rest/v1/{$table}", [
            'select' => '*',
            'id' => 'eq.'.$id,
            'limit' => 1,
        ]);

        return $rows[0] ?? null;
    }

    public function create(string $table, array $values): array
    {
        $rows = $this->request('post', "/rest/v1/{$table}", $values, [
            'Prefer' => 'return=representation',
        ]);

        return $rows[0] ?? $values;
    }

    public function update(string $table, int|string $id, array $values): array
    {
        $rows = $this->request('patch', "/rest/v1/{$table}", $values, [
            'Prefer' => 'return=representation',
        ], [
            'id' => 'eq.'.$id,
        ]);

        return $rows[0] ?? $values;
    }

    public function delete(string $table, int|string $id): void
    {
        $this->request('delete', "/rest/v1/{$table}", null, [], [
            'id' => 'eq.'.$id,
        ]);
    }

    private function request(
        string $method,
        string $path,
        ?array $body = null,
        array $headers = [],
        array $query = [],
    ): array {
        if (! $this->configured()) {
            throw new RuntimeException('Supabase REST API is not configured.');
        }

        $response = Http::acceptJson()
            ->withHeaders(array_merge([
                'apikey' => (string) config('services.supabase.service_role_key'),
                'Authorization' => 'Bearer '.config('services.supabase.service_role_key'),
            ], $headers))
            ->withQueryParameters($query)
            ->{$method}(rtrim((string) config('services.supabase.url'), '/').$path, $body);

        if ($response->failed()) {
            $details = $response->json();
            $code = is_array($details) ? ($details['code'] ?? null) : null;
            $message = is_array($details)
                ? ($details['message'] ?? $details['error_description'] ?? $details['error'] ?? 'Unknown Supabase error')
                : 'Unknown Supabase error';
            $suffix = $code ? ' ('.$code.')' : '';

            throw new RuntimeException(
                'Supabase request failed (HTTP '.$response->status().'): '.$message.$suffix,
            );
        }

        return $response->json() ?? [];
    }
}
