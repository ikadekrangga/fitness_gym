/** Shapes returned by the NR Gym API resources (app/Http/Resources). */

export type MembershipStatus = 'active' | 'inactive' | 'cancelled';
export type PaymentMethod = 'cash' | 'transfer' | 'qris';
export type PaymentStatus = 'paid' | 'cancelled' | 'pending';
export type ProductType = 'Membership' | 'Insidentil' | 'Suplemen' | 'Drink';

export interface Category {
    id: number;
    name: string;
    description: string | null;
    products_count?: number;
}

export interface Product {
    id: number;
    category_id: number;
    category?: Category;
    name: string;
    type: ProductType;
    price: number;
    stock: number | null;
    duration: number | null;
    is_active: boolean;
}

export interface Membership {
    id: number;
    customer_id: number;
    customer?: Customer;
    product_id: number;
    product?: Product;
    payment_id: number | null;
    duration: number;
    status: MembershipStatus;
    start_date: string;
    end_date: string;
    days_remaining: number;
}

export interface Customer {
    id: number;
    name: string;
    email: string | null;
    phone: string;
    address: string | null;
    has_portal_account: boolean;
    active_membership?: Membership | null;
    created_at: string;
}

export interface PaymentItem {
    id: number;
    product_id: number;
    product?: Product;
    quantity: number;
    price: number;
    discount_amount: number;
    subtotal: number;
    voucher_code?: string | null;
}

export interface Payment {
    id: number;
    invoice_number: string;
    customer_id: number;
    customer?: Customer;
    payment_method: PaymentMethod;
    subtotal_amount: number;
    discount_amount: number;
    total_amount: number;
    status: PaymentStatus;
    paid_at: string | null;
    created_at: string;
    cashier?: { id: number; name: string } | null;
    cancelled_at: string | null;
    cancel_reason: string | null;
    items?: PaymentItem[];
}

export interface Visit {
    id: number;
    customer_id: number;
    customer?: Customer;
    membership_id: number;
    membership?: Membership;
    check_in_time: string;
    check_out_time: string | null;
    recorded_by?: string | null;
}

export interface StaffUser {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: 'admin' | 'staff' | 'customer';
    is_active: boolean;
}

export type ClaimState = 'available' | 'claimed' | 'sold_out' | 'out_of_stock';

export interface Voucher {
    id: number;
    code: string;
    name: string;
    description: string | null;
    product_id: number | null;
    product?: Product;
    discount_type: 'percent' | 'fixed';
    discount_value: number;
    quota: number;
    claimed_count: number;
    remaining_quota: number;
    claim_start_at: string;
    claim_end_at: string;
    valid_days: number;
    valid_until: string;
    is_active: boolean;
    claim_state?: ClaimState;
}

export interface VoucherClaim {
    id: number;
    voucher?: Voucher;
    status: 'claimed' | 'used' | 'expired';
    claimed_at: string;
    expires_at: string;
    used_at: string | null;
    payment_id: number | null;
}

export interface AppNotification {
    id: string;
    type: string;
    title: string | null;
    message: string | null;
    read_at: string | null;
    created_at: string;
}
