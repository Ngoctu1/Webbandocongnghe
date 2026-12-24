@extends('admin.layouts.app')
@section('title', 'Nhân sự & Phân quyền')
@section('page_title', 'Quản lý nhân viên & Bảng quyền')

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">Tạo tài khoản nội bộ mới</h6>
                <form action="{{ route('admin.staff.store') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Họ tên *</label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Email *</label>
                        <input type="email" name="email" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Số điện thoại *</label>
                        <input type="tel" name="phone" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Vai trò *</label>
                        <select name="role" class="form-select form-select-sm">
                            <option value="staff">Nhân viên (staff)</option>
                            <option value="manager">Quản lý (manager)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Mật khẩu *</label>
                        <input type="password" name="password" minlength="8" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Tạo tài khoản</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-2">Ma trận quyền hạn theo vai trò</h6>
                <p class="small text-muted mb-3">Phân quyền được ánh xạ trực tiếp qua cột <code>users.role</code> để tinh gọn CSDL.</p>
                <div class="small">
                    <div class="fw-semibold mb-1">Nhân viên (staff):</div>
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        @foreach($staffPermissions as $p)
                            <span class="badge bg-light text-dark border">{{ $p }}</span>
                        @endforeach
                    </div>
                    <div class="fw-semibold mb-1">Quản lý (manager):</div>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($managerPermissions as $p)
                            <span class="badge bg-primary-subtle text-primary">{{ $p }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-0">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Nhân sự</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                            <th class="text-end pe-3">Cập nhật</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($staffMembers as $s)
                            <tr>
                                <form action="{{ route('admin.staff.update', $s) }}" method="POST">
                                    @csrf @method('PUT')
                                    <td class="ps-3">
                                        <input type="text" name="full_name" value="{{ $s->full_name }}" class="form-control form-control-sm mb-1" required>
                                        <div class="d-flex gap-1">
                                            <input type="email" name="email" value="{{ $s->email }}" class="form-control form-control-sm" required>
                                            <input type="tel" name="phone" value="{{ $s->phone }}" class="form-control form-control-sm" required>
                                        </div>
                                    </td>
                                    <td>
                                        <select name="role" class="form-select form-select-sm">
                                            <option value="staff" {{ $s->roleCode() === 'staff' ? 'selected' : '' }}>Nhân viên</option>
                                            <option value="manager" {{ $s->roleCode() === 'manager' ? 'selected' : '' }}>Quản lý</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="1" {{ $s->status === 1 ? 'selected' : '' }}>Hoạt động</option>
                                            <option value="0" {{ $s->status === 0 ? 'selected' : '' }}>Khóa</option>
                                        </select>
                                    </td>
                                    <td class="text-end pe-3 text-nowrap">
                                        <button type="submit" class="btn btn-sm btn-primary">Lưu</button>
                                </form>
                                @if($s->id !== auth()->id())
                                    <form action="{{ route('admin.staff.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa tài khoản này?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Xóa</button>
                                    </form>
                                @endif
                                    </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
