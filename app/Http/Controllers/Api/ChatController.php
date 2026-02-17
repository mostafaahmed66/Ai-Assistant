<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use App\Services\AiIntentService;
use App\Services\ProductSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function handle(
        Request $request,
        AiIntentService $aiService,
        ProductSearchService $searchService
    ) {
        $request->validate([
            'message' => 'required|string',
            'session_id' => 'nullable|string'
        ]);

        $sessionId = $request->session_id ?? Str::uuid();

        $session = ChatSession::firstOrCreate(
            ['session_id' => $sessionId]
        );

        // الموديل بيجيب الداتا
        $aiResult = $aiService->extractFilters($request->message);

        // لو اللمت خلص او الخدمه وقعت يجيلو الايرور ده
        if (!$aiResult['success'] && $aiResult['error'] === 'api_connection_failed') {
            return response()->json([
                'success' => false,
                'session_id' => $sessionId,
                'message' => 'عذراً، حدث خطأ في الاتصال بالخدمة. برجاء المحاولة مرة أخرى.',
                'error_type' => 'api_error',
                'products' => []
            ], 503);
        }
        //لو لسا اول مره في الشات 
            if (!$request->session_id) {
    return response()->json([
        'success' => true,
        'session_id' => $sessionId,
        'message' => 'أهلاً بيك 👋 تحب تدور على إيه؟',
        'suggested_messages' => [
            'أكتر 3 بناطيل توب ريتيد',
            'أفضل 3 هودي شتوي',
            'تيشيرتات أقل من 500 جنيه'
        ],
        'products' => []
    ]);
}

        // لو اليوزر بعت ريكويست مش واضح
        if (!$aiResult['success'] && $aiResult['error'] === 'unclear_request') {
            return response()->json([
                'success' => false,
                'session_id' => $sessionId,
                'message' => 'طلبك غير واضح. من فضلك حدد ما تريده بشكل أوضح. مثال: "عايز تيشيرت كاجوال بـ 800 جنيه"',
                'error_type' => 'unclear_request',
                'products' => [],
                'suggestions' => [
                    'حدد نوع المنتج (تيشيرت، هودي، جاكيت، إلخ)',
                    'حدد السعر المناسب',
                    'حدد الستايل (كاجوال، رسمي، رياضي)'
                ]
            ], 200);
        }

        //لو في اي ايرور مش مفهموم
        if (!$aiResult['success']) {
            return response()->json([
                'success' => false,
                'session_id' => $sessionId,
                'message' => 'عذراً، حدث خطأ في النظام. برجاء المحاولة مرة أخرى.',
                'error_type' => 'system_error',
                'products' => []
            ], 500);
        }

// هنا عشان الشات يفضل فاكر هو اليوزر بيكلمه في اي و كان بيدور علي اي
        $context = is_array($session->context) ? $session->context : [];
        $filters = array_merge($context, $aiResult['filters']);

        $session->update([
            'context' => $filters
        ]);


        $searchResult = $searchService->search($filters);
      //  dd($searchResult);

        //لو مفبش طلبات موجوده حسب  الريكويست
        if (!$searchResult['has_results']) {
            return response()->json([
                'success' => false,
                'session_id' => $sessionId,
                'message' => 'عذراً، لم نجد منتجات تطابق طلبك. جرب تغيير المواصفات أو السعر.',
                'error_type' => 'no_results',
                'filters' => $filters,
                'products' => []
            ], 200);
        }

        // لو مفيش استوك للريكويست
        if ($searchResult['all_out_of_stock']) {
            return response()->json([
                'success' => false,
                'session_id' => $sessionId,
                'message' => 'عذراً، المنتجات المطابقة لطلبك غير متوفرة حالياً في المخزون. جرب منتجات أخرى أو تحقق لاحقاً.',
                'error_type' => 'out_of_stock',
                'filters' => $filters,
                'products' => [],
                'total_found' => $searchResult['total_found']
            ], 200);
        }




        return response()->json([
            'success' => true,
            'session_id' => $sessionId,
            'message' => "تم العثور على {$searchResult['in_stock_count']} منتج متاح",
            'filters' => $filters,
            'products' => $searchResult['products'],
            'metadata' => [
                'total_found' => $searchResult['total_found'],
                'in_stock' => $searchResult['in_stock_count'],
                'out_of_stock' => $searchResult['out_of_stock_count'],
                'confidence' => $aiResult['confidence']
            ]
        ], 200);
    }
}
