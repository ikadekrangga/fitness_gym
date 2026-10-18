<?php

namespace App\Http\Controllers;
use App\Services\CheckInService;
use App\Helpers\ApiResponse;

use Illuminate\Http\Request;

class CheckInController extends Controller
{

    protected $checkInService;
    public function __construct(CheckInService $checkInService){
        $this->CheckInService = $checkInService;
        
    }

    public function checkIn(Request $request){

        try{$validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'product_id' => 'required|exists:products,id',
            'payment_method' => 'required|in:cash,card',
            'action' => 'required|in:register_membership,renew_membership,cancel_membership'
        ]);

        $result = $this->CheckInService->checkIn(
            $validated['customer_id'],
            $validated['product_id'],
            $validated['payment_method'],
            $validated['action']
        );
            return ApiResponse::success(
                $result,
                'Check-in successful!',
                200
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Check-in failed',
                400,
                $e->getMessage()
            );
        }
    }
}
