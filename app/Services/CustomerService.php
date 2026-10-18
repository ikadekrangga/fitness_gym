<?php

namespace App\Services;

use App\Models\Customer;

class CustomerService{

    public function findCustomer($customerId){
        return Customer::findOrFail($customerId);
    }

    public function createCustomer($data){
        return Customer::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'address' => $data['address']
        ]);
    }

    public function updateCustomer($customer, $data){
        $customer->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'address' => $data['address']
        ]);
        return $customer;
    }

    public function deleteCustomer($customer){
        return $customer->delete();
    }

    public function getCustomerList(){
        return Customer::all();
    }
}