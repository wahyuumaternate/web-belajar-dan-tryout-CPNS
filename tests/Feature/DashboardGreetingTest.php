<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Sapaan dashboard mengikuti waktu WIT (Asia/Jayapura): pagi, siang, atau malam.
 */
class DashboardGreetingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function times(): array
    {
        return [
            'dini hari' => ['03:59', 'malam'],
            'awal pagi' => ['04:00', 'pagi'],
            'akhir pagi' => ['10:59', 'pagi'],
            'awal siang' => ['11:00', 'siang'],
            'akhir siang' => ['17:59', 'siang'],
            'awal malam' => ['18:00', 'malam'],
            'larut malam' => ['23:30', 'malam'],
        ];
    }

    #[DataProvider('times')]
    public function test_greeting_follows_wit_time(string $witTime, string $salam): void
    {
        // Waktu disetel dalam UTC agar terbukti sapaan dihitung dengan zona Asia/Jayapura (UTC+9).
        $this->travelTo(Carbon::parse("2026-11-24 {$witTime}", 'Asia/Jayapura')->utc());

        $this->actingAs(User::factory()->superAdmin()->create(['name' => 'Wahyu Admin']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee("Selamat {$salam}, Wahyu!");
    }
}
