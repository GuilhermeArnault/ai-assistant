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
                'content' => "You are a helpful and intelligent assistant. You have access to real-time web search. When asked about recent events, facts, or specific companies, formulate your search query directly."
            ],
            [
                'role' => 'user',
                'content' => $prompt
            ]
        ];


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
            $aiText = $aiMessage['content'] ?? '';

            if(str_contains($aiText, '"name": "searchWeb"')){
                preg_match('/\{.*"name":\s*"searchWeb".*\}/s', $textoDaIA, $matches);

                if(!empty($matches)){
                    $jsonLeak = json_decode($matches[0], true); 

                    if(isset($jsonLeak['parameters']['query'])){
                        $query = $jsonLeak['parameters']['query'];

                        \Log::info("2. The model leaked the tool call in the response content. Extracted query: " . $query);
                        $webResult = $this->searchWeb($query);
                        
                        \Log::info("3. Resultados da Web obtidos via Fallback. A injetar...");
                        
                        $messages = $aiMessage;
                        $messages[] = [
                            'role' => 'tool',
                            'content' => $webResult,
                        ];
                        
                        return $this->finalCall($model, $messages, $onChunk);
                    }
                }

            }



            if(isset($aiMessage['tool_calls']) && count($aiMessage['tool_calls']) > 0){
                $toolCall = $aiMessage['tool_calls'][0]['function'];

                $query = $toolCall['arguments']['query'] ?? $prompt;
                    
                \Log::info("2. A IA pediu para pesquisar na web por: " . $query);
                $webResult = $this->searchWeb($query);
                \Log::info("3. Resultados da Web obtidos. A injetar e enviar de volta para a IA...");
                $messages[] = $aiMessage;
                $messages[] = [
                    'role' => 'tool',
                    'content' => $webResult,
                ];
                return $this->finalCall($model, $messages, $onChunk);
            }

            \Log::info("A IA ignorou a ferramenta e respondeu diretamente.");
        
            $respostaDireta = $aiMessage['content'] ?? 'Error: None answer generated.';


            if (is_callable($onChunk)) {
                $onChunk($respostaDireta);
                return true;
            }

            // Se for pelo Terminal Artisan
            return $respostaDireta;
        }

        public function finalCall($model, $messages, ?callable $onChunk){
            if($onChunk === null){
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
            $textComplete = "";

            while(!$stream->eof()){
                $chunck = $stream->read(1024);
                $lines = explode("\n", $chunck);
                foreach($lines as $line){
                    if(!empty($line)){
                        $data = json_decode($line, true);    

                        if(isset($data['message']['content'])){
                            $content = $data['message']['content'];
                            $textComplete .= $content;
                            if(is_callable($onChunk))
                                $onChunk('content');
                        }
                    }
                }
            }
            return $textComplete;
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
                $searxngURL = env('SEARXNG_URL', 'http://localhost:8080/search');
                if(!$searxngURL){
                    return ('ERROR: Doesn\'t have SEARXNG_URL set in .env');
                }
                $response = Http::timeout(120)->get($searxngURL, [
                    'q' => $query,
                    'format' => 'json',
                    'language' => 'pt-PT',
                ]);
                if($response->failed()){
                    return ('ERROR: Failed to search SEARXNG: ' . $response->body());
                }

                $data = $response->json();

                if(!isset($data['results']) || count($data['results']) === 0){
                    return "No results found for query: " . $query;
                }

                $textResponse = "Search results for query: " . $query . "\n\n";

                $results=array_slice($data['results'], 0, 3);

                foreach($results as $result){
                    $textResponse .= "Title: " . ($result['title'] ?? 'No title') . "\n";
                    $content = $result['content'] ?? $result['parsed_url'] ?? 'No content';
                    $textResponse .= "Content: " . $content . "\n\n";
                }
                Log::info("Pesquisa SearXNG concluída com sucesso.");
                return $textResponse;


            }catch(\Exception $e){
                throw new \Exception("ERROR: Failed to search SEARXNG: " . $e->getMessage());
            }

        }
    }