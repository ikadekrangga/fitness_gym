<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerService;
use App\Helpers\ApiResponse;

use Illuminate\Http\Request;

class CustomerController extends Controller
{
    protected $customerService;

    public function __construct(CustomerService $customerService){
        $this->customerService = $customerService;
    }

    public function createCustomer(Request $request){
        try{
            $request->validate([
                'name' => 'required',
                'email' => 'required|email|unique:customers,email',
                'phone' => 'required|unique:customers,phone',
                'address' => 'required'
            ]);

            $customer = $this->customerService->createCustomer($request->all());

            return ApiResponse::success(
                $customer,
                'Customer created successfully!',
                201
            );
        }catch(\Illuminate\Validation\ValidationException $e){
            return ApiResponse::error(
                'Validation failed',
                422,
                $e->errors()
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Customer creation failed',
                400,
                $e->getMessage()
            );
        }
    }

    public function getCustomers(Request $request){
        try{
            $customer = $this->customerService->getCustomerList();

            return ApiResponse::success(
                $customer,
                'Customer list retrieved successfully!',
                200
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Customer list retrieval failed',
                400,
                $e->getMessage()
            );
        }
    }

    public function updateCustomer(Request $request, $id){
        try{
            $request->validate([
                'name' => 'required',
                'email' => 'required|email|unique:customers,email,'.$id,
                'phone' => 'required|unique:customers,phone,'.$id,
                'address' => 'required'
            ]);

            $customer = $this->customerService->updateCustomer(Customer::findOrFail($id), $request->all());

            return ApiResponse::success(
                $customer,
                'Customer updated successfully!',
                200
            );
        }catch(\Illuminate\Validation\ValidationException $e){
            return ApiResponse::error(
                'Validation failed',
                422,
                $e->errors()
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Customer update failed',
                400,
                $e->getMessage()
            );
        }
    }

    public function deleteCustomer(Request $request, $id){
        try{
            $customer = $this->customerService->deleteCustomer(Customer::findOrFail($id));

            return ApiResponse::success(
                $customer,
                'Customer deleted successfully!',
                200
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Customer deletion failed',
                400,
                $e->getMessage()
            );
        }
    }

    public function getCustomer(Request $request, $id){
        try{
            $customer = $this->customerService->findCustomer($id);

            return ApiResponse::success(
                $customer,
                'Customer found successfully!',
                200
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Customer not found',
                404,
                $e->getMessage()
            );
        }
    }
}
