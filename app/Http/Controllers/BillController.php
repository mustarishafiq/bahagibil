<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Money;
use App\Oops;
use App\Picture;
use App\Reading\Reading;
use App\Reading\ReadingFailed;
use App\Reading\ReceiptReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillController extends Controller
{
    /** Starts a bill from a photo, from the sample, or empty to type in. */
    public function store(Request $request, ReceiptReader $reader): JsonResponse
    {
        $request->validate(['photo' => 'nullable|file|max:10240']);
        Bill::where('expires_at', '<', now())->limit(50)->get()->each->delete();

        $photo = null;
        $answer = null;
        $problem = null;
        if ($request->boolean('sample')) {
            $photo = 'pictures/'.Str::random(32).'.jpg';
            Storage::put($photo, (string) file_get_contents(base_path('sample/receipt.jpg')));
            $answer = json_decode((string) file_get_contents(base_path('sample/answer.json')), true);
        } elseif ($request->hasFile('photo')) {
            $photo = Picture::store($request->file('photo'), 2000);
            try {
                $this->countRead();
                $answer = $reader->read(Storage::path($photo));
            } catch (ReadingFailed $e) {
                // The photo is kept, so the bill can still be typed in from it.
                report($e);
                $problem = 'not_read';
            }
        }
        $reading = Reading::from($answer ?? []);
        if ($answer !== null && $reading['items'] === []) {
            $problem = 'no_items';
        }

        $key = Str::random(40);
        $bill = DB::transaction(function () use ($reading, $photo, $key) {
            $bill = Bill::create([
                ...$reading['bill'], 'photo' => $photo, 'token' => Str::random(22),
                'host_key' => hash('sha256', $key), 'expires_at' => now()->addDays(config('bahagibil.keep_days')),
            ]);
            foreach ([...$reading['items'], ...$reading['charges']] as $position => $line) {
                $bill->lines()->create([...$line, 'position' => $position]);
            }

            return $bill;
        });

        return response()->json(['token' => $bill->token, 'key' => $key, 'problem' => $problem], 201);
    }

    private function countRead(): void
    {
        $counter = 'reads-'.now()->toDateString();
        Cache::add($counter, 0, now()->addDays(2));
        if (Cache::increment($counter) > config('bahagibil.reads_per_day')) {
            throw new ReadingFailed('READS_PER_DAY is used up');
        }
    }

    public function show(Request $request, Bill $bill): JsonResponse|Response
    {
        if (! $bill->open && ! $this->isHost($request, $bill)) {
            throw new Oops('not_ready', 409);
        }

        // Pages ask every two seconds. Most of the time nothing has changed.
        return (int) $request->query('version') === $bill->version ? response()->noContent() : $this->page($request, $bill);
    }

    public function update(Request $request, Bill $bill): JsonResponse
    {
        $this->hostOnly($request, $bill);
        $data = $request->validate([
            'merchant' => 'present|nullable|string|max:60',
            'payer' => 'required|string|max:30',
            'payNote' => 'present|nullable|string|max:200',
            'items' => 'required|array|min:1|max:100',
            'charges' => 'present|array|max:20',
            '*.*.id' => 'nullable|integer',
            'items.*.name' => 'required|string|max:80',
            'items.*.quantity' => 'required|integer|min:1|max:99',
            'items.*.amount' => 'required|string|max:12',
            'charges.*.name' => 'required|string|max:80',
            'charges.*.amount' => 'required|string|max:12',
        ]);
        $money = function (string $amount, int $least) use ($bill): int {
            $minor = Money::toMinor($amount, $bill->currency);

            return $minor !== null && $minor >= $least && $minor <= 100_000_000 ? $minor : throw new Oops('bad_amount');
        };

        DB::transaction(function () use ($bill, $data, $money) {
            $bill->touchFirst();
            $kept = [];
            $position = 0;
            foreach (['items', 'charges'] as $kind) {
                foreach ($data[$kind] as $row) {
                    $line = [
                        'name' => $row['name'], 'position' => $position++, 'is_charge' => $kind === 'charges',
                        'quantity' => $row['quantity'] ?? 1, 'amount' => $money($row['amount'], $kind === 'items' ? 0 : -100_000_000),
                    ];
                    // A line that keeps its id keeps the people who picked it.
                    $old = isset($row['id']) ? $bill->lines()->where('is_charge', $kind === 'charges')->find($row['id']) : null;
                    $old ? $old->update($line) : $old = $bill->lines()->create($line);
                    $kept[] = $old->id;
                }
            }
            $bill->lines()->whereNotIn('id', $kept)->delete();
            if ($bill->lines()->sum('amount') < 0) {
                throw new Oops('bad_amount');
            }

            $payer = $bill->people()->firstOrNew(['is_payer' => true]);
            if ($bill->people()->whereKeyNot($payer->id ?? 0)->get()->contains(fn ($p) => Str::lower($p->name) === Str::lower($data['payer']))) {
                throw new Oops('name_taken');
            }
            $payer->fill(['name' => $data['payer']])->save();
            $bill->update(['merchant' => $data['merchant'] ?? '', 'pay_note' => $data['payNote'] ?? '', 'open' => true]);
        });

        return $this->page($request, $bill);
    }

    public function destroy(Request $request, Bill $bill): Response
    {
        $this->hostOnly($request, $bill);
        $bill->delete();

        return response()->noContent();
    }

    public function storeQr(Request $request, Bill $bill): JsonResponse
    {
        $this->hostOnly($request, $bill);
        $request->validate(['photo' => 'required|file|max:10240']);

        return $this->replaceQr($request, $bill, Picture::store($request->file('photo'), 1400));
    }

    public function destroyQr(Request $request, Bill $bill): JsonResponse
    {
        $this->hostOnly($request, $bill);

        return $this->replaceQr($request, $bill, null);
    }

    private function replaceQr(Request $request, Bill $bill, ?string $new): JsonResponse
    {
        $old = $bill->qr;
        $bill->update(['qr' => $new]);
        $bill->increment('version');
        Storage::delete(array_filter([$old]));

        return $this->page($request, $bill);
    }

    public function picture(Bill $bill, string $kind): StreamedResponse
    {
        $path = $bill->{$kind} ?? abort(404);

        return Storage::response($path, "$kind.jpg", ['Content-Type' => 'image/jpeg']);
    }
}
