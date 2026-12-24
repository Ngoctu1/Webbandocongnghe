@extends('admin.layouts.app')
@section('title', 'Khách hàng')
@section('page_title', 'Danh sách khách hàng')

@section('content')
<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body">
        <form action="{{ route('admin.customers.index') }}" method="GET" class="d-flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="max-width:300px;" placeholder="Tìm tên, email, SĐT...">
            <button class="btn btn-primary btn-sm">Tìm</button>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Họ tên</th>
                        <th>Email / SĐT</th>
                        <th class="text-center">Số đơn</th>
                        <th class="text-end">Đã thanh toán</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $c)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $c->full_name }}</td>
                            <td class="small">{{ $c->email }}<br><span class="text-muted">{{ $c->phone }}</span></td>
                            <td class="text-center">{{ $c->orders_count }}</td>
                            <td class="text-end fw-semibold">{{ vnd($c->total_spent ?? 0) }}</td>
                            <td>
                                <span class="badge {{ $c->status === 1 ? 'bg-success' : 'bg-danger' }}">
                                    {{ $c->status === 1 ? 'Hoạt động' : 'Đã khóa' }}
                                </span>
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('admin.customers.show', $c) }}" class="btn btn-sm btn-outline-primary">Chi tiết</a>
                                @can('customer.lock')
                                    <form action="{{ route('admin.customers.status', $c) }}" method="POST" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $c->status === 1 ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                            {{ $c->status === 1 ? 'Khóa' : 'Mở khóa' }}
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Chưa có khách hàng.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="mt-3">{{ $customers->links() }}</div>
@endsection
