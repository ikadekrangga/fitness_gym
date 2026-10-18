<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class MembershipService
{
    /**
     * CREATE MEMBERSHIP
     */
    public function createMembership($customer, $product)
    {
        return DB::transaction(function () use ($customer, $product) {

            return Membership::create([
                'customer_id' => $customer->id,
                'product_id'  => $product->id,
                'duration'    => $product->duration,
                'status'      => 'active',
                'start_date'  => now(),
                'end_date'    => now()->addDays($product->duration),
            ]);
        });
    }


    /**
     * GET ACTIVE MEMBERSHIP
     */
    public function getActiveMembership($customer)
    {
        return Membership::where(
            'customer_id',
            $customer->id
        )
        ->where('status', 'active')
        ->where('end_date', '>', now())
        ->first();
    }

    /**
     * UPDATE EXPIRED MEMBERSHIP
     */
    public function updateExpiredMembership($customer)
    {
        return Membership::where(
            'customer_id',
            $customer->id
        )
        ->where('status', 'active')
        ->where('end_date', '<', now())
        ->update([
            'status' => 'inactive'
        ]);
    }

    /**
     * RENEW MEMBERSHIP
     */
    public function renewMembership($customer, $product)
    {
        return DB::transaction(function () use ($customer, $product) {

            $membership = Membership::where(
                'customer_id',
                $customer->id
            )
            ->where('status', 'active')
            ->first();

            if ($membership) {
                $baseDate = $membership->end_date->isPast() ? now() : $membership->end_date;

                $membership->update([
                    'end_date' => $baseDate->copy()->addDays($product->duration)
                ]);

                return $membership;
            }

            /**
             * IF MEMBERSHIP ALREADY EXPIRED
             */
            return Membership::create([
                'customer_id' => $customer->id,
                'product_id'  => $product->id,
                'duration'    => $product->duration,
                'status'      => 'active',
                'start_date'  => now(),
                'end_date'    => now()->addDays($product->duration),
            ]);
        });
    }

    /**
     * CANCEL MEMBERSHIP
     */
    public function cancelMembership($customer)
    {
        if (!$customer) {
            throw new \Exception(
                'Customer tidak ditemukan!'
            );
        }

        return Membership::where(
            'customer_id',
            $customer->id
        )
        ->where('status', 'active')
        ->update([
            'status' => 'cancelled'
        ]);
    }

    public function getAllMemberships(){
        return Membership::all();
    }
}