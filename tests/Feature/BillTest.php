<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Reading\ReadingFailed;
use App\Reading\ReceiptReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BillTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    private string $host;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function ask(string $method, string $path = '', array $data = [], ?string $key = null): TestResponse
    {
        return $this->json($method, "/api/bills/{$this->token}$path", $data, $key ? ['X-Key' => $key] : ['X-Key' => '']);
    }

    /** The sample bill, checked by Ali, who paid. */
    private function openBill(): array
    {
        $made = $this->postJson('/api/bills', ['sample' => true])->assertCreated();
        [$this->token, $this->host] = [$made['token'], $made['key']];

        return $this->save($this->ask('GET', key: $this->host)->json())->assertOk()->json();
    }

    private function save(array $bill, array $more = []): TestResponse
    {
        $lines = fn (array $rows) => array_map(fn ($r) => [...$r, 'amount' => number_format($r['amount'] / 100, 2, '.', '')], $rows);

        return $this->ask('PUT', '', ['merchant' => $bill['merchant'], 'payer' => 'Ali', 'payNote' => 'Maybank 1', 'items' => $lines($bill['items']), 'charges' => $lines($bill['charges']), ...$more], $this->host);
    }

    private function join(string $name): array
    {
        $page = $this->ask('POST', '/people', ['name' => $name])->assertOk()->json();

        return [$page['me'], $page['key']];
    }

    public function test_friends_pick_and_the_shares_add_up(): void
    {
        $bill = $this->openBill();
        [$aina, $key] = $this->join('Aina');
        [$ravi, $raviKey] = $this->join('Ravi');
        $fish = $bill['items'][2]['id'];
        $tea = $bill['items'][3]['id'];
        $this->ask('PUT', "/people/$aina/picks/$fish", ['portions' => 1], $key)->assertOk();
        $this->ask('PUT', "/people/$ravi/picks/$fish", ['portions' => 1], $raviKey)->assertOk();
        $page = $this->ask('PUT', "/people/$aina/picks/$tea", ['portions' => 3], $key)->assertOk()->json();

        $this->assertSame(1900 + 1050, $page['people'][1]['lines'][$fish] + $page['people'][1]['lines'][$tea]);
        $this->assertSame(13040, array_sum(array_column($page['people'], 'share')) + $page['unpicked']);
        $page = $this->ask('PUT', "/people/$aina/picks/$tea", ['portions' => 0], $key)->json();
        $this->assertArrayNotHasKey($tea, $page['people'][1]['lines']);
    }

    public function test_only_the_host_sees_a_bill_before_it_is_checked(): void
    {
        $made = $this->postJson('/api/bills')->json();
        $this->token = $made['token'];
        $this->ask('GET')->assertStatus(409)->assertJson(['error' => 'not_ready']);
        $this->ask('POST', '/people', ['name' => 'Aina'])->assertStatus(409);
        $this->ask('GET', key: $made['key'])->assertOk()->assertJson(['isHost' => true]);
    }

    public function test_friends_cannot_change_each_other_or_the_bill(): void
    {
        $bill = $this->openBill();
        [$aina, $key] = $this->join('Aina');
        [$ravi] = $this->join('Ravi');
        $item = $bill['items'][0]['id'];
        foreach ([$key, null, 'guess'] as $wrong) {
            $this->ask('PUT', "/people/$ravi/picks/$item", ['portions' => 1], $wrong)->assertForbidden();
            $this->ask('PUT', "/people/$ravi/paid", ['paid' => true], $wrong)->assertForbidden();
            $this->ask('DELETE', "/people/$ravi", [], $wrong)->assertForbidden();
            $this->ask('PUT', '', [], $wrong)->assertForbidden();
            $this->ask('DELETE', '', [], $wrong)->assertForbidden();
            $this->ask('DELETE', '/qr', [], $wrong)->assertForbidden();
        }
        $this->ask('PUT', "/people/$ravi/picks/$item", ['portions' => 1], $this->host)->assertOk();
        $this->assertStringNotContainsString(hash('sha256', $this->host), $this->ask('GET')->content());
    }

    public function test_ids_from_another_bill_do_not_work(): void
    {
        $other = $this->openBill();
        [$stranger] = $this->join('Stranger');
        $mine = $this->openBill();
        $ali = $mine['me'];
        $this->ask('PUT', "/people/$ali/picks/{$other['items'][0]['id']}", ['portions' => 1], $this->host)->assertNotFound();
        $this->ask('PUT', "/people/$stranger/picks/{$mine['items'][0]['id']}", ['portions' => 1], $this->host)->assertNotFound();
        $this->ask('PUT', "/people/$stranger/paid", ['paid' => true], $this->host)->assertNotFound();
        $this->ask('PUT', "/people/$ali/picks/{$mine['charges'][0]['id']}", ['portions' => 1], $this->host)->assertNotFound();
    }

    public function test_paying_locks_picks_and_remembers_the_amount(): void
    {
        $bill = $this->openBill();
        [$aina, $key] = $this->join('Aina');
        [$ravi, $raviKey] = $this->join('Ravi');
        $fish = $bill['items'][2]['id'];
        $this->ask('PUT', "/people/$aina/picks/$fish", ['portions' => 1], $key);
        $paid = $this->ask('PUT', "/people/$aina/paid", ['paid' => true], $key)->json('people.1.paid');
        $this->ask('PUT', "/people/$aina/picks/$fish", ['portions' => 0], $key)->assertStatus(422)->assertJson(['error' => 'already_paid']);
        $page = $this->ask('PUT', "/people/$ravi/picks/$fish", ['portions' => 1], $raviKey)->json();
        $this->assertSame($paid, $page['people'][1]['paid']);
        $this->assertLessThan($paid, $page['people'][1]['share']);
    }

    public function test_editing_keeps_picks_on_lines_that_stay(): void
    {
        $bill = $this->openBill();
        $item = $bill['items'][0]['id'];
        $this->ask('PUT', "/people/{$bill['me']}/picks/$item", ['portions' => 1], $this->host);
        $bill['items'][0]['amount'] = 1500;
        unset($bill['items'][1]);
        $page = $this->save([...$bill, 'items' => array_values($bill['items'])])->assertOk()->json();
        $this->assertCount(6, $page['items']);
        $this->assertSame(1500, $page['people'][0]['lines'][$item]);
    }

    public function test_bad_input_gets_a_code_the_page_can_explain(): void
    {
        $bill = $this->openBill();
        $this->join('Aina');
        $this->ask('POST', '/people', ['name' => ' aina '])->assertStatus(422)->assertJson(['error' => 'name_taken']);
        $this->save($bill, ['payer' => 'AINA'])->assertJson(['error' => 'name_taken']);
        $this->save($bill, ['items' => []])->assertJson(['error' => 'check_fields']);
        $this->save($bill, ['items' => [['name' => 'Laksa', 'quantity' => 1, 'amount' => 'nine']]])->assertJson(['error' => 'bad_amount']);
        $this->save($bill, ['items' => [['name' => 'Laksa', 'quantity' => 1, 'amount' => '-9']]])->assertJson(['error' => 'bad_amount']);
        $this->assertCount(7, $this->ask('GET')->json('items'));
    }

    public function test_an_unchanged_bill_is_not_sent_again(): void
    {
        $version = $this->openBill()['version'];
        $this->ask('GET', "?version=$version")->assertNoContent();
        $this->join('Aina');
        $this->ask('GET', "?version=$version")->assertOk();
    }

    public function test_a_photo_is_read_and_its_hidden_details_are_left_out(): void
    {
        $this->mock(ReceiptReader::class)->shouldReceive('read')->once()->andReturn(['items' => [['name' => 'Laksa', 'quantity' => 1, 'amount' => '9.00']]]);
        $made = $this->post('/api/bills', ['photo' => UploadedFile::fake()->image('r.png', 3000, 100)])->assertCreated()->assertJson(['problem' => null]);
        $photo = Bill::firstWhere('token', $made['token'])->photo;
        $this->assertSame([2000, IMAGETYPE_JPEG], [getimagesize(Storage::path($photo))[0], getimagesize(Storage::path($photo))[2]]);
        $this->get("/b/{$made['token']}/photo")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get("/b/{$made['token']}/qr")->assertNotFound();
    }

    public function test_when_reading_fails_the_photo_is_kept_to_type_from(): void
    {
        $this->mock(ReceiptReader::class)->shouldReceive('read')->andThrow(new ReadingFailed('down'));
        $made = $this->post('/api/bills', ['photo' => UploadedFile::fake()->image('r.jpg')])->assertCreated()->assertJson(['problem' => 'not_read']);
        $this->assertNotNull(Bill::firstWhere('token', $made['token'])->photo);
    }

    public function test_reading_stops_at_the_daily_limit(): void
    {
        config(['bahagibil.reads_per_day' => 1]);
        $this->mock(ReceiptReader::class)->shouldReceive('read')->once()->andReturn(['items' => [['name' => 'Laksa', 'quantity' => 1, 'amount' => '9.00']]]);
        $send = fn () => $this->post('/api/bills', ['photo' => UploadedFile::fake()->image('r.jpg')]);
        $send()->assertJson(['problem' => null]);
        $send()->assertJson(['problem' => 'not_read']);
    }

    public function test_a_file_that_is_not_a_picture_is_refused(): void
    {
        $this->post('/api/bills', ['photo' => UploadedFile::fake()->createWithContent('r.jpg', '<?php echo 1;')])->assertStatus(422)->assertJson(['error' => 'bad_photo']);
        $this->assertSame([], Storage::allFiles());
    }

    public function test_deleting_and_expiry_remove_the_pictures(): void
    {
        $this->openBill();
        $this->call('POST', "/api/bills/{$this->token}/qr", files: ['photo' => UploadedFile::fake()->image('qr.png')], server: ['HTTP_X_KEY' => $this->host])->assertOk();
        $this->assertCount(2, Storage::allFiles());
        $this->ask('DELETE', '', [], $this->host)->assertNoContent();
        $this->assertCount(0, Storage::allFiles());

        $this->openBill();
        $this->travel(31)->days();
        $this->postJson('/api/bills')->assertCreated();
        $this->assertCount(0, Storage::allFiles());
        $this->ask('GET')->assertNotFound();
    }
}
