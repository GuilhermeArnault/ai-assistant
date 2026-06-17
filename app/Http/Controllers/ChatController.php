<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Services\OllamaService;
use App\Models\Chat;
use App\Models\Message;
use App\Models\DocumentChunk;

class ChatController extends Controller
{
    public function listModels(OllamaService $ollama)
    {
        $models = $ollama->getModels();
        $names = array_map(function($model) {
            return $model['name'];
        }, $models);
        
        return response()->json($names);
    }


    public function sendMessage(Request $request, OllamaService $ollama)
    {
        $request->validate([ 
            'chat_id' => 'required|exists:chats,id',
            'ask' => 'required|string|max:2000', 
            'modo' => 'required|in:documento,internet,normal',
            'model' => 'required|string',
        ]);

        $ask = $request->input('ask');
        $modo = $request->input('modo');
        $model = $request->input('model');

        $chats = Chat::findOrFail($request->input('chat_id'));
        $user = auth()->user();

        if($user->id !== $chats->user_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try{
            if($modo === 'documento'){
                $vetorAsk = $ollama->generateVector($ask,$model);
                $vetorPostgres = json_encode($vetorAsk);
        
                $documentosRelevantes = DocumentChunk::where('company_id', $user->company_id)
                    ->orderByRaw("embeddings <-> ?::vector", [$vetorAsk])
                    ->limit(5)
                    ->get();
                
                $context = 'Use apenas as seguintes informações para responder:\n';
                foreach($documentosRelevantes as $doc){
                    $context .= "- " . $doc->content . "\n";
                }

                $promptFinal = "Contexto: {$context}\n\nPergunta: {$ask}";
                $responseIA = $ollama->generateResponse($promptFinal, $model);
            }
            else if($modo === 'internet'){
                $responseIA = $ollama->generateResponseWeb($ask, $model);
            }
            else{
                $responseIA = $ollama->generateResponse($ask, $model);
            }

             Message::create([
                'chat_id' => $chats->id,
                'role' => 'user',
                'content' => $ask,
            ]);
            Message::create([
                'chat_id' => $chats->id,
                'role' => 'assistant',
                'content' => $responseIA,
            ]);
        
            return response()->json([
                'response' => $responseIA,
            ]);
        }catch(\Exception $e){
            return response()->json(['error' => 'Failed to get response: ' . $e->getMessage()], 500);
        }
      
    }

}
