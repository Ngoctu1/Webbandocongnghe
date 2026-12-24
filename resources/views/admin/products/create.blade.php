@extends('admin.layouts.app')
@section('title', 'Thêm sản phẩm')
@section('page_title', 'Thêm sản phẩm mới')

@section('content')
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="alert alert-info small">
            Sản phẩm mới sẽ được tạo ở trạng thái <strong>Đang ẩn</strong>. Sau khi tạo xong, bạn thêm các phiên bản (SKU, màu, cấu hình) và Quản lý đặt giá bán để mở bán.
        </div>

        <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-medium">Tên sản phẩm <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-medium">Danh mục <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}" {{ (string) old('category_id') === (string) $c->id ? 'selected' : '' }}>
                                {{ $c->parent ? $c->parent->name.' → ' : '' }}{{ $c->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-medium">Thương hiệu <span class="text-danger">*</span></label>
                    <input type="text" name="brand" value="{{ old('brand') }}" class="form-control" placeholder="Apple, Samsung, ASUS..." required>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-medium">Bảo hành (tháng)</label>
                    <input type="number" name="warranty_months" value="{{ old('warranty_months', 12) }}" min="0" max="120" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-medium">Upload ảnh sản phẩm (tối đa 2MB)</label>
                    <input type="file" name="thumbnail_file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-medium">Hoặc dán Link ảnh (URL)</label>
                    <input type="url" name="thumbnail_url" value="{{ old('thumbnail_url') }}" class="form-control" placeholder="https://...">
                </div>

                <div class="col-12">
                    <label class="form-label fw-medium">Mô tả sản phẩm</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea>
                </div>

                <div class="col-12">
                    <label class="form-label fw-medium">Thông số kỹ thuật</label>
                    <div id="specsContainer" class="d-grid gap-2 mb-2">
                        @for($i = 0; $i < 3; $i++)
                            <div class="row g-2">
                                <div class="col-4"><input type="text" name="spec_keys[]" class="form-control form-control-sm" placeholder="Tên thông số (VD: Chip)"></div>
                                <div class="col-8"><input type="text" name="spec_values[]" class="form-control form-control-sm" placeholder="Giá trị (VD: Apple M3)"></div>
                            </div>
                        @endfor
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addSpecRow()">+ Thêm dòng thông số</button>
                </div>

                <div class="col-12 pt-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Lưu & Tiếp tục thêm phiên bản</button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Hủy</a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function addSpecRow() {
    const row = document.createElement('div');
    row.className = 'row g-2';
    row.innerHTML = `<div class="col-4"><input type="text" name="spec_keys[]" class="form-control form-control-sm" placeholder="Tên thông số"></div>
                     <div class="col-8"><input type="text" name="spec_values[]" class="form-control form-control-sm" placeholder="Giá trị"></div>`;
    document.getElementById('specsContainer').appendChild(row);
}
</script>
@endpush
