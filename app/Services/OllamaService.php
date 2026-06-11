<?php
    namespace App\Services;

    use Illuminate\Support\Facades\Http;
    use Illuminate\Support\Facades\Log;

    use LLPhant\Chat\FunctionInfo\FunctionBuilder;
    use LLPhant\Chat\OllamaChat;
    use LLPhant\OllamaConfig;
    use LLPhant\Chat\Message;
    use LLPhant\Chat\Enums\ChatRole;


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
            $response = Http::timeout(120)->post("{$this->baseUrl}/embeddings", [
                'model' => 'nomic-embed-text',
                'prompt' => $text,
            ]);


            if($response->successful()){
                return $response->json('embeddings');
            }
            throw new \Exception("Failed to generate vector: " . $response->body());
        }

        public function generateResponseWeb(string $prompt, string $model = 'llama3.1', callable $onChunk = null): string
        {
            $messages = [
            [
                'role' => 'system',
                'content' => "You are a helpful assistant. You have access to a tool that allows you to search the web in real time for up-to-date information, news, or facts. ALWAYS use this tool when the user asks about recent events, data you're unsure about, or asks you to look something up on the web."
            ],
            [
                'role' => 'user',
                'content' => $prompt
            ]];

            $response = Http::timeout(120)->post("{$this->baseUrl}/chat", [
                'model' => $model,
                'messages' => $messages,
                'stream' => false,
                'tools' => [
                    [
                        'type' => 'function',
                        'function' => [
                            'name' => 'searchWeb',
                            'description' => 'Real-time web search for up-to-date information, news, or facts. ALWAYS use this tool when the user asks about recent events, data you\'re unsure about, or asks you to look something up on the web.',
                            'parameters' => [
                                'type' => 'object',
                                'properties' => [
                                    'query' => [
                                        'type' => 'string',
                                        'description' => 'The exact term or question to be searched on the search engine.',
                                    ],
                                ],
                                'required' => ['query'],
                            ],
                        ]
                    ]
                ],
            ]);

            if ($response->failed()){
                throw new \Exception("Ollama API error: " . $response->body());
            }

            $aiMessage = $response->json('message');


            \Log::info('1. Resposta do modelo Ollama recebida.', ['ai_message' => $aiMessage]);
            if(isset($aiMessage['tools_calls']) && count($aiMessage['tools_calls']) >0){
                $toolCall = $aiMessage['tools_calls'][0]['function'];

                $query = $toolCall['arguments']['query'] ?? $prompt;
                    
                \Log::info("2. A IA pediu para pesquisar na web por: " . $searchQuery);
                $webResult = $this->searchWeb($searchQuery);
                \Log::info("3. Resultados da Web obtidos. A injetar e enviar de volta para a IA...");
                $messages[] = $aiMessage;
                $messages[] = [
                    'role' => 'tool',
                    'content' => $webResult,
                ];
                return $this->finalCall($model, $messages, $onChunk);
            }

            \Log::info("A IA ignorou a ferramenta e respondeu diretamente.");
        
            $respostaDireta = $aiMessage['content'] ?? 'Erro: Nenhuma resposta gerada.';

            // Se estivermos no modo Web/Streaming
            if (is_callable($onChunk)) {
                $onChunk($respostaDireta);
                return true;
            }

            // Se for pelo Terminal Artisan
            return $respostaDireta;
        }

        public function finalCall($model, $messages, ?callable $onChunk){
            if($onChunk !== null){
                $finalResponse = Http::timeout(120)->post("{$this->baseUrl}/chat", [
                    'model' => $model,
                    'messages' => $messages,
                    'stream' => false,
                ]);
                return $finalResponse->json('message')['content'] ?? '';
            }
            $response = Http::withOptions(['stream' => true])->timeout(120)->post("{$this->baseUrl}/chat", [
                'model' => $model,
                'messages' => $messages,
                'stream' => true,
            ]);

            $stream = $response->toPsrResponse()->getBody();

            while(!$stream->eof()){
                $chunck = $stream->read(1024);
                $lines = explode("\n", $chunck);
                foreach($lines as $line){
                    if(!empty($line)){
                        $data = json_decode($line, true);    

                        if(isset($data['message']['content'])){
                            $content = $data['message']['content'];
                            if(is_callable($onChunk))
                                $onChunk('content');
                        }
                    }
                }
            }
            return true;
        }
        

        /**
        * Pesquisa na internet em tempo real para obter informações atualizadas, notícias ou factos.
        * Usa SEMPRE esta ferramenta quando o utilizador perguntar sobre eventos recentes, dados que não tens a certeza, ou pedir para procurar na web.
        *
        * @param string $query O termo exato ou pergunta a ser pesquisada no motor de busca.
        */
        public function searchWeb(string $query): string
        {
            Log::info("A pesquisar na internet por: " . $query);
            try{ 
                $apiKey = env('TAVILY_API_KEY');
                if(!$apiKey){
                    return ('ERROR: Doesn\'t have TAVILY_API_KEY set in .env');
                }
                $response = Http::get("https://api.tavily.com/search", [
                    'api_key' => $apiKey,
                    'query' => $query,
                    'search_depth' => 'basic',
                    'max_results' => 3,
                ]);
                if($response->failed()){
                    return ('ERROR: Failed to search Tavily: ' . $response->body());
                }

                $data = $response->json();
                $textResponse = "Search results for '{$query}':\n\n";

                if(isset($data['results'])){
                    foreach($data['results'] as $result){
                        $textResponse .= "- Title: " . $result['title'] . "\n";
                        $textResponse .= "Content: " . $result['content'] . "\n\n";
                    }
                }
                else{
                    $textResponse .= "No results found.";
                }

                return $textResponse;


            }catch(\Exception $e){
                throw new \Exception("ERROR: Failed to search Tavily: " . $e->getMessage());
            }

        }
    }