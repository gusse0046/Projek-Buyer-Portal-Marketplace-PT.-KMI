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
                                   placeholder="Enter buyer name"
                                   required>
                            @if(empty($soDraft->buyer_name))
                                <div class="invalid-feedback">Buyer Name is required</div>
                            @endif
                        </div>
                        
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
                            <small class="text-muted">Determines SAP Plant Code and Sales Office</small>
                        </div>
                        
                        
                        {{-- ============================================ --}}
                        {{-- ORDER TYPE - FIXED TO EXPORT ONLY --}}
                        {{-- ============================================ --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Order Type 
                                <span class="badge bg-success ms-2">
                                    <i class="fas fa-lock"></i> FIXED
                                </span>
                            </label>
                            
                            {{-- Read-only field showing EXPORT --}}
                            <input type="text" 
                                   class="form-control" 
                                   value="EXPORT (ZOR1)" 
                                   readonly 
                                   style="background-color: #e9ecef; cursor: not-allowed; font-weight: 500;"
                                   title="Order type is locked to EXPORT">
                            
                            {{-- Hidden field with actual value --}}
                            <input type="hidden" name="order_type" value="EXPORT">
                            
                            <small class="text-muted d-block mt-1">
                                <i class="fas fa-info-circle me-1"></i>
                                All orders are automatically set to <strong>EXPORT</strong>
                            </small>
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
                                   placeholder="Customer/Partner Number">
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
                                    <i class="fas fa-check-double me-2"></i>Verify Draft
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
            <div class="col-lg-8">
                <div class="card shadow-lg">
                    <div class="card-header py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0 fw-bold text-white">
                                    <i class="fas fa-list me-2"></i>Line Items (Auto Extracted)
                                </h6>
                                <small class="text-white-50">Review and edit extracted line items</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-light" id="addItemBtn">
                                <i class="fas fa-plus me-1"></i>Add Item
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="itemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 5%;">#</th>
                                        <th style="width: 15%;">SKU</th>
                                        <th style="width: 30%;">Description</th>
                                        <th style="width: 10%;">Qty</th>
                                        <th style="width: 8%;">UOM</th>
                                        <th style="width: 12%;">Unit Price</th>
                                        <th style="width: 12%;">Total</th>
                                        <th style="width: 8%;">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsBody">
                                    @forelse($soDraft->order_items ?? [] as $index => $item)
                                        <tr class="item-row" data-index="{{ $index }}">
                                            <td>
                                                <input type="hidden" name="items[{{ $index }}][line]" value="{{ $item['LINE'] ?? $index + 1 }}">
                                                {{ $item['LINE'] ?? $index + 1 }}
                                            </td>
                                            <td>
                                                <input type="text" 
                                                       name="items[{{ $index }}][sku]" 
                                                       class="form-control form-control-sm {{ empty($item['SKU']) ? 'is-invalid' : '' }}" 
                                                       value="{{ $item['SKU'] ?? '' }}"
                                                       placeholder="SKU">
                                            </td>
                                            <td>
                                                <input type="text" 
                                                       name="items[{{ $index }}][description]" 
                                                       class="form-control form-control-sm" 
                                                       value="{{ $item['DESCRIPTION'] ?? '' }}"
                                                       placeholder="Description">
                                            </td>
                                            <td>
                                                <input type="number" 
                                                       name="items[{{ $index }}][qty]" 
                                                       class="form-control form-control-sm item-qty {{ empty($item['QTY']) ? 'is-invalid' : '' }}" 
                                                       value="{{ $item['QTY'] ?? 0 }}"
                                                       step="0.1"
                                                       min="0">
                                            </td>
                                            <td>
                                                <input type="text" 
                                                       name="items[{{ $index }}][uom]" 
                                                       class="form-control form-control-sm" 
                                                       value="{{ $item['UOM'] ?? 'EA' }}">
                                            </td>
                                            <td>
                                                <input type="number" 
                                                       name="items[{{ $index }}][unit_price]" 
                                                       class="form-control form-control-sm item-price" 
                                                       value="{{ $item['UNIT_PRICE'] ?? 0 }}"
                                                       step="0.01"
                                                       min="0">
                                            </td>
                                            <td>
                                                <input type="number" 
                                                       name="items[{{ $index }}][item_total]" 
                                                       class="form-control form-control-sm item-total" 
                                                       value="{{ $item['ITEM_TOTAL'] ?? 0 }}"
                                                       step="0.01"
                                                       readonly>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-danger delete-item-btn">
                                                    <i class="fas fa-trash"></i>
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
                                        <td colspan="3" class="text-end fw-bold">Totals:</td>
                                        <td class="fw-bold text-primary" id="totalQty">
                                            {{ number_format(collect($soDraft->order_items ?? [])->sum('QTY'), 1) }}
                                        </td>
                                        <td></td>
                                        <td></td>
                                        <td class="fw-bold text-success" id="totalAmount">
                                            ${{ number_format(collect($soDraft->order_items ?? [])->sum('ITEM_TOTAL'), 2) }}
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Data Format Preview -->
                <div class="card shadow-lg mt-4">
                    <div class="card-header py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold text-white">
                                <i class="fas fa-code me-2"></i>Data Preview (New Format)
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
                
                <!-- ============================================ -->
                <!-- SAP INTEGRATION SECTION (ADDED) -->
                <!-- ============================================ -->
                <div class="card shadow-lg mt-4">
                    <div class="card-header py-3" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
                        <h5 class="mb-0 fw-bold text-white">
                            <i class="fas fa-cogs me-2"></i> SAP Integration
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($soDraft->status === 'draft' || $soDraft->status === 'failed')
                            
                            <!-- Validation Warnings -->
                            @php
                                $hasErrors = false;
                                $errors = [];
                                
                                if(empty($soDraft->buyer_name)) {
                                    $hasErrors = true;
                                    $errors[] = 'Buyer Name is required';
                                }
                                if(empty($soDraft->plant)) {
                                    $hasErrors = true;
                                    $errors[] = 'Plant is required (SURABAYA or SEMARANG)';
                                }
                                if(empty($soDraft->order_type)) {
                                    $hasErrors = true;
                                    $errors[] = 'Order Type is required (EXPORT or LOCAL)';
                                }
                                if(empty($soDraft->purch_no_c)) {
                                    $hasErrors = true;
                                    $errors[] = 'PO Number is required';
                                }
                            @endphp

                            @if($hasErrors)
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Required Fields Missing:</strong>
                                <ul class="mb-0 mt-2">
                                    @foreach($errors as $error)
                                    <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            @endif

                            <!-- Create SO Button -->
                            <button type="button" 
                                    class="btn btn-success btn-lg w-100" 
                                    onclick="createSalesOrder({{ $soDraft->id }})"
                                    id="createSapSoBtn"
                                    {{ $hasErrors ? 'disabled' : '' }}>
                                <i class="fas fa-paper-plane me-2"></i> Create SO in SAP
                            </button>

                            @if($soDraft->status === 'failed' && $soDraft->sap_error_message)
                            <div class="alert alert-danger mt-3 mb-0">
                                <i class="fas fa-times-circle me-2"></i>
                                <strong>Previous Error:</strong><br>
                                {{ $soDraft->sap_error_message }}
                            </div>
                            @endif

                        @elseif($soDraft->status === 'created' && $soDraft->sap_so_number)
                            
                            <!-- Success Message -->
                            <div class="alert alert-success mb-0">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-check-circle fa-3x text-success me-3"></i>
                                    <div>
                                        <h5 class="mb-1">SO Created Successfully in SAP!</h5>
                                        <div class="mt-2">
                                            <strong>SAP SO Number:</strong> 
                                            <span class="badge bg-success fs-5 ms-2">{{ $soDraft->sap_so_number }}</span>
                                        </div>
                                        @if($soDraft->created_in_sap_at)
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i> 
                                                Created: {{ $soDraft->created_in_sap_at->format('d M Y, H:i') }} WIB
                                            </small>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- View in SAP Hint -->
                            <div class="alert alert-info mt-3 mb-0">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>To view in SAP:</strong> Use transaction <code>VA03</code> and enter SO Number: <strong>{{ $soDraft->sap_so_number }}</strong>
                            </div>

                        @endif

                        <!-- Divider -->
                        <hr class="my-3">

                        <!-- Test Connection Button -->
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="fas fa-server me-1"></i> Python Service: <code>192.168.17.247:5555</code>
                            </small>
                            <button type="button" 
                                    class="btn btn-outline-secondary btn-sm" 
                                    onclick="testSapConnection()">
                                <i class="fas fa-wifi me-1"></i> Test Connection
                            </button>
                        </div>
                    </div>
                </div>
                <!-- END SAP INTEGRATION SECTION -->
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
    
    // Calculate item totals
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
    
    // Add new item row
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
    
    // Delete item row
    $(document).on('click', '.delete-item-btn', function() {
        $(this).closest('tr').remove();
        calculateTotals();
        if ($('.item-row').length === 0) {
            $('#itemsBody').html('<tr id="noItemsRow"><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>No items. Click "Add Item" to add manually.</td></tr>');
        }
    });
    
    // Save button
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
    
    // Verify button
    $('#verifyBtn').click(function() {
        const buyerName = $('input[name="buyer_name"]').val().trim();
        const plant = $('select[name="plant"]').val();
        const orderType = $('select[name="order_type"]').val();
        
        if (!buyerName) { showAlert('danger', 'Buyer Name is required'); $('input[name="buyer_name"]').focus(); return; }
        if (!plant) { showAlert('danger', 'Plant is required'); $('select[name="plant"]').focus(); return; }
        if (!orderType) { showAlert('danger', 'Order Type is required'); $('select[name="order_type"]').focus(); return; }
        
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Verifying...');
        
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
                        showAlert('success', 'Draft verified successfully!'); 
                        setTimeout(() => location.reload(), 1500); 
                    },
                    error: function(xhr) { 
                        showAlert('danger', xhr.responseJSON?.message || 'Error verifying'); 
                        btn.prop('disabled', false).html('<i class="fas fa-check-double me-2"></i>Verify Draft'); 
                    }
                });
            },
            error: function(xhr) { 
                showAlert('danger', xhr.responseJSON?.message || 'Error saving'); 
                btn.prop('disabled', false).html('<i class="fas fa-check-double me-2"></i>Verify Draft'); 
            }
        });
    });
    
    // Alert helper function
    function showAlert(type, message) {
        const iconMap = { 
            'success': 'check-circle', 
            'danger': 'exclamation-circle', 
            'warning': 'exclamation-triangle', 
            'info': 'info-circle' 
        };
        const alert = $(`<div class="alert alert-${type} alert-dismissible fade show position-fixed shadow-lg" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
            <i class="fas fa-${iconMap[type]} me-2"></i>${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`);
        $('body').append(alert);
        setTimeout(() => alert.alert('close'), 5000);
    }
});

