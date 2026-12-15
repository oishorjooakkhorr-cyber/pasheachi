<?php

namespace App\Console\Commands;

use App\Enums\ErrandStatus;
use App\Models\RecurringErrand;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * F7: every day, turn each active monthly rule that is due into a real errand,
 * then move the rule on to next month. Running it twice on the same day
 * creates no second errand (SRS test T7).
 */
#[Signature('errands:create-recurring')]
#[Description('Create the errands for monthly rules that are due today')]
class CreateRecurringErrands extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dueRuleIds = RecurringErrand::query()
            ->where('is_active', true)
            ->whereDate('next_run_date', '<=', today())
            ->pluck('id');

        $created = 0;

        foreach ($dueRuleIds as $ruleId) {
            $created += DB::transaction(function () use ($ruleId): int {
                // Lock the rule, so two runs at the same moment can't both use it.
                $rule = RecurringErrand::query()
                    ->with(['client', 'category', 'familyMember'])
                    ->lockForUpdate()
                    ->find($ruleId);

                // Another run may have just paused it or moved it to next month.
                if (! $rule || ! $rule->is_active || $rule->next_run_date->isAfter(today())) {
                    return 0;
                }

                $rule->client->postedErrands()->create([
                    'family_member_id' => $rule->family_member_id,
                    'errand_category_id' => $rule->errand_category_id,
                    'recurring_errand_id' => $rule->id,
                    'description' => $rule->description
                        ?: "Monthly {$rule->category->name} for {$rule->familyMember->name}.",
                    'scheduled_at' => today()->setTimeFromTimeString($rule->scheduled_time),
                    'status' => ErrandStatus::Posted,
                    'service_fee' => $rule->category->base_service_fee,
                    'item_cost' => $rule->estimated_item_cost,
                ]);

                $rule->next_run_date = RecurringErrand::firstRunDate($rule->day_of_month);
                $rule->save();

                return 1;
            });
        }

        $this->info("Created {$created} monthly errand(s).");

        return self::SUCCESS;
    }
}
