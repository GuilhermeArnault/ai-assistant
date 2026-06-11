<?php
    namespace App\Services;

    use Illuminate\Support\Facades\Http;
    
    use LLPhant\Chat\FunctionInfo\FunctionInfo;
    use LLPhant\Chat\OllamaChat;


    class OllamaService
    {
        protected $baseUrl;

        public function __construct()
        {
            $this->baseUrl = 'http://127.0.0.1:11434/api';
        }

        public function generateResponse(string $prompt, string $model = 'llama3.1'): string
        {
            $response = Http::timeout(120)->post("{$this->baseUrl}/generate", [
                'model' => $model,
                'prompt' => $prompt,
                'stream' => false,
            ]);

            if ($response->successful()) {
                return $response->json('response');
            }

            throw new \Exception("Ollama API error: " . $response->body());
        }

        public function generateVector(string $text)
        {
            $response = Http::timeout(120)->post("{this->baseUrl}/embeddings", [
                'model' => 'nomic-embed-text',
                'prompt' => $text,
            ]);


            if($response->successful()){
                return $response->json('embeddings');
            }
            throw new \Exception("Failed to generate vector: " . $response->body());
        }
    }