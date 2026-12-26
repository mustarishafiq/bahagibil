<?php

namespace App\Models;

use App\Money;
use App\Splitter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Bill extends Model
{
    protected $guarded = [];

    protected $casts = ['open' => 'boolean', 'hard_to_read' => 'boolean', 'expires_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleted(fn (Bill $bill) => Storage::delete(array_filter([$bill->photo, $bill->qr])));
    }

    public function lines(): HasMany
    {
        return $this->hasMany(Line::class)->orderBy('position');
    }

    public function people(): HasMany
    {
        return $this->hasMany(Person::class)->orderBy('id');
    }

    /**
     * Every change starts with this. SQLite then waits its turn to write. A change that reads first and
     * writes later fails with "database is locked" when two friends tap at the same moment.
     */
    public function touchFirst(): void
    {
        $this->increment('version');
    }

    /** Everything the page shows. Keys never leave the server. */
    public function toPage(bool $isHost, ?int $me): array
    {
        [$charges, $items] = $this->lines()->get()->partition('is_charge');
        $picks = DB::table('picks')->whereIn('line_id', $items->pluck('id'))->get()->groupBy('line_id')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($row) => [(int) $row->person_id => (int) $row->portions])->all());
        $shares = Splitter::split(
            $items->map(fn (Line $l) => ['id' => $l->id, 'quantity' => $l->quantity, 'amount' => $l->amount, 'picks' => $picks[$l->id] ?? []])->values()->all(),
            $charges->map(fn (Line $l) => ['id' => $l->id, 'amount' => $l->amount])->values()->all(),
        );
        $lines = fn ($rows) => $rows->map(fn (Line $l) => $l->only('id', 'name', 'quantity', 'amount'))->values();

        return [
            'token' => $this->token,
            'version' => $this->version,
            'open' => $this->open,
            'isHost' => $isHost,
            'me' => $me,
            'merchant' => $this->merchant,
            'currency' => $this->currency,
            'decimals' => Money::decimals($this->currency),
            'printedTotal' => $this->printed_total,
            'hardToRead' => $this->hard_to_read,
            'total' => $items->sum('amount') + $charges->sum('amount'),
            'items' => $lines($items),
            'charges' => $lines($charges),
            'picks' => (object) array_map(fn ($p) => (object) $p, $picks->all()),
            'people' => $this->people()->get()->map(fn (Person $p) => [
                'id' => $p->id, 'name' => $p->name, 'isPayer' => $p->is_payer, 'paid' => $p->paid_amount,
                'share' => $shares[$p->id]['total'] ?? 0,
                'lines' => (object) ($shares[$p->id]['lines'] ?? []),
            ]),
            'unpicked' => $shares[Splitter::NOBODY]['total'],
            'payNote' => $this->pay_note,
            // The name changes with each upload, so browsers fetch the new picture.
            'photo' => $this->photo ? "/b/{$this->token}/photo?".substr(basename($this->photo), 0, 6) : null,
            'qr' => $this->qr ? "/b/{$this->token}/qr?".substr(basename($this->qr), 0, 6) : null,
            'expires' => $this->expires_at->toDateString(),
        ];
    }
}
