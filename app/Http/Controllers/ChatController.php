<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Services\OllamaService;
use App\Models\Chat;
use App\Models\Message;
use App\Models\DocumentChunk;

class ChatController extends Controller
{
    public function sendMessage(Request $request, OllamaService $ollama)
    {
        $request->validate([ 
            'chat_id' => 'required| exists:chat,id',
            'ask' => 'required|string|max:2000', 
            'modo' => 'required|in:documento,internet,normal',
        ]);

        $ask = $request->input('ask');
        $modo = $request->input('modo');
        $chat = Chat::findOrFail($request->input('chat_id'));
        $user = auth()->user();

        if($user->id !== $chat->user_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try{
            if($modo === 'documento'){
                $vetorAsk = $ollama->generateVector($ask);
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
                $responseIA = $ollama->generateResponse($promptFinal);
            }
            else if($modo === 'internet'){
                $responseIA = $ollama->generateResponseWeb($ask);
            }
            else{
                $responseIA = $ollama->generateResponse($ask);
            }

             Message::create([
                'chat_id' => $chat->id,
                'role' => 'user',
                'content' => $ask,
            ]);
            Message::create([
                'chat_id' => $chat->id,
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
