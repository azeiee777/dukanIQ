<?php

namespace Tests\Feature;

use App\Models\Otp;
use App\Models\Party;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function product(User $user, int $quantity = 10): Product
    {
        return Product::create([
            'user_id' => $user->id, 'name' => 'Rice', 'cost_price' => 50, 'sell_price' => 70,
            'quantity' => $quantity, 'low_stock_threshold' => 2,
        ]);
    }

    private function linkedSale(User $user, Product $product, int $quantity = 3): Transaction
    {
        $this->actingAs($user)->post(route('transactions.store'), [
            'type' => 'sale', 'amount' => 210, 'description' => 'Rice sale', 'date' => now()->toDateString(),
            'product_id' => $product->id, 'quantity' => $quantity,
        ])->assertSessionHasNoErrors();

        return Transaction::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    // ---- One shop can never touch another shop's records ----

    public function test_deleting_another_shops_sale_is_refused_and_leaves_their_stock_alone(): void
    {
        $owner = User::factory()->create();
        $product = $this->product($owner);
        $sale = $this->linkedSale($owner, $product);
        $this->assertSame(7, $product->fresh()->quantity);

        $this->actingAs(User::factory()->create())
            ->delete(route('transactions.destroy', $sale->id))
            ->assertNotFound();

        $this->assertSame(7, $product->fresh()->quantity);
        $this->assertSame(1, StockMovement::where('transaction_id', $sale->id)->count());
        $this->assertNotNull($sale->fresh());
    }

    public function test_updating_another_shops_sale_is_refused_and_leaves_their_stock_alone(): void
    {
        $owner = User::factory()->create();
        $product = $this->product($owner);
        $sale = $this->linkedSale($owner, $product);

        $this->actingAs(User::factory()->create())->put(route('transactions.update', $sale->id), [
            'type' => 'sale', 'amount' => 1, 'description' => 'Hijacked', 'date' => now()->toDateString(),
        ])->assertNotFound();

        $this->assertSame(7, $product->fresh()->quantity);
        $this->assertSame('Rice sale', $sale->fresh()->description);
    }

    public function test_a_sale_cannot_be_linked_to_another_shops_product(): void
    {
        $product = $this->product(User::factory()->create());

        $this->actingAs(User::factory()->create())->post(route('transactions.store'), [
            'type' => 'sale', 'amount' => 70, 'description' => 'Sneaky', 'date' => now()->toDateString(),
            'product_id' => $product->id, 'quantity' => 1,
        ])->assertSessionHasErrors('product_id');

        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_stock_and_udhari_records_of_another_shop_are_unreachable(): void
    {
        $owner = User::factory()->create();
        $product = $this->product($owner);
        $party = Party::create(['user_id' => $owner->id, 'name' => 'Ramesh']);

        $this->actingAs(User::factory()->create());
        $this->get(route('udhari.parties.show', $party->id))->assertNotFound();
        $this->post(route('stock.products.adjust', $product->id), ['quantity' => -5, 'date' => now()->toDateString()])->assertNotFound();
        $this->delete(route('stock.products.destroy', $product->id))->assertNotFound();
        $this->delete(route('udhari.parties.destroy', $party->id))->assertNotFound();

        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertNotNull($party->fresh());
    }

    public function test_owner_deleting_a_linked_sale_returns_the_stock(): void
    {
        $owner = User::factory()->create();
        $product = $this->product($owner);
        $sale = $this->linkedSale($owner, $product);

        $this->delete(route('transactions.destroy', $sale->id))->assertRedirect(route('dashboard'));

        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertNull($sale->fresh());
    }

    // ---- Login codes cannot be guessed ----

    private function tryCode(string $email, string $code)
    {
        return $this->postJson(route('otp.verify.post'), ['email' => $email, 'otp' => $code, 'purpose' => Otp::PURPOSE_LOGIN]);
    }

    public function test_a_login_code_dies_after_five_wrong_guesses(): void
    {
        $user = User::factory()->create();
        $otp = Otp::createForLogin($user->email);
        $wrong = $otp->otp === '000000' ? '111111' : '000000';

        foreach (range(1, 5) as $ignored) {
            $this->tryCode($user->email, $wrong)->assertStatus(422);
        }

        // Even the right code is refused now; a new one must be requested.
        $this->tryCode($user->email, $otp->otp)->assertStatus(422);
        $this->assertGuest();
    }

    public function test_a_login_code_works_once(): void
    {
        $user = User::factory()->create();
        $otp = Otp::createForLogin($user->email);

        $this->tryCode($user->email, $otp->otp)->assertOk();
        $this->post(route('logout'));
        $this->tryCode($user->email, $otp->otp)->assertStatus(422);
        $this->assertGuest();
    }

    public function test_code_emails_are_rate_limited_per_address(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        foreach (range(1, 12) as $i) {
            $this->travel(61)->seconds();
            $last = $this->postJson(route('otp.send'), ['email' => $user->email, 'purpose' => Otp::PURPOSE_LOGIN]);
        }

        $last->assertStatus(429);
    }

    public function test_asking_for_a_code_does_not_reveal_whether_an_account_exists(): void
    {
        Mail::fake();
        $known = User::factory()->create();

        $real = $this->postJson(route('otp.send'), ['email' => $known->email, 'purpose' => Otp::PURPOSE_LOGIN]);
        $fake = $this->postJson(route('otp.send'), ['email' => 'nobody@example.com', 'purpose' => Otp::PURPOSE_LOGIN]);

        $this->assertSame($real->status(), $fake->status());
        $this->assertSame($real->json('message'), $fake->json('message'));
        $this->get(route('otp.verify', ['email' => 'nobody@example.com', 'purpose' => Otp::PURPOSE_LOGIN]))->assertOk();

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
    }

    // ---- Signup really does verify the account ----

    public function test_after_verifying_signup_the_owner_can_log_in_with_their_password(): void
    {
        $user = User::factory()->unverified()->create(['password' => 'password']);
        $otp = Otp::createForEmailVerification($user->email);

        $this->postJson(route('otp.verify.post'), [
            'email' => $user->email, 'otp' => $otp->otp, 'purpose' => Otp::PURPOSE_SIGNUP,
        ])->assertOk();
        $this->post(route('logout'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    // ---- Browser-level protection ----

    public function test_pages_carry_security_headers_and_every_inline_script_has_the_nonce(): void
    {
        $user = User::factory()->create();
        $party = Party::create(['user_id' => $user->id, 'name' => 'Ramesh']);

        $this->assertPageIsLockedDown('/');
        $this->assertPageIsLockedDown('/login');
        $this->assertPageIsLockedDown(route('otp.verify', ['email' => $user->email, 'purpose' => Otp::PURPOSE_LOGIN]));

        $this->actingAs($user);
        foreach (['/dashboard', '/stock', '/udhari', "/udhari/parties/{$party->id}", '/reports', '/profile'] as $path) {
            $response = $this->assertPageIsLockedDown($path);
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
    }

    private function assertPageIsLockedDown(string $path)
    {
        $response = $this->get($path)->assertOk();
        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp, $path);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp, $path);
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        $this->assertSame(1, preg_match("/script-src [^;]*'nonce-([^']+)'/", $csp, $match), $path);
        preg_match_all('/<script\b([^>]*)>/', $response->getContent(), $scripts);
        foreach ($scripts[1] as $attributes) {
            $this->assertStringContainsString('nonce="' . $match[1] . '"', $attributes, "Script without nonce on {$path}");
        }
        $this->assertDoesNotMatchRegularExpression('/\son(click|submit|change|load|error)=/i', $response->getContent(), $path);
        $this->assertStringNotContainsString('fonts.googleapis.com', $response->getContent());

        return $response;
    }

    public function test_names_are_escaped_in_pages(): void
    {
        $user = User::factory()->create();
        $attack = '<img src=x onerror=alert(1)>\'"';
        $party = Party::create(['user_id' => $user->id, 'name' => $attack, 'notes' => $attack]);
        Product::create(['user_id' => $user->id, 'name' => $attack, 'cost_price' => 1, 'sell_price' => 2, 'quantity' => 1, 'low_stock_threshold' => 5]);
        Transaction::create(['user_id' => $user->id, 'type' => 'expense', 'amount' => 5, 'category' => 'Other', 'description' => $attack, 'date' => now()->toDateString()]);

        $this->actingAs($user);
        foreach (['/dashboard', '/stock', '/udhari', "/udhari/parties/{$party->id}", '/reports'] as $path) {
            $this->assertStringNotContainsString('<img src=x', $this->get($path)->assertOk()->getContent(), $path);
        }
    }

    public function test_exported_text_is_never_treated_as_a_formula(): void
    {
        $user = User::factory()->create();
        $formula = '=HYPERLINK("http://evil.test","x")';
        Product::create(['user_id' => $user->id, 'name' => $formula, 'cost_price' => 1, 'sell_price' => 2, 'quantity' => 1, 'low_stock_threshold' => 5]);
        Party::create(['user_id' => $user->id, 'name' => $formula, 'phone' => '=1+1']);
        foreach (['sale', 'expense'] as $type) {
            Transaction::create(['user_id' => $user->id, 'type' => $type, 'amount' => 5, 'category' => 'Other', 'description' => $formula, 'date' => now()->toDateString()]);
        }

        foreach (['transactions.export', 'stock.export', 'udhari.export'] as $route) {
            $file = tempnam(sys_get_temp_dir(), 'diq');
            file_put_contents($file, $this->actingAs($user)->get(route($route, ['date' => 'all']))->assertOk()->streamedContent());
            foreach (IOFactory::load($file)->getAllSheets() as $sheet) {
                foreach ($sheet->getCoordinates() as $cell) {
                    $this->assertNotSame('f', $sheet->getCell($cell)->getDataType(), "{$route} {$sheet->getTitle()}!{$cell}");
                }
            }
            unlink($file);
        }
    }

    public function test_absurd_amounts_are_rejected_instead_of_crashing(): void
    {
        $this->actingAs(User::factory()->create())->post(route('transactions.store'), [
            'type' => 'sale', 'amount' => '99999999999999999999', 'description' => 'Typo', 'date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');
    }
}
