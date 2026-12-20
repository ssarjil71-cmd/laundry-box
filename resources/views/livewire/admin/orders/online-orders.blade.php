<div>
    <div class="row align-items-center justify-content-between mb-4">
        <div class="col"><h5 class="fw-500 text-white">Online Orders</h5></div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="row g-2 mb-3">
                <div class="col-md-4"><input class="form-control" placeholder="Order number, customer or mobile" wire:model.debounce.300ms="search"></div>
                <div class="col-md-2">
                    <select class="form-select" wire:model="status">
                        <option value="">All statuses</option>
                        <option value="0">Pending</option><option value="1">Processing</option>
                        <option value="2">Ready To Deliver</option><option value="3">Delivered</option><option value="4">Returned</option>
                    </select>
                </div>
                <div class="col-md-3"><input type="date" class="form-control" wire:model="date_from"></div>
                <div class="col-md-3"><input type="date" class="form-control" wire:model="date_to"></div>
            </div>
            <div class="table-responsive">
                <table class="table align-items-center">
                    <thead><tr><th>Order</th><th>Customer</th><th>Mobile</th><th>Date</th><th>Status</th><th>Review</th><th>Total</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td>{{ $order->order_number }}</td><td>{{ $order->customer_name }}</td><td>{{ $order->phone_number }}</td>
                                <td>{{ \Carbon\Carbon::parse($order->order_date)->format('d/m/Y') }}</td>
                                <td>{{ getOrderStatus($order->status, true) }}</td><td>{{ ucfirst($order->online_review_status ?: 'pending') }}</td>
                                <td>{{ getCurrency() }} {{ number_format($order->total, 2) }}</td>
                                <td><a class="btn btn-sm btn-primary" href="{{ route('admin.online_order_details', $order->id) }}">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center">No online orders found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $orders->links() }}
        </div>
    </div>
</div>
