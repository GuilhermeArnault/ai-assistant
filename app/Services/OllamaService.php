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
        public function generateResponseComInternet(string $prompt, string $model = 'llama3.1'): string
        {
            $config = new OllamaConfig();
            $config->model = $model;

            $chat = new OllamaChat($config);

            $ferramentaPesquisa = new FunctionInfo(
                'pesquisarNaNet',
                 $this,
                'pesquisarNaNet',
                'Pesquisa na internet por factos atuais ou notícias. Usa isto sempre que te perguntarem algo recente que não saibas.'
            );

            $chat->addTool($ferramentaPesquisa);

            return $chat->generateText($prompt);
        }

    }