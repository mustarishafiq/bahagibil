<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Person;
use App\Oops;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function isHost(Request $request, Bill $bill): bool
    {
        return hash_equals($bill->host_key, hash('sha256', (string) $request->header('X-Key')));
    }

    protected function hostOnly(Request $request, Bill $bill): void
    {
        $this->isHost($request, $bill) || throw new Oops('not_allowed', 403);
    }

    protected function me(Request $request, Bill $bill): ?Person
    {
        return $this->isHost($request, $bill)
            ? $bill->people()->where('is_payer', true)->first()
            : $bill->people()->where('person_key', hash('sha256', (string) $request->header('X-Key')))->first();
    }

    protected function page(Request $request, Bill $bill, array $more = []): JsonResponse
    {
        return response()->json([...$bill->toPage($this->isHost($request, $bill), $this->me($request, $bill)?->id), ...$more]);
    }
}
