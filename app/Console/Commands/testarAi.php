<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\OllamaService;

class testarAi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ai:testar {ask} {--model=nemotron3:33b} {--net}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Testar a ligacao ao modelo local';

     /**
     * Create a new command instance.
     */


    /**
     * Execute the console command.
     */
    public function handle(OllamaService $ollamaService)
    {
        $ask = $this->argument('ask');
        $model = $this->option('model');
        $useWeb = $this->option('net');

        $this->info("A usar o modelo: " . $model);

        if($useWeb){
            $this->info("A usar pesquisa na internet");
        }


        $timeBegin = microtime(true);

        try{
            if($useWeb){
                $response = $ollamaService->generateResponseWeb($ask, $model);
            } else {
                $response = $ollamaService->generateResponse($ask, $model);
            }
            $timeEnd = microtime(true) - $timeBegin;

            $this->newLine();
            $this->info("Resposta em :" . round($timeEnd, 2) . "segundos");
            $this->line($response);

        }
        catch(\Exception $e){
            $this->error("Erro: " . $e->getMessage());
        }
    }
}
