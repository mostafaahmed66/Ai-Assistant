<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiIntentService
{
    /**
     * Extract filters from user message with error handling
     *
     * @return array ['success' => bool, 'filters' => array, 'confidence' => string, 'error' => string|null]
     */
    public function extractFilters(string $message): array
    {
        //تعرف الموديل ال هنشغل عليه
        try {
            $response = Http::timeout(10)->withHeaders([
                'Content-Type' => 'application/json',
            ])->post(
                //لو محتاج تغير المووديل نفسه
                'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . env('GEMINI_API_KEY'),
                [
                    "contents" => [
                        [
                            "parts" => [
                                ["text" => $this->buildPrompt($message)]
                            ]
                        ]
                    ],
                    "generationConfig" => [
                        "temperature" => 0,
                        "response_mime_type" => "application/json"
                    ]
                ]
            );


//لو الموديل ضرب
            if (!$response->successful()) {
                Log::error('Gemini API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

                return [
                    'success' => false,
                    'filters' => [],
                    'confidence' => 'error',
                    'error' => 'api_connection_failed',
                    'debug' => $response->body(),
                ];
            }
            //بجمع الكلام ال اتبعت و نحوله json

            $text = $response['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
            $decoded = json_decode(trim($text), true);

            if (!is_array($decoded)) {
                return [
                    'success' => false,
                    'filters' => [],
                    'confidence' => 'error',
                    'error' => 'invalid_response'
                ];
            }


            $confidence = $decoded['confidence'] ?? 'low';

            if ($confidence === 'unclear') {
                return [
                    'success' => false,
                    'filters' => [],
                    'confidence' => 'unclear',
                    'error' => 'unclear_request'
                ];
            }

            //طلع الريكوست المطلوب
            $allowed = ['category', 'min_price', 'max_price', 'style', 'color'];
            $filters = array_intersect_key($decoded, array_flip($allowed));

            //امسح الريكوست الفاضي
            $filters = array_filter($filters, function($value) {
                return !empty($value);
            });

            return [
                'success' => true,
                'filters' => $filters,
                'confidence' => $confidence,
                'error' => null
            ];

        } catch (Exception $e) {
            Log::error('AI Service Exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'filters' => [],
                'confidence' => 'error',
                'error' => 'system_error'
            ];
        }
    }

    // هنا البرومبت بقا ال بيتبعت للموديل
    private function buildPrompt(string $message): string
    {
        return "
You are an AI assistant that extracts product search filters from user messages in Arabic or English.

**IMPORTANT INSTRUCTIONS:**

1. **Confidence Assessment:**
   - If the request is CLEAR and specific, set \"confidence\": \"high\"
   - If the request has SOME details but is vague, set \"confidence\": \"medium\"
   - If the request is TOO VAGUE or UNCLEAR (like \"عايز حاجة\", \"أي حاجة\", \"شوف\"), set \"confidence\": \"unclear\"

2. **Filter Extraction Rules:**
   - **Price:**
     - \"تحت 800\" / \"under 800\" / \"بـ 800\" → max_price: 800
     - \"فوق 500\" / \"above 500\" / \"أكتر من 500\" → min_price: 500
     - \"من 500 لـ 800\" → min_price: 500, max_price: 800

   - **Style:**
     - \"كاجوال\" / \"casual\" / \"عادي\" → style: \"casual\"
     - \"رسمي\" / \"formal\" / \"شيك\" → style: \"formal\"
     - \"رياضي\" / \"sport\" / \"سبورت\" → style: \"sport\"

   - **Category:**
     - \"تيشيرت\" / \"t-shirt\" / \"تي شيرت\" → category: \"t-shirt\"
     - \"هودي\" / \"hoodie\" → category: \"hoodie\"
     - \"جاكيت\" / \"jacket\" → category: \"jacket\"
     - \"حذاء\" / \"shoes\" / \"جزمة\" → category: \"shoes\"
     - \"بنطلون\" / \"pants\" → category: \"pants\"

   - **Color:**
     - Detect colors in Arabic (أحمر، أزرق، أسود، أبيض، etc.)
     - Detect colors in English (red, blue, black, white, etc.)

3. **Output Format:**
   Return ONLY valid JSON with these exact field names:
   {
     \"confidence\": \"high\" | \"medium\" | \"unclear\",
     \"category\": \"string\" (optional),
     \"min_price\": number (optional),
     \"max_price\": number (optional),
     \"style\": \"string\" (optional),
     \"color\": \"string\" (optional)
   }

**Examples:**

Input: \"عايز تيشيرت كاجوال بـ 800 جنيه\"
Output: {\"confidence\": \"high\", \"category\": \"t-shirt\", \"style\": \"casual\", \"max_price\": 800}

Input: \"عايز حاجة\"
Output: {\"confidence\": \"unclear\"}

Input: \"محتاج هودي\"
Output: {\"confidence\": \"high\", \"category\": \"hoodie\"}

**User Message:**
\"$message\"

**Your Response (JSON only):**
";
    }
}

