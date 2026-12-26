<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Line;
use App\Models\Person;
use App\Oops;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PeopleController extends Controller
{
    /** A friend joins, or the host adds someone who will not open the link. */
    public function store(Request $request, Bill $bill): JsonResponse
    {
        $bill->open || throw new Oops('not_ready', 409);
        $name = trim($request->validate(['name' => 'required|string|max:30'])['name']);
        $isHost = $this->isHost($request, $bill);
        $key = $isHost ? null : Str::random(40);
        $person = DB::transaction(function () use ($bill, $name, $key) {
            $bill->touchFirst();
            $people = $bill->people()->get();
            $people->count() < 50 || throw new Oops('too_many');
            $people->contains(fn (Person $p) => Str::lower($p->name) === Str::lower($name)) && throw new Oops('name_taken');

            return $bill->people()->create(['name' => $name, 'person_key' => $key ? hash('sha256', $key) : null]);
        });
        if ($key) {
            $request->headers->set('X-Key', $key);
        }

        return $this->page($request, $bill, ['key' => $key, 'added' => $person->id]);
    }

    public function destroy(Request $request, Bill $bill, Person $person): JsonResponse
    {
        $this->mayChange($request, $bill, $person);
        ! $person->is_payer || throw new Oops('not_allowed', 403);
        $person->delete();
        $bill->increment('version');

        return $this->page($request, $bill);
    }

    public function pick(Request $request, Bill $bill, Person $person, Line $line): JsonResponse
    {
        $this->mayChange($request, $bill, $person);
        abort_unless($line->bill_id === $bill->id && ! $line->is_charge, 404);
        $portions = $request->validate(['portions' => 'required|integer|min:0|max:99'])['portions'];
        DB::transaction(function () use ($bill, $person, $line, $portions) {
            $bill->touchFirst();
            $person->refresh()->paid_amount === null || throw new Oops('already_paid');
            $pick = ['line_id' => $line->id, 'person_id' => $person->id];
            $portions > 0
                ? DB::table('picks')->updateOrInsert($pick, ['portions' => min($portions, $line->quantity)])
                : DB::table('picks')->where($pick)->delete();
        });

        return $this->page($request, $bill);
    }

    /** Stores how much was paid, because a share can still change when someone else joins in on an item. */
    public function paid(Request $request, Bill $bill, Person $person): JsonResponse
    {
        $this->mayChange($request, $bill, $person);
        $paid = $request->validate(['paid' => 'required|boolean'])['paid'];
        DB::transaction(function () use ($bill, $person, $paid) {
            $bill->touchFirst();
            $share = collect($bill->toPage(false, null)['people'])->firstWhere('id', $person->id)['share'];
            $person->update(['paid_amount' => $paid ? $share : null]);
        });

        return $this->page($request, $bill);
    }

    private function mayChange(Request $request, Bill $bill, Person $person): void
    {
        abort_unless($person->bill_id === $bill->id, 404);
        $this->isHost($request, $bill) || $this->me($request, $bill)?->is($person) || throw new Oops('not_allowed', 403);
    }
}
