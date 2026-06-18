<?php
    namespace App\Services\Rag;

    use Smalot\PdfParser\Parser as PdfParser;
    use PhpOffice\PhpWord\IOFactory as WordIOFactory;
    use Illuminate\Support\Facades\Log;

    class TextExtractorService
    {
        public function extract(string $filePath, string $mimeType) : string
        {
            return match(true)
            {
                $mimeType === 'application/pdf' => $this->extractFromPdf($filePath),
                $mimeType === 'text/plain' => $this->extractFromText($filePath),
                $mimeType === 'text/markdown' => $this->extractFromText($filePath),
                str_contains($mimeType, 'wordprocessingml.document') => $this->extractFromDocx($filePath),
                str_contains($mimeType, 'msword') => $this->extractFromDocx($filePath),
                default => throw new \InvalidArgumentException("Unsupported MIME type: $mimeType")  
            };
        }

        function extractFromPdf(string $filePath) : string
        {
            try {
                $parser = new PdfParser();
                $pdf = $parser->parseFile($filePath);
                
                return $pdf->getText();
            } catch (\Exception $e) {
                Log::error("Failed to extract text from PDF: " . $e->getMessage());
                return '';
            }
        }

        function extractFromText(string $filePath) : string
        {
            try {
                $content = file_get_contents($filePath);

                if(!content){
                    throw new \Exception("Failed to read text file: $filePath");
                }

                if(!mb_check_encoding($content, 'UTF-8')){
                    $content = mb_convert_encoding($content, 'UTF-8', 'auto');
                }

                return $content;
            } catch (\Exception $e) {
                Log::error("Failed to extract text from text file: " . $e->getMessage());
                return '';
            }
        }

        function extractFromDocx(string $filePath) : string
        {
            try {
                $parser = WordIOFactory::load($filePath);
                $text = '';

                foreach ($parser->getSections() as $section) {
                    foreach ($section->getElements() as $element) {
                        if(method_exists($element, 'getText'))
                        {
                            $text .= $element->getText() . "\n";
                        }elseif(method_exists($element, 'getElements')){
                            foreach($element->getElements()as childE){
                                if(method_exists($childE, 'getText'))
                                    $text .= $childE->getText() . "\n";
                            }
                        }
                    }

                }
                return $text;
            } catch (\Exception $e) {
                throw new \Exception("Failed to extract text from Word document: " . $e->getMessage());
            }
        }
    }
?>