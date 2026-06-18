<?php
namespace App\Services\Rag;

use Cloudstudio\Ollama\Facades\Ollama;
use Illuminate\Support\Facades\Log;

class EmbeddingService
{
    public function __construct(private string $model = 'nomic-embed-text'){}

    public function embedBatch(array $texts):array
    {
        return array_map(fn($text) => $this->embed($text), $texts);
    }

    public function embed(string $text): array
    {
        $text = trim($text);

        if($text === ""){
            throw new \InvalidArgumentException("Cannot embed empty text.");
        }
        try{
            $response = Ollama::embeddings($this->model, $text);            
        }
        catch(\Exception $e){
            Log::error("Failed to generate embeddings: " . $e->getMessage());
            throw new \RuntimeException("Failed to generate embeddings.");
        }

        $vector = $response['embeddings'] ?? $response['embedding'] ?? null;

        if(!is_array($vector) || empty($vector)){
            Log::error("Unexpected embedding response format: " . json_encode($response));
            throw new \RuntimeException("Unexpected embedding response format.");
        }
        return $vector;
    }

    public function model(): string
    {
        return $this->model;
    }
}

?>