<?php



namespace App\Console\Commands;



use App\Console\Concerns\TracksSchedulerRun;

use App\Services\SubscriptionReminderService;

use Illuminate\Console\Command;



class SendSubscriptionBillingReminders extends Command

{

    use TracksSchedulerRun;



    protected $signature = 'subscription:send-reminders {slot? : morning, afternoon, or evening}';



    protected $description = 'Send in-app and email billing reminders to school admins (3x daily)';



    public function handle(SubscriptionReminderService $reminders): int

    {

        $slot = $this->argument('slot') ?: $reminders->currentSlot();

        $jobKey = 'billing_reminders_'.$slot;



        return $this->trackSchedulerJob($jobKey, function () use ($reminders, $slot) {

            $stats = $reminders->sendAutomaticReminders($slot);



            return [

                'schools' => $stats['schools'],

                'unpaid' => $stats['unpaid'],

                'expiring' => $stats['expiring'],

                'slot' => $slot,

            ];

        });

    }

}


