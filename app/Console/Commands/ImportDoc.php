<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\OllamaService;
use App\Models\DocumentChunk;
use Illuminate\Support\Facades\Storage;

class ImportDoc extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rag:doc {file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Read documents and split them into chunks for RAG (Retrieval-Augmented Generation)';

    /**
     * Execute the console command.
     */
    public function handle(OllamaService $ollamaService)
    {
        $fileName = $this->argument('file');

        if(!file_exists($fileName)) {
            $this->error("File not found: {$fileName}");
            return;
        }

        $this->info("Reading file: {$fileName}");
        $completeText = file_get_contents($fileName);

        $splitText = wordwrap($completeText, 1000, "\n\n", true);

        $pieces = explode("\n\n", $splitText);
        $pieces = array_map('trim', $pieces);

        $progressBar = $this->output->createProgressBar(count($pieces));
        $progressBar->start();


        foreach ($pieces as $piece) {
            if(strlen($piece) < 15) continue;

            $vector = $ollamaService->generateVector($piece);

            DocumentChunk::create([
                'company_id' => 1, // Adjust this as needed
                'content' => $piece,
                'embeddings' => json_encode($vector),
            ]);
            $progressBar->advance();
        }
        $progressBar->finish();
        $this->newLine(2);
        $this->info("Document imported and split into chunks successfully.");
    }
}
