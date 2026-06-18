<?php
namespace App\Services\Rag;



class ChunkingService
{
    public function __construct($chunkSize = 1000, $overlap = 150){}


    public function chunk(string $text) : array
    {
        $text = $this->normalizeText($text);

        if(mb_strlen($text) <= $this->chunkSize){
            return [$text];
        }

        $paragraphs = preg_split('/\n{2,}/', $text);
        $paragraphs = array_values(array_filter(array_map('trim', $paragraphs)));
        $chunks = [];
        $currentChunk = "";

        foreach($paragraphs as $paragraph)
        {
            // If the paragraph itself is too long, we need to split it further
            if(mb_strlen($paragraph) > $this->chunkSize)
            {
                if($currentChunk !== "")
                {
                    $chunks[] = trim($currentChunk);
                    $currentChunk = "";
                }
                $chunks = array_merge($chunks, $this->splitLongParagraph($paragraph));
                continue;
            }
            $candidate = $currentChunk === "" ? $paragraph : $currentChunk . "\n\n" . $paragraph;

            if(mb_strlen($candidate) > $this->chunkSize)
            {
                $chunks[] = trim($currentChunk);
                $currentChunk = $this->getOverlapTail($paragraph) . "\n\n" . $paragraph;
            }else{
                $currentChunk = $candidate;
            }
        }
        if($currentChunk !== "")
            $chunks[] = trim($currentChunk);
        
        return array_values(array_filter(fn($chunk) => mb_strlen($chunk) > 0, $chunks));
        
    }
    private function splitLongParagraph(string $paragraph) : array
    {
        $sentences = preg_split('/(?<=[.?!])\s+/', $paragraph);
        $chunks = [];
        $currentChunk = "";
        foreach($sentences as $sentence){
            $candidate = $currentChunk === "" ? $sentence : $currentChunk . " " . $sentence;

            if(mb_strlen($candidate) > $this->chunkSize){
                if($currentChunk !== "")
                    $chunks[] = trim($currentChunk);

                if(mb_strlen($sentence) > $this->chunkSize)
                {
                    $chunks = array_merge($chunks, mb_str_split($sentence, $this->chunkSize));
                    $currentChunk = "";
                }else{
                    $currentChunk = $sentence;
                }
            }else{
                $currentChunk = $candidate;
            }
        }
        if($currentChunk !== "")
            $chunks[] = trim($currentChunk);

        return $chunks;
    }

    private function getOverlapTail(string $text): string
    {
        if(mb_strlen($text) <= $this->overlap){
            return $text;
        }
        return mb_substr($text, -$this->overlap);
    }

    private function normalizeText(string $text): string
    {
        //Remove tabulacoes quebras de linha excessivas
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        return trim($text);

    } 

}

?>