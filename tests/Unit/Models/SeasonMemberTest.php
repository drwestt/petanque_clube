<?php

namespace Tests\Unit\Models;

use App\Models\Member;
use App\Models\Season;
use App\Models\SeasonMember;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeasonMemberTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Season $season;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'default_license_price' => 50.00,
            'default_locker_price' => 30.00,
            'default_card_price' => 10.00,
            'license_in_budget' => true,
            'locker_in_budget' => true,
            'card_in_budget' => true,
        ]);

        $this->season = Season::factory()->create(['user_id' => $this->user->id]);
        $this->member = Member::factory()->create(['user_id' => $this->user->id]);
    }

    /** @test */
    public function it_calculates_total_with_all_options(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'has_license' => true,
            'has_locker' => true,
            'has_card' => true,
        ]);

        $seasonMember->calculateTotal($this->user);

        $this->assertEquals(50.00, $seasonMember->license_amount);
        $this->assertEquals(30.00, $seasonMember->locker_amount);
        $this->assertEquals(10.00, $seasonMember->card_amount);
        $this->assertEquals(90.00, $seasonMember->total_amount);
    }

    /** @test */
    public function it_calculates_total_with_only_license(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'has_license' => true,
            'has_locker' => false,
            'has_card' => false,
        ]);

        $seasonMember->calculateTotal($this->user);

        $this->assertEquals(50.00, $seasonMember->license_amount);
        $this->assertEquals(0, $seasonMember->locker_amount);
        $this->assertEquals(0, $seasonMember->card_amount);
        $this->assertEquals(50.00, $seasonMember->total_amount);
    }

    /** @test */
    public function it_calculates_total_with_no_options(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'has_license' => false,
            'has_locker' => false,
            'has_card' => false,
        ]);

        $seasonMember->calculateTotal($this->user);

        $this->assertEquals(0, $seasonMember->total_amount);
    }

    /** @test */
    public function it_records_full_payment(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'total_amount' => 90.00,
            'amount_paid' => 0,
            'payment_status' => 'pending',
        ]);

        $seasonMember->recordPayment(90.00, 'cash');

        $this->assertEquals(90.00, $seasonMember->amount_paid);
        $this->assertEquals('paid', $seasonMember->payment_status);
        $this->assertEquals('cash', $seasonMember->payment_method);
        $this->assertNotNull($seasonMember->paid_at);
    }

    /** @test */
    public function it_records_partial_payment(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'total_amount' => 90.00,
            'amount_paid' => 0,
            'payment_status' => 'pending',
        ]);

        $seasonMember->recordPayment(45.00, 'cash');

        $this->assertEquals(45.00, $seasonMember->amount_paid);
        $this->assertEquals('partial', $seasonMember->payment_status);
    }

    /** @test */
    public function it_records_multiple_payments(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'total_amount' => 90.00,
            'amount_paid' => 0,
            'payment_status' => 'pending',
        ]);

        $seasonMember->recordPayment(30.00, 'cash');
        $this->assertEquals('partial', $seasonMember->payment_status);

        $seasonMember->recordPayment(30.00, 'check');
        $this->assertEquals('partial', $seasonMember->payment_status);

        $seasonMember->recordPayment(30.00);
        $this->assertEquals('paid', $seasonMember->payment_status);
        $this->assertEquals(90.00, $seasonMember->amount_paid);
    }

    /** @test */
    public function it_creates_budget_transactions_for_license(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'has_license' => true,
            'has_locker' => false,
            'has_card' => false,
            'license_amount' => 50.00,
            'locker_amount' => 0,
            'card_amount' => 0,
            'total_amount' => 50.00,
            'amount_paid' => 0,
        ]);

        $seasonMember->recordPayment(50.00, 'cash');

        $transactions = Transaction::where('user_id', $this->user->id)->get();

        $this->assertCount(1, $transactions);
        $this->assertEquals(50.00, $transactions->first()->amount);
        $this->assertEquals('income', $transactions->first()->type);
        $this->assertStringContains('Licence', $transactions->first()->description);
    }

    /** @test */
    public function it_creates_proportional_budget_transactions(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'has_license' => true,
            'has_locker' => true,
            'has_card' => true,
            'license_amount' => 50.00,
            'locker_amount' => 30.00,
            'card_amount' => 10.00,
            'total_amount' => 90.00,
            'amount_paid' => 0,
        ]);

        // Pay only half
        $seasonMember->recordPayment(45.00, 'cash');

        $transactions = Transaction::where('user_id', $this->user->id)->get();

        $this->assertCount(3, $transactions);

        // License: 50/90 * 45 = 25
        $licenseTransaction = $transactions->first(fn ($t) => str_contains($t->description, 'Licence'));
        $this->assertEquals(25.00, $licenseTransaction->amount);

        // Locker: 30/90 * 45 = 15
        $lockerTransaction = $transactions->first(fn ($t) => str_contains($t->description, 'Casier'));
        $this->assertEquals(15.00, $lockerTransaction->amount);

        // Card: 10/90 * 45 = 5
        $cardTransaction = $transactions->first(fn ($t) => str_contains($t->description, 'Carte'));
        $this->assertEquals(5.00, $cardTransaction->amount);
    }

    /** @test */
    public function it_does_not_create_transactions_for_zero_total(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'has_license' => false,
            'has_locker' => false,
            'has_card' => false,
            'total_amount' => 0,
            'amount_paid' => 0,
        ]);

        $seasonMember->recordPayment(0, 'cash');

        $transactions = Transaction::where('user_id', $this->user->id)->get();

        $this->assertCount(0, $transactions);
    }

    /** @test */
    public function it_respects_budget_settings(): void
    {
        // Disable license in budget
        $this->user->update(['license_in_budget' => false]);

        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'has_license' => true,
            'has_locker' => true,
            'has_card' => false,
            'license_amount' => 50.00,
            'locker_amount' => 30.00,
            'card_amount' => 0,
            'total_amount' => 80.00,
            'amount_paid' => 0,
        ]);

        $seasonMember->recordPayment(80.00, 'cash');

        $transactions = Transaction::where('user_id', $this->user->id)->get();

        // Only locker transaction should be created
        $this->assertCount(1, $transactions);
        $this->assertStringContains('Casier', $transactions->first()->description);
    }

    /** @test */
    public function it_calculates_remaining_amount(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'total_amount' => 90.00,
            'amount_paid' => 30.00,
        ]);

        $this->assertEquals(60.00, $seasonMember->remaining);
    }

    /** @test */
    public function it_returns_zero_remaining_when_overpaid(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
            'total_amount' => 90.00,
            'amount_paid' => 100.00,
        ]);

        $this->assertEquals(0, $seasonMember->remaining);
    }

    /** @test */
    public function it_returns_payment_methods(): void
    {
        $methods = SeasonMember::paymentMethods();

        $this->assertArrayHasKey('cash', $methods);
        $this->assertArrayHasKey('check', $methods);
        $this->assertArrayHasKey('transfer', $methods);
        $this->assertArrayHasKey('card', $methods);
    }

    /** @test */
    public function it_belongs_to_season(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
        ]);

        $this->assertEquals($this->season->id, $seasonMember->season->id);
    }

    /** @test */
    public function it_belongs_to_member(): void
    {
        $seasonMember = SeasonMember::factory()->create([
            'season_id' => $this->season->id,
            'member_id' => $this->member->id,
        ]);

        $this->assertEquals($this->member->id, $seasonMember->member->id);
    }

    /**
     * Helper assertion for string contains
     */
    protected static function assertStringContains(string $needle, string $haystack): void
    {
        self::assertTrue(
            str_contains($haystack, $needle),
            "Failed asserting that '{$haystack}' contains '{$needle}'"
        );
    }
}
