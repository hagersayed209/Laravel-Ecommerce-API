<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class BasePaymentService
{
    protected string $baseUrl = '';

    protected function request($method, $url, $data = [])
    {
        $response = Http::timeout(30)
            ->send($method, $this->baseUrl . $url, [
                'json' => $data
            ]);

        return $response->json();
    }
}