<?php

namespace Database\Seeders;

use App\Enums\ErrandStatus;
use App\Models\CurrencyRate;
use App\Models\Errand;
use App\Models\ErrandCategory;
use App\Models\FamilyMember;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Optional demo data for F8, F10 and F15. Run it once, after
 * `php artisan migrate:fresh --seed`:
 *
 *     php artisan db:seed --class=PaymentDemoSeeder
 *
 * It gives the demo client one completed, paid errand (BDT 1,300) done by the
 * Sylhet runner, whose balance becomes BDT 1,170 (1,300 minus 10% commission).
 * Log in as the client and press "Report a problem" (F10), as the admin to
 * refund it (F10), or as the runner to withdraw the balance (F15).
 */
class PaymentDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $client = User::where('email', 'client@pasheachi.test')->firstOrFail();
        $runner = User::where('email', 'runner.sylhet@pasheachi.test')->firstOrFail();
        $father = FamilyMember::where('client_id', $client->id)->where('name', 'Abdul Karim')->firstOrFail();
        $category = ErrandCategory::where('name', 'Medicine delivery')->firstOrFail();

        $errand = Errand::factory()->for($father)->for($category, 'category')->create([
            'description' => 'Collect the monthly medicine from the pharmacy and bring it home.',
            'runner_id' => $runner->id,
            'status' => ErrandStatus::InProgress,
            'scheduled_at' => now()->subDays(2),
            'item_cost' => 1000,
            'priority_fee' => 0,
        ]);

        // The same steps the app takes: pay, then confirm the handover.
        $payment = Payment::holdInEscrow($errand, CurrencyRate::find('AED'));

        $errand->update(['status' => ErrandStatus::Completed, 'completed_at' => now()->subDay()]);
        $payment->releaseToRunner();
    }
}
