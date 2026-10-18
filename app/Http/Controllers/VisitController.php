<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Models\Customer;
use App\Models\Visit;
use App\Models\Product;
use App\Services\VisitService;

use Illuminate\Http\Request;

class VisitController extends Controller
{
    protected $visitService;

    public function __construct(VisitService $visitService){
        $this->visitService = $visitService;
    }
    
    public function getTodayVisit(Request $request){
        try{
            $result =  $this->visitService->getTodayVisit();

            return ApiResponse::success(
                $result,
                'Today visit retrieved successfully!',
                200
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Failed to retrieve today visit',
                400,
                $e->getMessage()
            );
        }
    }

    public function getTodayVisitorCount(Request $request){
        try{
            $result =  $this->visitService->getTodayVisitCount();

            return ApiResponse::success(
                $result,
                'Today visitor count retrieved successfully!',
                200
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Failed to retrieve today visitor count',
                400,
                $e->getMessage()
            );
        }
    }

    public function getCustomerVisitHistory(Request $request)
    {
        try {
            // 1. Perbaiki struktur try (tidak pakai kurung)
            $validated = $request->validate([
                'customer_id' => 'required|exists:customers,id'
            ]);

            $result = $this->visitService->getCustomerVisitHistory(
                $validated['customer_id']
            );

            return ApiResponse::success(
                $result,
                'Customer visit history retrieved successfully!',
                200
            );

        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve customer visit history',
                400,
                $e->getMessage()
            );
        }
    }
}