// ============================================
// SAP INTEGRATION FUNCTIONS (ADDED)
// ============================================

/**
 * Create Sales Order in SAP
 */
function createSalesOrder(draftId) {
    const confirmMsg = `Are you sure you want to create this Sales Order in SAP?

PO Number: {{ $soDraft->purch_no_c }}
Buyer: {{ $soDraft->buyer_name ?? 'N/A' }}
Plant: {{ $soDraft->plant ?? 'N/A' }}
Order Type: {{ $soDraft->order_type ?? 'N/A' }}
Items: {{ count($soDraft->order_items ?? []) }}

This action cannot be undone.`;

    if (!confirm(confirmMsg)) {
        return;
    }
    
    const btn = document.getElementById('createSapSoBtn');
    const originalHtml = btn.innerHTML;
    
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating SO in SAP...';
    
    console.log('Creating SO for draft ID:', draftId);
    
    fetch(`/sap/create-so/${draftId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        
        if (data.success) {
            const successMsg = `✅ Sales Order Created Successfully!

SO Number: ${data.so_number}
PO Number: ${data.po_number}
Plant: ${data.plant}
Order Type: ${data.order_type}

The page will reload to show the updated status.`;
            
            alert(successMsg);
            window.location.reload();
        } else {
            const errorMsg = `❌ Failed to Create Sales Order

Error: ${data.message}

Please check the error message and try again.`;
            
            alert(errorMsg);
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    })
    .catch(error => {
        console.error('Network error:', error);
        
        const errorMsg = `❌ Network Error

${error.message}

Please check:
1. Python service is running (192.168.17.247:5555)
2. Network connection is stable
3. Browser console for more details`;
        
        alert(errorMsg);
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    });
}

/**
 * Test SAP Connection
 */
function testSapConnection() {
    const btn = event.target;
    const originalHtml = btn.innerHTML;
    
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Testing...';
    
    fetch('/sap/test-connection', {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const msg = `✅ SAP Connection OK

${data.message}
SAP Host: ${data.sap_host}
SAP Client: ${data.sap_client}`;
            alert(msg);
        } else {
            alert(`❌ Connection Failed\n\n${data.message}`);
        }
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    })
    .catch(error => {
        alert(`❌ Error: ${error.message}`);
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    });
}
</script>
@endsection