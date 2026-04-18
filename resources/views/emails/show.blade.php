@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-2">
                            <li class="breadcrumb-item">
                                <a href="{{ route('dashboard') }}" class="text-decoration-none">
                                    <i class="fas fa-home me-1"></i>Dashboard
                                </a>
                            </li>
                            <li class="breadcrumb-item active">Sales Order Draft #{{ $soDraft->id }}</li>
                        </ol>
                    </nav>
                    <h1 class="h3 mb-1 fw-bold text-emerald">
                        <i class="fas fa-file-invoice me-2"></i>Edit Sales Order Draft
                    </h1>
                    <p class="text-muted mb-0">Review extracted data and complete manual fields</p>
                </div>
                
                <div class="d-flex gap-2">
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Validation Errors Alert -->
    @if(!empty($validationErrors))
        <div class="alert alert-warning mb-4">
            <h6 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Validation Required</h6>
            <p class="mb-2">Please complete the following before submitting to SAP:</p>
            <ul class="mb-0">
                @foreach($validationErrors as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Extraction Warnings -->
    @if($soDraft->hasExtractionWarnings())
        <div class="alert alert-info mb-4">
            <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Extraction Notes</h6>
            <ul class="mb-0">
                @foreach($soDraft->extraction_warnings ?? [] as $warning)
                    <li>
                        @if($warning['type'] === 'error')
                            <span class="text-danger"><i class="fas fa-times-circle me-1"></i></span>
                        @elseif($warning['type'] === 'warning')
                            <span class="text-warning"><i class="fas fa-exclamation-triangle me-1"></i></span>
                        @else
                            <span class="text-info"><i class="fas fa-info-circle me-1"></i></span>
                        @endif
                        {{ $warning['message'] ?? '' }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="soDraftForm">
        @csrf
        @method('PUT')
        
        <div class="row">
            <!-- Left Column - Header Data -->
            <div class="col-lg-4 mb-4">
                <!-- Manual Input Fields (WAJIB) -->
                <div class="card shadow-lg mb-4 border-warning">
                    <div class="card-header py-3 bg-warning">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="fas fa-edit me-2"></i>Manual Input Fields (Required)
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Buyer Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   name="buyer_name" 
                                   class="form-control {{ empty($soDraft->buyer_name) ? 'is-invalid' : '' }}" 
                                   value="{{ old('buyer_name', $soDraft->buyer_name) }}"
                                   placeholder="Enter buyer name (must match SAP customer NAME1)"
                                   required>
                            @if(empty($soDraft->buyer_name))
                                <div class="invalid-feedback">Buyer Name is required</div>
                            @endif
                            <small class="text-muted">Nama harus sama persis dengan NAME1 di SAP Master Customer (KNA1)</small>
                        </div>
                        
                        {{-- ============================================ --}}
                        {{-- BARU: PLANT Selection --}}
                        {{-- ============================================ --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Plant <span class="text-danger">*</span>
                            </label>
                            <select name="plant" 
                                    class="form-select {{ empty($soDraft->plant) ? 'is-invalid' : '' }}" 
                                    required>
                                <option value="">-- Select Plant --</option>
                                <option value="SURABAYA" {{ ($soDraft->plant ?? 'SURABAYA') == 'SURABAYA' ? 'selected' : '' }}>SURABAYA (Plant 2000)</option>
                                <option value="SEMARANG" {{ ($soDraft->plant ?? '') == 'SEMARANG' ? 'selected' : '' }}>SEMARANG (Plant 3000)</option>
                            </select>
                            @if(empty($soDraft->plant))
                                <div class="invalid-feedback">Plant is required</div>
                            @endif
                        </div>
                        
                        {{-- ============================================ --}}
                        {{-- BARU: ORDER TYPE Selection --}}
                        {{-- ============================================ --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Order Type <span class="text-danger">*</span>
                            </label>
                            <select name="order_type" 
                                    class="form-select {{ empty($soDraft->order_type) ? 'is-invalid' : '' }}" 
                                    required>
                                <option value="">-- Select Order Type --</option>
                                <option value="EXPORT" {{ ($soDraft->order_type ?? 'EXPORT') == 'EXPORT' ? 'selected' : '' }}>EXPORT (Doc Type: ZOR1, Distr Chan: 10)</option>
                                <option value="LOCAL" {{ ($soDraft->order_type ?? '') == 'LOCAL' ? 'selected' : '' }}>LOCAL (Doc Type: ZOR3, Distr Chan: 20)</option>
                            </select>
                            @if(empty($soDraft->order_type))
                                <div class="invalid-feedback">Order Type is required</div>
                            @endif
                        </div>
                        
                        {{-- INFO BOX: Menampilkan setting SAP berdasarkan pilihan --}}
                        <div class="alert alert-info mb-0" id="sapSettingsPreview">
                            <small class="fw-bold d-block mb-1"><i class="fas fa-info-circle me-1"></i>SAP Settings Preview:</small>
                            <small id="sapSettingsText">Select Plant and Order Type to see SAP settings</small>
                        </div>
                    </div>
                </div>

                <!-- Extracted Header Fields -->
                <div class="card shadow-lg mb-4">
                    <div class="card-header py-3">
                        <h6 class="mb-0 fw-bold text-white">
                            <i class="fas fa-file-alt me-2"></i>Extracted Data (Auto)
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">PO Number</label>
                            <input type="text" 
                                   name="purch_no_c" 
                                   class="form-control {{ empty($soDraft->purch_no_c) ? 'border-warning' : '' }}" 
                                   value="{{ old('purch_no_c', $soDraft->purch_no_c) }}"
                                   placeholder="PO Number">
                            @if(empty($soDraft->purch_no_c))
                                <small class="text-warning"><i class="fas fa-exclamation-triangle me-1"></i>Could not be auto-detected</small>
                            @endif
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">PO Date</label>
                            <input type="date" 
                                   name="purch_date" 
                                   class="form-control" 
                                   value="{{ old('purch_date', $soDraft->purch_date ? $soDraft->purch_date->format('Y-m-d') : '') }}">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Partner Number</label>
                            <input type="text" 
                                   name="partn_numb" 
                                   class="form-control" 
                                   value="{{ old('partn_numb', $soDraft->partn_numb) }}"
                                   placeholder="Customer/Partner Number (auto from buyer name)">
                            <small class="text-muted">Will be auto-looked up from Buyer Name</small>
                        </div>
                    </div>
                </div>

                <!-- Status Card -->
                <div class="card shadow-lg">
                    <div class="card-header py-3 {{ $soDraft->is_verified ? 'bg-success' : 'bg-secondary' }}">
                        <h6 class="mb-0 fw-bold text-white">
                            <i class="fas fa-clipboard-check me-2"></i>Verification Status
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="text-center py-3">
                            @if($soDraft->is_verified)
                                <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                                <h5 class="text-success">Verified</h5>
                                <small class="text-muted">
                                    Verified at: {{ $soDraft->verified_at ? $soDraft->verified_at->format('d M Y H:i') : '-' }}
                                </small>
                            @else
                                <i class="fas fa-clock fa-3x text-warning mb-2"></i>
                                <h5 class="text-warning">Pending Verification</h5>
                                <small class="text-muted">Complete all required fields and click Verify</small>
                            @endif
                        </div>
                        
                        <div class="d-grid gap-2 mt-3">
                            <button type="button" id="saveBtn" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                            
                            @if(!$soDraft->is_verified)
                                <button type="button" id="verifyBtn" class="btn btn-success">
                                    <i class="fas fa-check-double me-2"></i>Save & Verify
                                </button>
                            @endif
                            
                            @if($soDraft->is_verified && !$soDraft->sap_so_number)
                                <button type="button" id="createSoBtn" class="btn btn-warning">
                                    <i class="fas fa-paper-plane me-2"></i>Create SO in SAP
                                </button>
                            @endif
                            
                            @if($soDraft->sap_so_number)
                                <div class="alert alert-success mb-0 mt-2">
                                    <i class="fas fa-check-circle me-2"></i>
                                    SAP SO Number: <strong>{{ $soDraft->sap_so_number }}</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Line Items -->
            <div class="col-lg-8 mb-4">
                <div class="card shadow-lg mb-4">
                    <div class="card-header py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold text-white">
                                <i class="fas fa-list me-2"></i>Line Items
                            </h6>
                            <button type="button" id="addItemBtn" class="btn btn-sm btn-light">
                                <i class="fas fa-plus me-1"></i>Add Item
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="60">LINE</th>
                                        <th>SKU</th>
                                        <th>Description</th>
                                        <th width="100">QTY</th>
                                        <th width="80">UOM</th>
                                        <th width="100">Unit Price</th>
                                        <th width="100">Total</th>
                                        <th width="50">ACT</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsBody">
                                    @forelse($soDraft->order_items ?? [] as $index => $item)
                                        <tr class="item-row" data-index="{{ $index }}">
                                            <td>
                                                <input type="hidden" name="items[{{ $index }}][line]" value="{{ $item['LINE'] ?? $item['line'] ?? $index + 1 }}">
                                                {{ $item['LINE'] ?? $item['line'] ?? $index + 1 }}
                                            </td>
                                            <td>
                                                <input type="text" 
                                                       name="items[{{ $index }}][sku]" 
                                                       class="form-control form-control-sm" 
                                                       value="{{ $item['SKU'] ?? $item['sku'] ?? '' }}"
                                                       placeholder="SKU">
                                            </td>
                                            <td>
                                                <input type="text" 
                                                       name="items[{{ $index }}][description]" 
                                                       class="form-control form-control-sm" 
                                                       value="{{ $item['DESCRIPTION'] ?? $item['description'] ?? '' }}"
                                                       placeholder="Description">
                                            </td>
                                            <td>
                                                <input type="number" 
                                                       name="items[{{ $index }}][qty]" 
                                                       class="form-control form-control-sm item-qty" 
                                                       value="{{ $item['QTY'] ?? $item['qty'] ?? 0 }}"
                                                       step="0.1" min="0">
                                            </td>
                                            <td>
                                                <input type="text" 
                                                       name="items[{{ $index }}][uom]" 
                                                       class="form-control form-control-sm" 
                                                       value="{{ $item['UOM'] ?? $item['uom'] ?? 'EA' }}">
                                            </td>
                                            <td>
                                                <input type="number" 
                                                       name="items[{{ $index }}][unit_price]" 
                                                       class="form-control form-control-sm item-price" 
                                                       value="{{ $item['UNIT_PRICE'] ?? $item['unit_price'] ?? 0 }}"
                                                       step="0.01" min="0">
                                            </td>
                                            <td>
                                                <input type="number" 
                                                       name="items[{{ $index }}][item_total]" 
                                                       class="form-control form-control-sm item-total" 
                                                       value="{{ $item['ITEM_TOTAL'] ?? $item['item_total'] ?? 0 }}"
                                                       step="0.01" readonly>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-danger delete-item-btn">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr id="noItemsRow">
                                            <td colspan="8" class="text-center py-4 text-muted">
                                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                                No items extracted. Click "Add Item" to add manually.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="3" class="text-end">Total:</th>
                                        <th id="totalQty">{{ collect($soDraft->order_items ?? [])->sum('QTY') ?: collect($soDraft->order_items ?? [])->sum('qty') }}</th>
                                        <th></th>
                                        <th></th>
                                        <th id="totalAmount">${{ number_format(collect($soDraft->order_items ?? [])->sum('ITEM_TOTAL') ?: collect($soDraft->order_items ?? [])->sum('item_total'), 2) }}</th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Data Preview (Collapsible) -->
                <div class="card shadow-lg">
                    <div class="card-header py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold text-white">
                                <i class="fas fa-code me-2"></i>Data Preview
                            </h6>
                            <button type="button" class="btn btn-sm btn-outline-light" data-bs-toggle="collapse" data-bs-target="#dataPreview">
                                <i class="fas fa-eye me-1"></i>Toggle
                            </button>
                        </div>
                    </div>
                    <div class="collapse" id="dataPreview">
                        <div class="card-body bg-dark">
                            <pre class="text-success mb-0" id="jsonPreview">{{ json_encode($extractedData ?? [], JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
    .card-header { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
    .bg-emerald { background-color: #10b981 !important; }
    .text-emerald { color: #10b981 !important; }
    .form-control:focus { border-color: #10b981; box-shadow: 0 0 0 0.2rem rgba(16, 185, 129, 0.25); }
    #jsonPreview { font-size: 0.85rem; max-height: 400px; overflow-y: auto; }
</style>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    let itemIndex = {{ count($soDraft->order_items ?? []) }};
    
    // ============================================
    // BARU: Update SAP Settings Preview
    // ============================================
    function updateSapSettingsPreview() {
        const plant = $('select[name="plant"]').val();
        const orderType = $('select[name="order_type"]').val();
        
        let settings = '';
        
        if (plant === 'SURABAYA' && orderType === 'EXPORT') {
            settings = 'Doc Type: ZOR1, Sales Org: 1000, Distr Chan: 10, Division: 00, Sales Off: 1000, Plant: 2000';
        } else if (plant === 'SURABAYA' && orderType === 'LOCAL') {
            settings = 'Doc Type: ZOR3, Sales Org: 1000, Distr Chan: 20, Division: 00, Sales Off: 1000, Plant: 2000';
        } else if (plant === 'SEMARANG' && orderType === 'EXPORT') {
            settings = 'Doc Type: ZOR1, Sales Org: 1000, Distr Chan: 10, Division: 00, Sales Off: 1001, Plant: 3000';
        } else if (plant === 'SEMARANG' && orderType === 'LOCAL') {
            settings = 'Doc Type: ZOR3, Sales Org: 1000, Distr Chan: 20, Division: 00, Sales Off: 1001, Plant: 3000';
        } else {
            settings = 'Select Plant and Order Type to see SAP settings';
        }
        
        $('#sapSettingsText').text(settings);
    }
    
    // Trigger on change
    $('select[name="plant"], select[name="order_type"]').on('change', updateSapSettingsPreview);
    
    // Initial call
    updateSapSettingsPreview();
    
    // ============================================
    // Calculate Totals
    // ============================================
    function calculateTotals() {
        let totalQty = 0, totalAmount = 0;
        $('.item-row').each(function() {
            const qty = parseFloat($(this).find('.item-qty').val()) || 0;
            const price = parseFloat($(this).find('.item-price').val()) || 0;
            const total = qty * price;
            $(this).find('.item-total').val(total.toFixed(2));
            totalQty += qty;
            totalAmount += total;
        });
        $('#totalQty').text(totalQty.toFixed(1));
        $('#totalAmount').text('$' + totalAmount.toFixed(2));
    }
    
    $(document).on('input', '.item-qty, .item-price', calculateTotals);
    
    // ============================================
    // Add Item
    // ============================================
    $('#addItemBtn').click(function() {
        $('#noItemsRow').remove();
        const newRow = `
            <tr class="item-row" data-index="${itemIndex}">
                <td><input type="hidden" name="items[${itemIndex}][line]" value="${itemIndex + 1}">${itemIndex + 1}</td>
                <td><input type="text" name="items[${itemIndex}][sku]" class="form-control form-control-sm" placeholder="SKU"></td>
                <td><input type="text" name="items[${itemIndex}][description]" class="form-control form-control-sm" placeholder="Description"></td>
                <td><input type="number" name="items[${itemIndex}][qty]" class="form-control form-control-sm item-qty" value="0" step="0.1" min="0"></td>
                <td><input type="text" name="items[${itemIndex}][uom]" class="form-control form-control-sm" value="EA"></td>
                <td><input type="number" name="items[${itemIndex}][unit_price]" class="form-control form-control-sm item-price" value="0" step="0.01" min="0"></td>
                <td><input type="number" name="items[${itemIndex}][item_total]" class="form-control form-control-sm item-total" value="0" step="0.01" readonly></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger delete-item-btn"><i class="fas fa-trash"></i></button></td>
            </tr>`;
        $('#itemsBody').append(newRow);
        itemIndex++;
    });
    
    // ============================================
    // Delete Item
    // ============================================
    $(document).on('click', '.delete-item-btn', function() {
        $(this).closest('tr').remove();
        calculateTotals();
        if ($('.item-row').length === 0) {
            $('#itemsBody').html('<tr id="noItemsRow"><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>No items. Click "Add Item" to add manually.</td></tr>');
        }
    });
    
    // ============================================
    // Save Changes
    // ============================================
    $('#saveBtn').click(function() {
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Saving...');
        $.ajax({
            url: '{{ route("so-drafts.update", $soDraft) }}',
            type: 'PUT',
            data: $('#soDraftForm').serialize(),
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            success: function(response) {
                showAlert('success', 'Changes saved successfully!');
                btn.prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save Changes');
            },
            error: function(xhr) {
                showAlert('danger', xhr.responseJSON?.message || 'Error saving changes');
                btn.prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save Changes');
            }
        });
    });
    
    // ============================================
    // Verify (Save + Mark as Verified)
    // ============================================
    $('#verifyBtn').click(function() {
        const buyerName = $('input[name="buyer_name"]').val().trim();
        const plant = $('select[name="plant"]').val();
        const orderType = $('select[name="order_type"]').val();
        
        // Validasi
        if (!buyerName) { showAlert('danger', 'Buyer Name is required'); $('input[name="buyer_name"]').focus(); return; }
        if (!plant) { showAlert('danger', 'Plant is required'); $('select[name="plant"]').focus(); return; }
        if (!orderType) { showAlert('danger', 'Order Type is required'); $('select[name="order_type"]').focus(); return; }
        
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Verifying...');
        
        // First save, then verify
        $.ajax({
            url: '{{ route("so-drafts.update", $soDraft) }}',
            type: 'PUT',
            data: $('#soDraftForm').serialize(),
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            success: function() {
                $.ajax({
                    url: '{{ route("so-drafts.verify", $soDraft) }}',
                    type: 'POST',
                    data: { 
                        buyer_name: buyerName, 
                        plant: plant,
                        order_type: orderType 
                    },
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: function() { 
                        showAlert('success', 'Draft verified! Ready for SAP submission.'); 
                        setTimeout(() => location.reload(), 1500); 
                    },
                    error: function(xhr) { 
                        showAlert('danger', xhr.responseJSON?.message || 'Error verifying'); 
                        btn.prop('disabled', false).html('<i class="fas fa-check-double me-2"></i>Save & Verify'); 
                    }
                });
            },
            error: function(xhr) { 
                showAlert('danger', xhr.responseJSON?.message || 'Error saving'); 
                btn.prop('disabled', false).html('<i class="fas fa-check-double me-2"></i>Save & Verify'); 
            }
        });
    });
    
    // ============================================
    // Create SO in SAP
    // ============================================
    $('#createSoBtn').click(function() {
        const plant = $('select[name="plant"]').val();
        const orderType = $('select[name="order_type"]').val();
        
        if (!plant || !orderType) {
            showAlert('danger', 'Please select Plant and Order Type first');
            return;
        }
        
        if (!confirm(`Create Sales Order in SAP?\n\nPlant: ${plant}\nOrder Type: ${orderType}`)) return;
        
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Creating SO...');
        
        $.ajax({
            url: '/sap/create-so/{{ $soDraft->id }}',
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            success: function(response) {
                if (response.success) { 
                    showAlert('success', 'SO Created Successfully: ' + response.so_number); 
                    setTimeout(() => location.reload(), 2000); 
                } else { 
                    showAlert('danger', response.message); 
                    btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-2"></i>Create SO in SAP'); 
                }
            },
            error: function(xhr) { 
                showAlert('danger', xhr.responseJSON?.message || 'Error creating SO'); 
                btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-2"></i>Create SO in SAP'); 
            }
        });
    });
    
    // ============================================
    // Alert Helper
    // ============================================
    function showAlert(type, message) {
        const iconMap = { 'success': 'check-circle', 'danger': 'exclamation-circle', 'warning': 'exclamation-triangle', 'info': 'info-circle' };
        const alert = $(`<div class="alert alert-${type} alert-dismissible fade show position-fixed shadow-lg" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;"><i class="fas fa-${iconMap[type]} me-2"></i>${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`);
        $('body').append(alert);
        setTimeout(() => alert.alert('close'), 5000);
    }
});
</script>
@endsection