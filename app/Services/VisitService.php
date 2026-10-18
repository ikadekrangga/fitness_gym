<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Customer;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use App\Services\MembershipService;

class VisitService
{
    protected $membershipService;

    public function __construct(MembershipService $membershipService)
    {
        $this->membershipService = $membershipService;
    }

    public function createVisit($customer, $membership)
    {
        return Visit::create([
            'customer_id' => $customer->id,
            'membership_id' => $membership->id,
            'check_in_time' => now()
        ]);
    }

    public function checkIn($customerId)
    {
        $customer = Customer::find($customerId);

        if(!$customer){
            throw new \Exception('Customer Tidak Ditemukan!');
        }

        $membership = $this->membershipService->getActiveMembership($customer);

        if(!$membership){
            throw new \Exception('Customer Tidak Memiliki Membership Aktif!');
        }

        return Visit::create([
            'customer_id' => $customer->id,
            'membership_id' => $membership->id,
            'check_in_time' => now()
        ]);
        
    }

    public function getTodayVisit(){
        return Visit::whereDate('check_in_time', today())->with(['customer', 'membership.product'])->latest('id')->get();
    }

    public function getTodayVisitCount(){
        return Visit::whereDate('check_in_time', today())->count();
    }

    public function getCustomerVisitHistory($customerId){
        return Visit::where('customer_id', $customerId)->get();
    }


}