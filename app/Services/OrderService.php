<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Str;

class OrderService
{
    public function generateOrderNumber(): string
    {
        do {
            $number = strtoupper(Str::random(3)) . '-' . random_int(100000, 999999);
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    public function generateQrCode(): string
    {
        return (string) Str::uuid();
    }
}
