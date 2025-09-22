<?php
namespace App\Console\Commands\ensemble;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class TestUpdateRanking extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ensemble:test-update-ranking';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '測試更新排名';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $cm = "psexec -accepteula -u dsgw -p \"\" python /ensemble/main_api.py Intertwined 1 3";
        $res = shell_exec($cm);
        print_r($res);
    }
}
