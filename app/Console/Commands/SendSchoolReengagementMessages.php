<?php



namespace App\Console\Commands;



use App\Console\Concerns\TracksSchedulerRun;

use App\Services\SchoolReengagementService;

use Illuminate\Console\Command;



class SendSchoolReengagementMessages extends Command

{

    use TracksSchedulerRun;



    protected $signature = 'schools:send-reengagement';



    protected $description = 'Send re-engagement email/SMS to schools that are not active';



    public function handle(SchoolReengagementService $reengagement): int

    {

        return $this->trackSchedulerJob('school_reengagement', function () use ($reengagement) {

            return $reengagement->sendScheduledMessages();

        });

    }

}


