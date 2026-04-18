@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h1 class="h3 mb-1 fw-bold text-emerald">
                        </i>Email Processing Dashboard
                    </h1>
                </div>
<div class="d-flex gap-2 align-items-center">
    {{-- Status Auto-Refresh (di sebelah tombol sync) --}}
    <div class="d-flex align-items-center bg-white rounded-pill px-3 py-2 shadow-sm border">
        <span id="statusDot" style="width:8px;height:8px;background:#22c55e;border-radius:50%;display:inline-block;animation:blink 2s infinite;"></span>
        <small class="ms-2 fw-bold" id="statusText" style="color:#22c55e;">Checking...</small>
        <span class="mx-2 text-muted">|</span>
        <i class="fas fa-clock text-muted fa-sm"></i>
        <small class="ms-1 text-muted"><span id="countdownDisplay">30</span>s</small>
        <span class="mx-2 text-muted">|</span>
        <i class="fas fa-history text-muted fa-sm"></i>
        <small class="ms-1 text-muted" id="lastTime">--:--</small>
        <button id="toggleBtn" class="btn btn-sm btn-light border-0 p-0 ms-2" style="line-height:1;" title="Pause/Resume">
            <i class="fas fa-pause fa-xs"></i>
        </button>
    </div>
    {{-- Tombol Manual Refresh --}}
    <button class="btn btn-success shadow rounded-circle p-2" id="refreshEmailsBtn" style="width:38px;height:38px;" title="Refresh Now">
        <i class="fas fa-sync-alt"></i>
    </button>
</div>

<style>
    @keyframes blink { 0%,100%{opacity:1;} 50%{opacity:0.3;} }
</style>
            </div>
        </div>
    </div>

    <!-- Stats Cards - Simplified to 3 Cards -->
    <div class="row mb-4">
        <!-- Total Emails -->
        <div class="col-xl-4 col-md-4 col-sm-12 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #10b981 !important; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-5px)' " onmouseout="this.style.transform='translateY(0)'">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small fw-semibold">Total Emails</h6>
                            <h2 class="mb-0 fw-bold" id="stat-total-emails">{{ $stats['total_emails'] ?? 0 }}</h2>
                            <small class="text-success">
                                <i class="fas fa-envelope me-1"></i>All received emails
                            </small>
                        </div>
                        <div class="bg-emerald-pale rounded-circle p-3 shadow-sm">
                            <i class="fas fa-envelope text-emerald fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending -->
        <div class="col-xl-4 col-md-4 col-sm-12 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #f59e0b !important; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-5px)' " onmouseout="this.style.transform='translateY(0)'">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small fw-semibold">Pending</h6>
                            <h2 class="mb-0 fw-bold" id="stat-pending">{{ $stats['pending_emails'] ?? 0 }}</h2>
                            <small class="text-warning">
                                <i class="fas fa-clock me-1"></i>Awaiting processing
                            </small>
                        </div>
                        <div class="rounded-circle p-3 shadow-sm" style="background-color: #fef3c7;">
                            <i class="fas fa-hourglass-half fa-2x" style="color: #f59e0b;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Processed -->
        <div class="col-xl-4 col-md-4 col-sm-12 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #3b82f6 !important; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-5px)' " onmouseout="this.style.transform='translateY(0)'">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 small fw-semibold">Processed</h6>
                            <h2 class="mb-0 fw-bold" id="stat-processed">{{ $stats['processed_pdfs'] ?? 0 }}</h2>
                            <small class="text-primary">
                                <i class="fas fa-check-circle me-1"></i>Successfully extracted
                            </small>
                        </div>
                        <div class="rounded-circle p-3 shadow-sm" style="background-color: #dbeafe;">
                            <i class="fas fa-check-double fa-2x" style="color: #3b82f6;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Incoming Emails Card -->
    <div class="card border-0 shadow-lg mb-4">
        <div class="card-header py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0 fw-bold text-white">
                        <i class="fas fa-list me-2"></i>Incoming Emails
                    </h5>
                    <small class="text-white-50">Click on a row to expand and view extracted data</small>
                </div>
                <span class="badge bg-light text-dark">{{ $emails->total() ?? count($emails) }} emails</span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 3%;"></th>
                            <th style="width: 18%;"><i class="fas fa-user me-2"></i>SENDER</th>
                            <th style="width: 25%;"><i class="fas fa-envelope me-2"></i>SUBJECT</th>
                            <th style="width: 12%;"><i class="fas fa-calendar me-2"></i>RECEIVED</th>
                            <th style="width: 10%;"><i class="fas fa-file-pdf me-2"></i>PDF</th>
                            <th style="width: 10%;"><i class="fas fa-info-circle me-2"></i>STATUS</th>
                            <th style="width: 10%;"><i class="fas fa-file-invoice me-2"></i>SO DRAFT</th>
                            <th style="width: 12%;"><i class="fas fa-cogs me-2"></i>ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($emails as $email)
                            @php
                                $soDraft = $email->salesOrderDraft;
                                $lineItems = $soDraft && $soDraft->order_items ? $soDraft->order_items : [];
                                $hasWarnings = $soDraft && !empty($soDraft->extraction_warnings);
                            @endphp
                            <tr class="email-row {{ $email->status === 'completed' ? 'table-success-soft' : '' }}" 
                                data-email-id="{{ $email->id }}" 
                                style="cursor: pointer;">
                                <td class="text-center">
                                    <i class="fas fa-chevron-right toggle-icon text-muted"></i>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle me-2 bg-emerald text-white">
                                            {{ strtoupper(substr($email->sender_name ?: $email->sender_email, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-bold text-truncate" style="max-width: 150px;">
                                                {{ $email->sender_name ?: 'Unknown' }}
                                            </div>
                                            <small class="text-muted text-truncate d-block" style="max-width: 150px;">
                                                {{ $email->sender_email }}
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-truncate" style="max-width: 250px;" title="{{ $email->subject }}">
                                        {{ $email->subject }}
                                    </div>
                                </td>
                                <td>
                                    <div>{{ $email->received_at->format('d M Y') }}</div>
                                    <small class="text-muted"><i class="fas fa-clock me-1"></i>{{ $email->received_at->format('H:i') }}</small>
                                </td>
                                <td>
                                    @if($email->has_pdf)
                                        <div class="dropdown" onclick="event.stopPropagation();">
                                            <button class="btn btn-sm btn-outline-danger dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="fas fa-file-pdf me-1"></i>
                                                <span class="small text-truncate d-inline-block" style="max-width: 60px; vertical-align: middle;">{{ $email->pdf_filename ?: 'PDF' }}</span>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                                <li>
                                                    <a class="dropdown-item" href="#" onclick="previewPdf('{{ $email->id }}', '{{ addslashes($email->pdf_filename) }}'); return false;">
                                                        <i class="fas fa-eye text-primary me-2"></i>Preview
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('files.download', ['type' => 'pdf', 'id' => $email->id]) }}" target="_blank">
                                                        <i class="fas fa-download text-success me-2"></i>Download
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('files.download', ['type' => 'pdf', 'id' => $email->id]) }}?inline=1" target="_blank">
                                                        <i class="fas fa-external-link-alt text-info me-2"></i>Open in New Tab
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($email->status === 'completed')
                                        <span class="badge bg-info"><i class="fas fa-check me-1"></i>Processed</span>
                                    @elseif($email->status === 'processing')
                                        <span class="badge bg-info"><i class="fas fa-spinner fa-spin me-1"></i>Processing</span>
                                    @elseif($email->status === 'failed')
                                        <span class="badge bg-danger"><i class="fas fa-times me-1"></i>Failed</span>
                                    @else
                                        <span class="badge bg-secondary"><i class="fas fa-clock me-1"></i>Pending</span>
                                    @endif
                                </td>
                                <td>
                                    @if($soDraft)
                                        <span class="badge {{ $soDraft->is_verified ? 'bg-success' : 'bg-purple' }}">
                                            <i class="fas fa-file-invoice me-1"></i>#{{ $soDraft->id }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" onclick="event.stopPropagation();">
                                        @if($email->has_pdf && $email->status === 'pending')
                                            <button class="btn btn-sm btn-success process-pdf-btn" data-email-id="{{ $email->id }}" title="Process PDF">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                        @elseif($email->status === 'failed')
                                            <button class="btn btn-sm btn-warning process-pdf-btn" data-email-id="{{ $email->id }}" title="Retry">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        @elseif($email->status === 'completed')
                                            <button class="btn btn-sm btn-outline-success" disabled title="Processed">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        @endif
                                        <button class="btn btn-sm btn-outline-danger delete-email-btn" data-email-id="{{ $email->id }}" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Expandable Row -->
                            <tr class="line-items-row d-none" data-parent="{{ $email->id }}">
                                <td colspan="8" class="p-0 bg-light">
                                    <div class="p-3">
                                        @if($email->status === 'completed' && $soDraft)
                                            <!-- Header Info with Editable Fields - UPDATED with PLANT & ORDER_TYPE -->
                                            <div class="row mb-3 g-2">
                                                <!-- PO NUMBER - Editable Input -->
                                                <div class="col-xl-2 col-md-4 col-sm-6">
                                                    <div class="bg-white rounded p-2 border h-100">
                                                        <small class="text-muted d-block mb-1">
                                                            PO Number <span class="badge bg-info" style="font-size: 0.6rem;">EDITABLE</span>
                                                        </small>
                                                        <input type="text" 
                                                               class="form-control form-control-sm po-number-input" 
                                                               data-draft-id="{{ $soDraft->id }}"
                                                               value="{{ $soDraft->purch_no_c }}"
                                                               placeholder="Enter PO Number">
                                                    </div>
                                                </div>
                                                
                                                <!-- BUYER NAME - Input -->
                                                <div class="col-xl-2 col-md-4 col-sm-6">
                                                    <div class="bg-white rounded p-2 border border-warning h-100" style="border-width: 2px !important;">
                                                        <small class="text-muted d-block mb-1">
                                                            Buyer Name <span class="badge bg-warning text-dark" style="font-size: 0.6rem;">MANUAL</span>
                                                        </small>
                                                        <input type="text" 
                                                               class="form-control form-control-sm buyer-name-input" 
                                                               data-draft-id="{{ $soDraft->id }}"
                                                               value="{{ $soDraft->buyer_name }}"
                                                               placeholder="Enter Buyer Name">
                                                    </div>
                                                </div>
                                                
                                                <!-- DOC TYPE - Hidden (auto dari PLANT & ORDER_TYPE) -->
                                                <input type="hidden" class="doc-type-input" data-draft-id="{{ $soDraft->id }}" value="{{ $soDraft->doc_type }}">
                                                
                                                <!-- PLANT - Select (BARU) -->
                                                <div class="col-xl-2 col-md-4 col-sm-6">
                                                    <div class="bg-white rounded p-2 border border-success h-100" style="border-width: 2px !important;">
                                                        <small class="text-muted d-block mb-1">
                                                            Plant <span class="badge bg-success" style="font-size: 0.6rem;">REQUIRED</span>
                                                        </small>
                                                        <select class="form-select form-select-sm plant-input" data-draft-id="{{ $soDraft->id }}">
                                                            <option value="">-- Select --</option>
                                                            <option value="SURABAYA" {{ ($soDraft->plant ?? 'SURABAYA') == 'SURABAYA' ? 'selected' : '' }}>SURABAYA (2000)</option>
                                                            <option value="SEMARANG" {{ ($soDraft->plant ?? '') == 'SEMARANG' ? 'selected' : '' }}>SEMARANG (3000)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                
                                                <!-- ORDER TYPE - Select (BARU) -->
                                                <div class="col-xl-2 col-md-4 col-sm-6">
                                                    <div class="bg-white rounded p-2 border border-success h-100" style="border-width: 2px !important;">
                                                        <small class="text-muted d-block mb-1">
                                                            Order Type <span class="badge bg-success" style="font-size: 0.6rem;">REQUIRED</span>
                                                        </small>
                                                        <select class="form-select form-select-sm order-type-input" data-draft-id="{{ $soDraft->id }}">
                                                            <option value="">-- Select --</option>
                                                            <option value="EXPORT" {{ ($soDraft->order_type ?? 'EXPORT') == 'EXPORT' ? 'selected' : '' }}>EXPORT (ZOR1)</option>
                                                            <option value="LOCAL" {{ ($soDraft->order_type ?? '') == 'LOCAL' ? 'selected' : '' }}>LOCAL (ZOR3)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-xl-2 col-md-4 col-sm-6">
                                                    <div class="bg-white rounded p-2 border h-100">
                                                        <small class="text-muted d-block">PO Date</small>
                                                        <strong>{{ $soDraft->purch_date ? $soDraft->purch_date->format('d M Y') : '-' }}</strong>
                                                    </div>
                                                </div>
                                                <div class="col-xl-1 col-md-4 col-sm-6">
                                                    <div class="bg-white rounded p-2 border h-100">
                                                        <small class="text-muted d-block">Status</small>
                                                        <span id="status-{{ $soDraft->id }}">
                                                            @if($soDraft->is_verified)
                                                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Verified</span>
                                                            @else
                                                                <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Pending</span>
                                                            @endif
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-xl-1 col-md-4 col-sm-6">
                                                    <div class="bg-white rounded p-2 border h-100">
                                                        <small class="text-muted d-block">Items</small>
                                                        <strong>{{ count($lineItems) }} items</strong>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- SAP Settings Preview (BARU) -->
                                            <div class="row mb-3">
                                                <div class="col-12">
                                                    <div class="alert alert-light border py-2 mb-0 sap-settings-preview" data-draft-id="{{ $soDraft->id }}">
                                                        <small class="fw-bold"><i class="fas fa-info-circle text-info me-1"></i>SAP Settings:</small>
                                                        <small class="ms-2 sap-settings-text">
                                                            @php
                                                                $plantVal = $soDraft->plant ?? 'SURABAYA';
                                                                $orderTypeVal = $soDraft->order_type ?? 'EXPORT';
                                                                $docTypeVal = ($orderTypeVal == 'EXPORT') ? 'ZOR1' : 'ZOR3';
                                                                $distrChanVal = ($orderTypeVal == 'EXPORT') ? '10' : '20';
                                                                $salesOffVal = ($plantVal == 'SEMARANG') ? '1001' : '1000';
                                                                $plantCodeVal = ($plantVal == 'SEMARANG') ? '3000' : '2000';
                                                            @endphp
                                                            Doc Type: <strong>{{ $docTypeVal }}</strong> |
                                                            Sales Org: <strong>1000</strong> |
                                                            Distr Chan: <strong>{{ $distrChanVal }}</strong> |
                                                            Division: <strong>00</strong> |
                                                            Sales Off: <strong>{{ $salesOffVal }}</strong> |
                                                            Plant: <strong>{{ $plantCodeVal }}</strong>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Line Items Table - Editable -->
                                           @if(count($lineItems) > 0)
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="mb-0 fw-bold text-emerald">
            <i class="fas fa-list-alt me-2"></i>Line Items
        </h6>
        <button type="button" class="btn btn-sm btn-outline-primary" data-draft-id="{{ $soDraft->id }}" onclick="addItemRow({{ $soDraft->id }}, event)">
            <i class="fas fa-plus me-1"></i>Add Row
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0 bg-white" id="items-table-{{ $soDraft->id }}">
            <thead class="table-dark">
                <tr>
                    <th class="text-center" style="width: 5%;">LINE</th>
                    <th style="width: 15%;">SKU</th>
                    <th style="width: 45%;">ITEM DESCRIPTION</th>
                    <th class="text-center" style="width: 12%;">QTY</th>
                    <th class="text-center" style="width: 5%;">ACT</th>
                </tr>
            </thead>
            <tbody>
                @foreach($lineItems as $idx => $item)
                <tr class="item-row" data-index="{{ $idx }}">
                    {{-- LINE NUMBER --}}
                    <td class="text-center align-middle">
                        <span class="line-number">{{ $item['LINE'] ?? $loop->iteration }}</span>
                    </td>
                    
                    {{-- SKU --}}
                    <td>
                        <input type="text" 
                               class="form-control form-control-sm item-input" 
                               name="items[{{ $idx }}][sku]" 
                               value="{{ $item['SKU'] ?? $item['sku'] ?? '' }}" 
                               placeholder="SKU"
                               onclick="event.stopPropagation();">
                    </td>
                    
                    {{-- ITEM DESCRIPTION - NEW COLUMN --}}
                    <td>
                        <input type="text" 
                               class="form-control form-control-sm item-input" 
                               name="items[{{ $idx }}][material_description]" 
                               value="{{ $item['MATERIAL_DESCRIPTION'] ?? $item['material_description'] ?? '' }}" 
                               placeholder="Item Description"
                               onclick="event.stopPropagation();">
                    </td>
                    
                    {{-- QTY --}}
                    <td>
                        <input type="number" 
                               class="form-control form-control-sm item-input qty-input text-center" 
                               name="items[{{ $idx }}][qty]" 
                               value="{{ $item['QTY'] ?? $item['qty'] ?? 0 }}" 
                               step="0.01" min="0"
                               onclick="event.stopPropagation();">
                    </td>
                    
                  
                    
                    {{-- ACTIONS - TETAP SAMA --}}
                    <td class="text-center align-middle">
                        <button type="button" class="btn btn-sm btn-outline-danger" title="Delete row" onclick="deleteItemRow(this, event)">
                            <i class="fas fa-times"></i>
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="table-secondary">
                <tr class="fw-bold">
                    <td colspan="3" class="text-end">Total:</td>
                    <td class="text-center text-primary total-qty">{{ number_format(collect($lineItems)->sum('QTY'), 1) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
@else
    <div class="alert alert-warning mb-3">
        <i class="fas fa-exclamation-triangle me-2"></i>No line items extracted.
        <button type="button" class="btn btn-sm btn-primary ms-2 add-first-row-btn" data-draft-id="{{ $soDraft->id }}" onclick="event.stopPropagation();">
            <i class="fas fa-plus me-1"></i>Add Item Manually
        </button>
    </div>
@endif
                                            
                                       <!-- Action Buttons -->
<div class="mt-3 p-3 bg-white rounded border">
    <div class="d-flex justify-content-between align-items-center">
        <div id="msg-{{ $soDraft->id }}">
            @if($soDraft->sap_so_number)
                <span class="text-success">
                    <i class="fas fa-check-circle me-2"></i>SAP SO: 
                    <strong class="text-primary">{{ $soDraft->sap_so_number }}</strong>
                </span>
            @elseif($soDraft->status === 'failed')
                <span class="text-danger"><i class="fas fa-times-circle me-2"></i>Failed - Click "Retry Create SO" to try again</span>
            @elseif(!$soDraft->is_verified)
                <span class="text-warning"><i class="fas fa-exclamation-circle me-2"></i>Fill Buyer Name & Doc Type, then Create SO</span>
            @else
                <span class="text-success"><i class="fas fa-check me-2"></i>Ready for SAP submission</span>
            @endif
        </div>
        <div class="d-flex gap-2" id="buttons-{{ $soDraft->id }}">
            <button type="button" class="btn btn-primary btn-sm save-draft-btn" data-draft-id="{{ $soDraft->id }}">
                <i class="fas fa-save me-1"></i>Save Changes
            </button>
            
            @if($soDraft->sap_so_number)
                {{-- TOMBOL TRACKING - Muncul jika sudah ada SO Number --}}
                <button type="button" 
                        class="btn btn-info btn-sm tracking-so-btn" 
                        data-so-number="{{ $soDraft->sap_so_number }}"
                        data-po-number="{{ $soDraft->purch_no_c }}"
                        data-buyer-name="{{ $soDraft->buyer_name }}"
                        onclick="event.stopPropagation(); openTrackingModal(this);">
                    <i class="fas fa-truck me-1"></i>Tracking SO
                </button>
            @else
                {{-- Tombol Create SO - selalu tampil jika belum ada SAP SO Number --}}
                <button type="button" class="btn btn-success btn-sm verify-draft-btn" data-draft-id="{{ $soDraft->id }}">
                    <i class="fas fa-rocket me-1"></i>{{ $soDraft->status === 'failed' ? 'Retry Create SO' : 'Create SO' }}
                </button>
            @endif
        </div>
    </div>
</div>

                                        @elseif($email->status === 'pending')
                                            <div class="alert alert-info mb-0"><i class="fas fa-info-circle me-2"></i>Click <strong>Process</strong> to extract data from PDF.</div>
                                        @elseif($email->status === 'processing')
                                            <div class="alert alert-info mb-0"><i class="fas fa-spinner fa-spin me-2"></i>Processing...</div>
                                        @elseif($email->status === 'failed')
                                            <div class="alert alert-danger mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Failed. Click <strong>Retry</strong>.</div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="fas fa-inbox fa-4x text-muted mb-3 d-block"></i>
                                    <h5 class="text-muted">No emails found</h5>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($emails->hasPages())
            <div class="card-footer">{{ $emails->links() }}</div>
        @endif
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Delete Email</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center py-4">
                <i class="fas fa-trash-alt fa-3x text-danger mb-3"></i>
                <p>Are you sure? This cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn"><i class="fas fa-trash me-1"></i>Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- PDF Preview Modal -->
<div class="modal fade" id="pdfPreviewModal" tabindex="-1" aria-labelledby="pdfPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="pdfPreviewModalLabel">
                    <i class="fas fa-file-pdf me-2"></i>
                    <span id="pdfPreviewFilename">PDF Preview</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" style="height: 75vh;">
                <iframe id="pdfPreviewFrame" src="" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
            <div class="modal-footer">
                <a href="#" id="pdfDownloadBtn" class="btn btn-success" target="_blank">
                    <i class="fas fa-download me-1"></i>Download
                </a>
                <a href="#" id="pdfOpenNewTabBtn" class="btn btn-info" target="_blank">
                    <i class="fas fa-external-link-alt me-1"></i>Open in New Tab
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- SO Tracking Modal -->
<div class="modal fade" id="trackingModal" tabindex="-1" aria-labelledby="trackingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="trackingModalLabel">
                    <i class="fas fa-truck me-2"></i>SO Tracking Status
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Header Info -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="bg-light rounded p-3 text-center">
                            <small class="text-muted d-block">SO Number</small>
                            <strong class="fs-5 text-primary" id="trackingSoNumber">-</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="bg-light rounded p-3 text-center">
                            <small class="text-muted d-block">PO Number</small>
                            <strong id="trackingPoNumber">-</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="bg-light rounded p-3 text-center">
                            <small class="text-muted d-block">Buyer</small>
                            <strong id="trackingBuyerName">-</strong>
                        </div>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold">Progress</span>
                        <span class="badge bg-info" id="trackingProgressBadge">0%</span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar bg-info progress-bar-striped progress-bar-animated" id="trackingProgressBar" role="progressbar" style="width: 0%"></div>
                    </div>
                </div>

                <!-- Timeline -->
                <div class="mb-4">
                    <h6 class="fw-bold mb-3"><i class="fas fa-history me-2"></i>Timeline Status</h6>
                    <div id="trackingTimeline" class="tracking-timeline">
                        <!-- Timeline items will be populated by JS -->
                        <div class="text-center py-4">
                            <div class="spinner-border text-info" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="text-muted mt-2">Loading tracking data...</p>
                        </div>
                    </div>
                </div>

                <!-- Document References -->
                <div class="mb-4">
                    <h6 class="fw-bold mb-3"><i class="fas fa-file-alt me-2"></i>Document References</h6>
                    <div class="row" id="trackingDocuments">
                        <div class="col-md-3 mb-2">
                            <div class="bg-light rounded p-2 text-center">
                                <small class="text-muted d-block">Production Order</small>
                                <strong id="docProductionOrder">-</strong>
                            </div>
                        </div>
                        <div class="col-md-3 mb-2">
                            <div class="bg-light rounded p-2 text-center">
                                <small class="text-muted d-block">Delivery</small>
                                <strong id="docDeliveryNumber">-</strong>
                            </div>
                        </div>
                        <div class="col-md-3 mb-2">
                            <div class="bg-light rounded p-2 text-center">
                                <small class="text-muted d-block">GI Document</small>
                                <strong id="docGiDocument">-</strong>
                            </div>
                        </div>
                        <div class="col-md-3 mb-2">
                            <div class="bg-light rounded p-2 text-center">
                                <small class="text-muted d-block">Shipment</small>
                                <strong id="docShipmentNumber">-</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Update Status Section -->
                <div class="border-top pt-3">
                    <h6 class="fw-bold mb-3"><i class="fas fa-edit me-2"></i>Update Status</h6>
                    <div class="row">
                        <div class="col-md-5">
                            <select class="form-select" id="newStatusSelect">
                                <option value="">-- Select New Status --</option>
                                <option value="so_created">SO Created</option>
                                <option value="in_production">In Production</option>
                                <option value="production_completed">Production Completed</option>
                                <option value="in_warehouse">In Warehouse</option>
                                <option value="goods_issue">Goods Issue (GI)</option>
                                <option value="shipped">Shipped</option>
                                <option value="delivered">Delivered</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <input type="text" class="form-control" id="statusDescription" placeholder="Description (optional)">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-primary w-100" id="updateStatusBtn">
                                <i class="fas fa-save"></i> Update
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-info" id="refreshTrackingBtn">
                    <i class="fas fa-sync-alt me-1"></i>Refresh
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
.card-header { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
.bg-emerald { background-color: #10b981 !important; }
.text-emerald { color: #10b981 !important; }
.bg-emerald-pale { background-color: #d1fae5; }
.bg-purple { background-color: #8b5cf6 !important; }

/* Tracking Timeline Styles */
.tracking-timeline {
    position: relative;
    padding-left: 30px;
}
.tracking-timeline::before {
    content: '';
    position: absolute;
    left: 10px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #dee2e6;
}
.timeline-item {
    position: relative;
    padding-bottom: 20px;
    padding-left: 20px;
}
.timeline-item:last-child {
    padding-bottom: 0;
}
.timeline-item .timeline-icon {
    position: absolute;
    left: -26px;
    top: 0;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    z-index: 1;
}
.timeline-item.completed .timeline-icon {
    background: #10b981;
    color: white;
}
.timeline-item.current .timeline-icon {
    background: #3b82f6;
    color: white;
    animation: pulse 2s infinite;
}
.timeline-item.pending .timeline-icon {
    background: #e5e7eb;
    color: #9ca3af;
}
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(59, 130, 246, 0); }
    100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
}
.timeline-item .timeline-content {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 10px 15px;
}
.timeline-item.current .timeline-content {
    background: #eff6ff;
    border: 1px solid #3b82f6;
}
.timeline-item.completed .timeline-content {
    background: #ecfdf5;
}
.table-success-soft { background-color: rgba(16, 185, 129, 0.05); }
.avatar-circle { width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-weight: bold; }
.toggle-icon { transition: transform 0.3s; }
.email-row.expanded .toggle-icon { transform: rotate(90deg); }
.buyer-name-input, .doc-type-input { border: 1px solid #ffc107; background-color: #fffbeb; }
.buyer-name-input:focus, .doc-type-input:focus { background-color: #fff; border-color: #10b981; box-shadow: 0 0 0 0.2rem rgba(16, 185, 129, 0.25); }

/* Editable Items Table */
.item-input {
    border: 1px solid #dee2e6;
    transition: all 0.2s ease;
}
.item-input:focus {
    border-color: #10b981;
    box-shadow: 0 0 0 0.15rem rgba(16, 185, 129, 0.2);
}
.item-row:hover {
    background-color: #f8f9fa;
}
.qty-input, .price-input {
    font-weight: 600;
}
.delete-row-btn {
    opacity: 0.5;
    transition: opacity 0.2s;
}
.item-row:hover .delete-row-btn {
    opacity: 1;
}
.delete-row-btn:hover {
    background-color: #ef4444 !important;
    border-color: #ef4444 !important;
    color: white !important;
}
.add-row-btn:hover {
    background-color: #10b981 !important;
    border-color: #10b981 !important;
    color: white !important;
}

/* PDF Dropdown - Fixed Flickering */
.dropdown-menu {
    min-width: 180px;
    z-index: 1050;
    margin-top: 2px !important;
}

.dropdown-item {
    padding: 10px 16px;
    transition: background-color 0.15s ease;
    cursor: pointer;
}

.dropdown-item:hover {
    background-color: #e9ecef;
}

/* Prevent flickering - keep dropdown stable */
.dropdown.show .dropdown-menu {
    display: block;
    opacity: 1;
    pointer-events: auto;
}

/* Ensure dropdown stays on top and doesn't flicker */
.table .dropdown {
    position: relative;
}

.table .dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    left: auto;
}

/* Prevent row hover effect when dropdown is open */
.email-row:has(.dropdown.show) {
    background-color: inherit !important;
}

/* Stable hover area for dropdown items */
.dropdown-menu li {
    display: block;
    width: 100%;
}

.dropdown-menu .dropdown-item {
    display: block;
    width: 100%;
    white-space: nowrap;
}
</style>
@endsection

@section('scripts')
<script>
// ==========================================
// GLOBAL FUNCTION: OPEN TRACKING MODAL
// ==========================================
function openTrackingModal(btn) {
    var $btn = $(btn);
    var soNumber = $btn.data('so-number');
    var poNumber = $btn.data('po-number');
    var buyerName = $btn.data('buyer-name');
    
    console.log('openTrackingModal called:', soNumber, poNumber, buyerName);
    
    // Set header info
    $('#trackingSoNumber').text(soNumber || '-');
    $('#trackingPoNumber').text(poNumber || '-');
    $('#trackingBuyerName').text(buyerName || '-');
    
    // Store current SO number globally
    window.currentTrackingSoNumber = soNumber;
    
    // Reset timeline to loading state
    $('#trackingTimeline').html(
        '<div class="text-center py-4">' +
        '<div class="spinner-border text-info" role="status">' +
        '<span class="visually-hidden">Loading...</span>' +
        '</div>' +
        '<p class="text-muted mt-2">Loading tracking data...</p>' +
        '</div>'
    );
    
    // Reset progress
    $('#trackingProgressBar').css('width', '0%');
    $('#trackingProgressBadge').text('0%');
    
    // Show modal
    var modalElement = document.getElementById('trackingModal');
    if (modalElement) {
        var trackingModal = new bootstrap.Modal(modalElement);
        trackingModal.show();
        
        // Load tracking data
        loadTrackingDataGlobal(soNumber);
    } else {
        alert('Error: Modal tracking tidak ditemukan!');
    }
}

// Global function to load tracking data
function loadTrackingDataGlobal(soNumber) {
    console.log('Loading tracking data for:', soNumber);
    
    $.ajax({
        url: '/so-tracking/' + soNumber,
        type: 'GET',
        success: function(response) {
            console.log('Tracking response:', response);
            if (response.success) {
                renderTrackingDataGlobal(response.data);
            } else {
                $('#trackingTimeline').html(
                    '<div class="alert alert-warning">' +
                    '<i class="fas fa-exclamation-triangle me-2"></i>' +
                    (response.message || 'Failed to load tracking data') +
                    '</div>'
                );
            }
        },
        error: function(xhr) {
            console.error('Tracking error:', xhr);
            var errorMsg = xhr.responseJSON ? xhr.responseJSON.message : 'Error loading tracking data';
            $('#trackingTimeline').html(
                '<div class="alert alert-danger">' +
                '<i class="fas fa-times-circle me-2"></i>' +
                errorMsg +
                '</div>'
            );
        }
    });
}

// Global function to render tracking data
function renderTrackingDataGlobal(data) {
    // Update progress
    $('#trackingProgressBar').css('width', data.progress + '%');
    $('#trackingProgressBadge').text(data.progress + '%');
    
    // Update documents
    $('#docProductionOrder').text(data.documents && data.documents.production_order ? data.documents.production_order : '-');
    $('#docDeliveryNumber').text(data.documents && data.documents.delivery_number ? data.documents.delivery_number : '-');
    $('#docGiDocument').text(data.documents && data.documents.gi_document ? data.documents.gi_document : '-');
    $('#docShipmentNumber').text(data.documents && data.documents.shipment_number ? data.documents.shipment_number : '-');
    
    // Update current status in select
    $('#newStatusSelect').val(data.current_status);
    
    // Render timeline
    var timelineHtml = '';
    
    if (data.timeline && data.timeline.length > 0) {
        for (var i = 0; i < data.timeline.length; i++) {
            var item = data.timeline[i];
            var statusClass = 'pending';
            if (item.completed) {
                statusClass = item.is_current ? 'current' : 'completed';
            }
            
            var timestamp = item.timestamp ? formatDateTimeGlobal(item.timestamp) : '';
            
            timelineHtml += '<div class="timeline-item ' + statusClass + '">' +
                '<div class="timeline-icon">' +
                '<i class="fas ' + item.icon + '"></i>' +
                '</div>' +
                '<div class="timeline-content">' +
                '<div class="d-flex justify-content-between align-items-start">' +
                '<div>' +
                '<strong>' + item.label + '</strong>' +
                '<p class="mb-0 text-muted small">' + item.description + '</p>' +
                '</div>' +
                (timestamp ? '<small class="text-muted">' + timestamp + '</small>' : '') +
                '</div>' +
                '</div>' +
                '</div>';
        }
    }
    
    $('#trackingTimeline').html(timelineHtml || '<div class="text-muted">No timeline data</div>');
}

// Global function to format datetime
function formatDateTimeGlobal(dateString) {
    if (!dateString) return '';
    var date = new Date(dateString);
    return date.toLocaleDateString('id-ID', { 
        day: '2-digit', 
        month: 'short', 
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Global function untuk delete row - dipanggil dari onclick
function deleteItemRow(btn, e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    var row = $(btn).closest('tr.item-row');
    var table = row.closest('table');
    var tbody = table.find('tbody');
    var rowCount = tbody.find('tr.item-row').length;
    
    console.log('Delete row clicked. Total rows:', rowCount);
    
    // Don't delete if only 1 row left
    if (rowCount <= 1) {
        alert('At least one item is required');
        return false;
    }
    
    // Confirm delete
    if (!confirm('Delete this row?')) {
        return false;
    }
    
    // Remove the row
    row.css('background-color', '#fee2e2');
    row.fadeOut(300, function() {
        $(this).remove();
        
        // Update line numbers
        tbody.find('tr.item-row').each(function(idx) {
            $(this).attr('data-index', idx);
            $(this).find('.line-number').text(idx + 1);
            $(this).find('input, select').each(function() {
                var name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/items\[\d+\]/, 'items[' + idx + ']'));
                }
            });
        });
        
        // Recalculate totals
        var totalQty = 0;
        var totalAmount = 0;
        tbody.find('tr.item-row').each(function() {
            var qty = parseFloat($(this).find('.qty-input').val()) || 0;
            var price = parseFloat($(this).find('.price-input').val()) || 0;
            totalQty += qty;
            totalAmount += qty * price;
        });
        table.find('.total-qty').text(totalQty.toFixed(1));
        table.find('.total-amount').text('$' + totalAmount.toFixed(2));
    });
    
    return false;
}

function addItemRow(draftId, e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    var table = $('#items-table-' + draftId);
    var tbody = table.find('tbody');
    var newIndex = tbody.find('tr.item-row').length;
    
    var newRowHtml = `
        <tr class="item-row" data-index="${newIndex}">
            <td class="text-center align-middle">
                <span class="line-number">${newIndex + 1}</span>
            </td>
            <td>
                <input type="text" 
                       class="form-control form-control-sm item-input" 
                       name="items[${newIndex}][sku]" 
                       placeholder="SKU">
            </td>
            <td>
                <input type="text" 
                       class="form-control form-control-sm item-input" 
                       name="items[${newIndex}][material_description]" 
                       placeholder="Item Description">
            </td>
            <td>
                <input type="number" 
                       class="form-control form-control-sm item-input qty-input text-center" 
                       name="items[${newIndex}][qty]" 
                       value="1" 
                       step="0.01" 
                       min="0">
            </td>
           
            <td class="text-center align-middle">
                <button type="button" 
                        class="btn btn-sm btn-outline-danger" 
                        title="Delete row" 
                        onclick="deleteItemRow(this, event)">
                    <i class="fas fa-times"></i>
                </button>
            </td>
        </tr>
    `;
    
    tbody.append(newRowHtml);
    
    // Focus on the new SKU input
    tbody.find('tr.item-row:last input[name*="[sku]"]').focus();
    
    // Recalculate totals
    var totalQty = 0;
    tbody.find('tr.item-row').each(function() {
        totalQty += parseFloat($(this).find('.qty-input').val()) || 0;
    });
    table.find('.total-qty').text(totalQty.toFixed(1));
    
    console.log('Row added. Total rows:', tbody.find('tr.item-row').length);
    
    return false;
}

// Global function untuk preview PDF
function previewPdf(emailId, filename) {
    var previewUrl = '/files/download/pdf/' + emailId + '?inline=1';
    var downloadUrl = '/files/download/pdf/' + emailId;
    
    $('#pdfPreviewFilename').text(filename || 'PDF Preview');
    $('#pdfPreviewFrame').attr('src', previewUrl);
    $('#pdfDownloadBtn').attr('href', downloadUrl);
    $('#pdfOpenNewTabBtn').attr('href', previewUrl);
    
    var modal = new bootstrap.Modal(document.getElementById('pdfPreviewModal'));
    modal.show();
    
    return false;
}

$(document).ready(function() {
    // Toggle rows
    $('.email-row').click(function() {
        const id = $(this).data('email-id');
        $(this).toggleClass('expanded');
        $(`.line-items-row[data-parent="${id}"]`).toggleClass('d-none');
    });
    
    // Prevent clicks inside expanded row from bubbling up
    $('.line-items-row').on('click', function(e) {
        e.stopPropagation();
    });
    
    // Prevent clicks on inputs, buttons, selects from closing row
    $(document).on('click', '.item-input, .delete-row-btn, .add-row-btn, .save-draft-btn, .verify-draft-btn, .create-so-btn, .tracking-so-btn, .buyer-name-input, .doc-type-input, .po-number-input', function(e) {
        e.stopPropagation();
    });

    // Refresh Emails
    $('#refreshEmailsBtn').click(function() {
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Refreshing...');
        $.post('{{ route("emails.refresh") }}', {_token: '{{ csrf_token() }}'})
            .done(function(r) { showAlert('success', r.message || 'Done!'); setTimeout(() => location.reload(), 1500); })
            .fail(function(x) { showAlert('danger', x.responseJSON?.message || 'Error'); btn.prop('disabled', false).html('<i class="fas fa-sync-alt me-2"></i>Refresh Emails'); });
    });

    // Process PDF
    $('.process-pdf-btn').click(function(e) {
        e.stopPropagation();
        const btn = $(this), id = btn.data('email-id');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        $.post(`/emails/${id}/process-pdf`, {_token: '{{ csrf_token() }}'})
            .done(function() { showAlert('success', 'Processed!'); setTimeout(() => location.reload(), 1500); })
            .fail(function(x) { showAlert('danger', x.responseJSON?.message || 'Error'); btn.prop('disabled', false).html('<i class="fas fa-cog"></i>'); });
    });

// Calculate total qty when changed
$(document).on('input', '.qty-input', function() {
    const table = $(this).closest('table');
    var totalQty = 0;
    table.find('.qty-input').each(function() {
        totalQty += parseFloat($(this).val()) || 0;
    });
    table.find('.total-qty').text(totalQty.toFixed(1));
        
        // Recalculate table totals
        recalculateTableTotals(row.closest('table'));
    });

    // Recalculate table totals
    function recalculateTableTotals(table) {
        let totalQty = 0;
        let totalAmount = 0;
        
        table.find('tbody tr.item-row').each(function() {
            totalQty += parseFloat($(this).find('.qty-input').val()) || 0;
            const qty = parseFloat($(this).find('.qty-input').val()) || 0;
            const price = parseFloat($(this).find('.price-input').val()) || 0;
            totalAmount += qty * price;
        });
        
        table.find('.total-qty').text(totalQty.toFixed(1));
        table.find('.total-amount').text('$' + totalAmount.toFixed(2));
    }

    // Add Row button
    $(document).on('click', '.add-row-btn, .add-first-row-btn', function(e) {
        e.stopPropagation();
        const draftId = $(this).data('draft-id');
        const table = $(`#items-table-${draftId}`);
        
        // If no table exists (no items), create one
        if (table.length === 0) {
            createItemsTable(draftId, $(this).closest('.p-3'));
            return;
        }
        
        const tbody = table.find('tbody');
        const newIndex = tbody.find('tr.item-row').length;
        const newRow = createItemRow(newIndex);
        tbody.append(newRow);
        
        // Update line numbers
        updateLineNumbers(tbody);
    });

    // Create items table when none exists
    function createItemsTable(draftId, container) {
        const tableHtml = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0 fw-bold text-emerald"><i class="fas fa-list-alt me-2"></i>Line Items</h6>
                <button type="button" class="btn btn-sm btn-outline-primary add-row-btn" data-draft-id="${draftId}" onclick="event.stopPropagation();">
                    <i class="fas fa-plus me-1"></i>Add Row
                </button>
            </div>
            
                    <tbody></tbody>
                    <tfoot class="table-secondary">
                        <tr class="fw-bold">
                            <td colspan="3" class="text-end">Total:</td>
                            <td class="text-center text-primary total-qty">0.0</td>
                            <td></td>
                            <td></td>
                            <td class="text-end text-success total-amount">$0.00</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        `;
        
        container.find('.alert-warning').replaceWith(tableHtml);
        
        // Add first row
        const tbody = $(`#items-table-${draftId} tbody`);
        tbody.append(createItemRow(0));
    }

    // Create new item row HTML
    function createItemRow(index) {
        return `
            <tr class="item-row" data-index="${index}">
                <td class="text-center align-middle"><span class="line-number">${index + 1}</span></td>
                <td><input type="text" class="form-control form-control-sm item-input" name="items[${index}][sku]" placeholder="SKU"></td>
                <td><input type="text" class="form-control form-control-sm item-input" name="items[${index}][description]" placeholder="Description"></td>
                <td><input type="number" class="form-control form-control-sm item-input qty-input text-center" name="items[${index}][qty]" value="1" step="0.01" min="0"></td>
                <td><input type="number" class="form-control form-control-sm item-input price-input text-end" name="items[${index}][unit_price]" value="0" step="0.01" min="0"></td>
                <td class="text-end align-middle"><strong class="text-success item-total">$0.00</strong></td>
                <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-outline-danger" title="Delete row" onclick="deleteItemRow(this, event)"><i class="fas fa-times"></i></button></td>
            </tr>
        `;
    }

    // Delete Row button - dengan konfirmasi
    // Menggunakan jQuery delegate sebagai backup
    $(document).on('click', '.delete-row-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        deleteItemRow(this, e);
        return false;
    });

    // Update line numbers after delete
    function updateLineNumbers(tbody) {
        tbody.find('tr.item-row').each(function(idx) {
            $(this).attr('data-index', idx);
            $(this).find('.line-number').text(idx + 1);
            // Update input names
            $(this).find('input, select').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/items\[\d+\]/, `items[${idx}]`));
                }
            });
        });
    }

    // Collect items data from table
    function collectItemsData(draftId) {
    const items = [];
    $(`#items-table-${draftId} tbody tr.item-row`).each(function(idx) {
        const row = $(this);
        
        // Collect data from each input field
        const sku = row.find('input[name*="[sku]"]').val()?.trim() || '';
        const materialDescription = row.find('input[name*="[material_description]"]').val()?.trim() || '';
        const qty = parseFloat(row.find('.qty-input').val()) || 0;
        
        // Only add if there's meaningful data
        if (sku || materialDescription || qty > 0) {
            items.push({
                sku: sku,
                material_description: materialDescription,
                qty: qty
            });
        }
    });
    return items;
}

    // ==========================================
    // Save Draft (with items) - UPDATED dengan PLANT & ORDER_TYPE
    // ==========================================
    $('.save-draft-btn').click(function(e) {
        e.stopPropagation();
        const btn = $(this), draftId = btn.data('draft-id');
        const parentRow = btn.closest('.line-items-row');
        const poNumber = parentRow.find('.po-number-input').val();
        const buyerName = parentRow.find('.buyer-name-input').val();
        const docType = parentRow.find('.doc-type-input').val();
        // BARU: Ambil nilai PLANT dan ORDER_TYPE
        const plant = parentRow.find('.plant-input').val();
        const orderType = parentRow.find('.order-type-input').val();
        const items = collectItemsData(draftId);
        
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        
        $.ajax({
            url: `/so-drafts/${draftId}`,
            type: 'POST',
            data: { 
                _method: 'PUT',
                purch_no_c: poNumber,
                buyer_name: buyerName, 
                doc_type: docType,
                plant: plant,           // BARU
                order_type: orderType,  // BARU
                items: items,
                _token: '{{ csrf_token() }}' 
            },
            success: function() {
                showAlert('success', 'Changes saved!');
                btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i>Save Changes');
                // Update SAP Settings Preview
                updateSapSettingsPreview(parentRow, plant, orderType);
            },
            error: function(x) {
                showAlert('danger', x.responseJSON?.message || 'Error saving');
                btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i>Save Changes');
            }
        });
    });

    // ==========================================
    // Verify & Create SO - UPDATED dengan PLANT & ORDER_TYPE
    // ==========================================
    $('.verify-draft-btn').click(function(e) {
        e.stopPropagation();
        const btn = $(this), draftId = btn.data('draft-id');
        const parentRow = btn.closest('.line-items-row');
        const poNumber = parentRow.find('.po-number-input').val()?.trim();
        const buyerName = parentRow.find('.buyer-name-input').val()?.trim();
        const docType = parentRow.find('.doc-type-input').val();
        // BARU: Ambil nilai PLANT dan ORDER_TYPE
        const plant = parentRow.find('.plant-input').val();
        const orderType = parentRow.find('.order-type-input').val();
        const poDate = parentRow.find('input[type="date"]').val() || 'N/A';
        const items = collectItemsData(draftId);
        
        // Validasi - UPDATED
        if (!poNumber) { showAlert('danger', 'PO Number is required!'); parentRow.find('.po-number-input').focus(); return; }
        if (!buyerName) { showAlert('danger', 'Buyer Name is required!'); parentRow.find('.buyer-name-input').focus(); return; }
        if (!plant) { showAlert('danger', 'Plant is required!'); parentRow.find('.plant-input').focus(); return; }
        if (!orderType) { showAlert('danger', 'Order Type is required!'); parentRow.find('.order-type-input').focus(); return; }
        if (items.length === 0) { showAlert('danger', 'At least one item is required!'); return; }
        
        let hasError = false;
        items.forEach((item, idx) => {
            if (!item.sku) { showAlert('warning', `Line ${idx + 1}: SKU is empty`); hasError = true; }
            if (item.qty <= 0) { showAlert('warning', `Line ${idx + 1}: QTY must be greater than 0`); hasError = true; }
        });
        if (hasError) return;
        
        // Hitung Doc Type berdasarkan Plant & Order Type
        const calculatedDocType = (orderType === 'EXPORT') ? 'ZOR1' : 'ZOR3';
        const distrChan = (orderType === 'EXPORT') ? '10' : '20';
        const salesOff = (plant === 'SEMARANG') ? '1001' : '1000';
        const plantCode = (plant === 'SEMARANG') ? '3000' : '2000';
        
        Swal.fire({
            title: 'Verify & Create Sales Order?',
            html: `
                <div class="text-start">
                    <div class="alert alert-warning mb-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <small><strong>This will:</strong></small>
                        <ol class="mb-0 mt-2 small">
                            <li>Verify the draft data</li>
                            <li>Create Sales Order in SAP system</li>
                        </ol>
                    </div>
                    <table class="table table-sm table-bordered mb-0">
                        <tr><td class="fw-bold bg-light" style="width: 40%;">PO Number:</td><td>${poNumber}</td></tr>
                        <tr><td class="fw-bold bg-light">Buyer Name:</td><td>${buyerName}</td></tr>
                        <tr class="table-info">
                            <td class="fw-bold">Plant:</td>
                            <td><strong>${plant}</strong> (${plantCode})</td>
                        </tr>
                        <tr class="table-info">
                            <td class="fw-bold">Order Type:</td>
                            <td><strong>${orderType}</strong></td>
                        </tr>
                        <tr>
                            <td class="fw-bold bg-light">Doc Type (auto):</td>
                            <td>${calculatedDocType}</td>
                        </tr>
                        <tr>
                            <td class="fw-bold bg-light">Distr Chan (auto):</td>
                            <td>${distrChan}</td>
                        </tr>
                        <tr>
                            <td class="fw-bold bg-light">Sales Off (auto):</td>
                            <td>${salesOff}</td>
                        </tr>
                        <tr><td class="fw-bold bg-light">Line Items:</td><td><span class="badge bg-primary">${items.length} items</span></td></tr>
                    </table>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-rocket me-2"></i>Yes, Proceed!',
            cancelButtonText: '<i class="fas fa-times me-2"></i>Cancel',
            reverseButtons: true,
            width: '600px'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Processing...',
                    html: '<div class="text-center py-4"><div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;"></div><p class="mb-2"><strong>Step 1 of 3:</strong> Saving data...</p><div class="progress mt-3" style="height: 8px;"><div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width: 33%"></div></div></div>',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false
                });
                
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Processing...');
                
                // Step 1: Save data
                $.ajax({
                    url: `/so-drafts/${draftId}`,
                    type: 'POST',
                    data: { 
                        _method: 'PUT', 
                        purch_no_c: poNumber, 
                        buyer_name: buyerName, 
                        doc_type: calculatedDocType,
                        plant: plant,
                        order_type: orderType,
                        items: items, 
                        _token: '{{ csrf_token() }}' 
                    },
                    success: function() {
                        // Step 2: Verify
                        Swal.update({ html: '<div class="text-center py-4"><div class="spinner-border text-info mb-3" style="width: 3rem; height: 3rem;"></div><p class="mb-2"><strong>Step 2 of 3:</strong> Verifying data...</p><div class="progress mt-3" style="height: 8px;"><div class="progress-bar progress-bar-striped progress-bar-animated bg-info" style="width: 66%"></div></div></div>' });
                        
                        $.post(`/so-drafts/${draftId}/verify`, { 
                            buyer_name: buyerName, 
                            plant: plant,
                            order_type: orderType,
                            _token: '{{ csrf_token() }}' 
                        })
                        .done(function() {
                            // Step 3: Create SO in SAP
                            Swal.update({ 
                                title: 'Creating Sales Order...', 
                                html: '<div class="text-center py-4"><div class="spinner-border text-success mb-3" style="width: 3rem; height: 3rem;"></div><p class="mb-2"><strong>Step 3 of 3:</strong> Creating SO in SAP...</p><p class="text-muted small">PO: ' + poNumber + ' | Plant: ' + plant + ' | Type: ' + orderType + '</p><div class="progress mt-3" style="height: 8px;"><div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 100%"></div></div></div>' 
                            });
                            
                            $.ajax({
                                url: `/sap/create-so/${draftId}`,
                                type: 'POST',
                                data: { _token: '{{ csrf_token() }}' },
                                success: function(response) {
                                    if (response.success) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Success!',
                                            html: `<div class="text-center">
                                                <p class="fs-5 mb-3">Sales Order has been created successfully!</p>
                                                <div class="alert alert-success mb-3">
                                                    <h3 class="mb-2">${response.so_number}</h3>
                                                    <small class="text-muted">SAP Sales Order Number</small>
                                                </div>
                                                <table class="table table-sm table-bordered mb-0">
                                                    <tr><td class="fw-bold text-end" style="width: 50%;">PO Number:</td><td class="text-start">${response.po_number || poNumber}</td></tr>
                                                    <tr><td class="fw-bold text-end">Buyer:</td><td class="text-start">${buyerName}</td></tr>
                                                    <tr><td class="fw-bold text-end">Plant:</td><td class="text-start">${response.plant || plant}</td></tr>
                                                    <tr><td class="fw-bold text-end">Order Type:</td><td class="text-start">${response.order_type || orderType}</td></tr>
                                                    <tr><td class="fw-bold text-end">Status:</td><td class="text-start"><span class="badge bg-success">Processed</span></td></tr>
                                                </table>
                                            </div>`,
                                            confirmButtonColor: '#10b981',
                                            confirmButtonText: '<i class="fas fa-check me-2"></i>OK',
                                            allowOutsideClick: false
                                        }).then(() => { setTimeout(() => location.reload(), 1000); });
                                    } else {
                                        Swal.fire({ 
                                            icon: 'error', 
                                            title: 'Failed to Create SO', 
                                            html: `<div class="text-center">
                                                <p class="text-danger mb-3">${response.message || 'Unknown error'}</p>
                                                <div class="alert alert-danger mb-0">
                                                    <p class="mb-2"><strong>Possible causes:</strong></p>
                                                    <ul class="text-start small mb-0">
                                                        <li>Invalid Buyer Name (must match SAP Customer NAME1)</li>
                                                        <li>Material (SKU) not found in SAP</li>
                                                        <li>Invalid Plant or Order Type combination</li>
                                                        <li>SAP connection timeout</li>
                                                    </ul>
                                                </div>
                                            </div>`, 
                                            confirmButtonColor: '#ef4444' 
                                        });
                                        btn.prop('disabled', false).html('<i class="fas fa-rocket me-1"></i>Create SO');
                                    }
                                },
                                error: function(xhr) {
                                    Swal.fire({ 
                                        icon: 'error', 
                                        title: 'Connection Error', 
                                        text: xhr.responseJSON?.message || 'Failed to connect to SAP', 
                                        confirmButtonColor: '#ef4444' 
                                    });
                                    btn.prop('disabled', false).html('<i class="fas fa-rocket me-1"></i>Create SO');
                                }
                            });
                        })
                        .fail(function(x) { 
                            Swal.fire({ 
                                icon: 'error', 
                                title: 'Verification Failed', 
                                text: x.responseJSON?.message || 'Verification error', 
                                confirmButtonColor: '#ef4444' 
                            });
                            btn.prop('disabled', false).html('<i class="fas fa-rocket me-1"></i>Create SO'); 
                        });
                    },
                    error: function(x) { 
                        Swal.fire({ 
                            icon: 'error', 
                            title: 'Save Failed', 
                            text: x.responseJSON?.message || 'Save error', 
                            confirmButtonColor: '#ef4444' 
                        });
                        btn.prop('disabled', false).html('<i class="fas fa-rocket me-1"></i>Create SO'); 
                    }
                });
            }
        });
    });

    // ==========================================
    // BARU: Update SAP Settings Preview
    // ==========================================
    function updateSapSettingsPreview(parentRow, plant, orderType) {
        const docType = (orderType === 'EXPORT') ? 'ZOR1' : 'ZOR3';
        const distrChan = (orderType === 'EXPORT') ? '10' : '20';
        const salesOff = (plant === 'SEMARANG') ? '1001' : '1000';
        const plantCode = (plant === 'SEMARANG') ? '3000' : '2000';
        
        const previewText = `Doc Type: <strong>${docType}</strong> | Sales Org: <strong>1000</strong> | Distr Chan: <strong>${distrChan}</strong> | Division: <strong>00</strong> | Sales Off: <strong>${salesOff}</strong> | Plant: <strong>${plantCode}</strong>`;
        
        parentRow.find('.sap-settings-text').html(previewText);
    }
    
    // ==========================================
    // BARU: Auto-update preview saat dropdown berubah
    // ==========================================
    $(document).on('change', '.plant-input, .order-type-input', function() {
        const parentRow = $(this).closest('.line-items-row');
        const plant = parentRow.find('.plant-input').val() || 'SURABAYA';
        const orderType = parentRow.find('.order-type-input').val() || 'EXPORT';
        updateSapSettingsPreview(parentRow, plant, orderType);
    });


    // Delete Email
    let emailToDelete = null;
    $('.delete-email-btn').click(function(e) { 
        e.stopPropagation();
        emailToDelete = $(this).data('email-id'); 
        $('#deleteModal').modal('show'); 
    });
    
    $('#confirmDeleteBtn').click(function() {
        if (!emailToDelete) return;
        $.ajax({ url: `/emails/${emailToDelete}`, type: 'DELETE', data: {_token: '{{ csrf_token() }}'} })
            .done(function() { $('#deleteModal').modal('hide'); showAlert('success', 'Deleted!'); setTimeout(() => location.reload(), 1000); })
            .fail(function(x) { showAlert('danger', x.responseJSON?.message || 'Error'); });
    });

    // Show alert
    function showAlert(type, msg) {
        const icons = {success: 'check-circle', danger: 'exclamation-circle', warning: 'exclamation-triangle', info: 'info-circle'};
        const alert = $(`<div class="alert alert-${type} alert-dismissible fade show position-fixed shadow-lg" style="top:20px;right:20px;z-index:9999;min-width:300px;"><i class="fas fa-${icons[type]} me-2"></i>${msg}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`);
        $('body').append(alert);
        setTimeout(() => alert.alert('close'), 5000);
    }

    // Make showAlert global for tracking script
    window.showAlert = showAlert;
});
</script>

{{-- SO TRACKING SCRIPT - SEPARATE FOR EASIER DEBUGGING --}}
<script>
$(document).ready(function() {
    console.log('=== SO TRACKING SCRIPT LOADED ===');
    
    // ==========================================
    // SO TRACKING FUNCTIONALITY
    // ==========================================
    let currentSoNumber = null;
    
    // Check if tracking buttons exist
    const trackingBtns = $('.tracking-so-btn');
    console.log('Found tracking buttons:', trackingBtns.length);
    
    // Tracking button click handler
    $(document).on('click', '.tracking-so-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const soNumber = $(this).data('so-number');
        const poNumber = $(this).data('po-number');
        const buyerName = $(this).data('buyer-name');
        
        console.log('Tracking button clicked:', {soNumber, poNumber, buyerName});
        
        currentSoNumber = soNumber;
        
        // Set header info
        $('#trackingSoNumber').text(soNumber || '-');
        $('#trackingPoNumber').text(poNumber || '-');
        $('#trackingBuyerName').text(buyerName || '-');
        
        // Reset timeline to loading state
        $('#trackingTimeline').html(`
            <div class="text-center py-4">
                <div class="spinner-border text-info" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-muted mt-2">Loading tracking data...</p>
            </div>
        `);
        
        // Reset progress
        $('#trackingProgressBar').css('width', '0%');
        $('#trackingProgressBadge').text('0%');
        
        // Check if modal exists
        const modalElement = document.getElementById('trackingModal');
        console.log('Modal element found:', !!modalElement);
        
        if (modalElement) {
            // Show modal
            const trackingModal = new bootstrap.Modal(modalElement);
            trackingModal.show();
            
            // Load tracking data
            loadTrackingData(soNumber);
        } else {
            alert('Error: Tracking modal not found!');
        }
    });
    
    // Load tracking data from API
    function loadTrackingData(soNumber) {
        console.log('Loading tracking data for:', soNumber);
        
        $.ajax({
            url: `/so-tracking/${soNumber}`,
            type: 'GET',
            success: function(response) {
                console.log('Tracking response:', response);
                if (response.success) {
                    renderTrackingData(response.data);
                } else {
                    $('#trackingTimeline').html(`
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            ${response.message || 'Failed to load tracking data'}
                        </div>
                    `);
                }
            },
            error: function(xhr) {
                console.error('Tracking error:', xhr);
                const errorMsg = xhr.responseJSON?.message || 'Error loading tracking data';
                $('#trackingTimeline').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-times-circle me-2"></i>
                        ${errorMsg}
                    </div>
                `);
            }
        });
    }
    
    // Render tracking data
    function renderTrackingData(data) {
        // Update progress
        $('#trackingProgressBar').css('width', data.progress + '%');
        $('#trackingProgressBadge').text(data.progress + '%');
        
        // Update documents
        $('#docProductionOrder').text(data.documents?.production_order || '-');
        $('#docDeliveryNumber').text(data.documents?.delivery_number || '-');
        $('#docGiDocument').text(data.documents?.gi_document || '-');
        $('#docShipmentNumber').text(data.documents?.shipment_number || '-');
        
        // Update current status in select
        $('#newStatusSelect').val(data.current_status);
        
        // Render timeline
        let timelineHtml = '';
        
        if (data.timeline && data.timeline.length > 0) {
            data.timeline.forEach(function(item) {
                let statusClass = 'pending';
                if (item.completed) {
                    statusClass = item.is_current ? 'current' : 'completed';
                }
                
                const timestamp = item.timestamp ? formatDateTime(item.timestamp) : '';
                
                timelineHtml += `
                    <div class="timeline-item ${statusClass}">
                        <div class="timeline-icon">
                            <i class="fas ${item.icon}"></i>
                        </div>
                        <div class="timeline-content">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong>${item.label}</strong>
                                    <p class="mb-0 text-muted small">${item.description}</p>
                                </div>
                                ${timestamp ? `<small class="text-muted">${timestamp}</small>` : ''}
                            </div>
                        </div>
                    </div>
                `;
            });
        }
        
        $('#trackingTimeline').html(timelineHtml || '<div class="text-muted">No timeline data</div>');
    }
    
    // Format datetime
    function formatDateTime(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID', { 
            day: '2-digit', 
            month: 'short', 
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    // Refresh tracking button
    $('#refreshTrackingBtn').click(function() {
        if (window.currentTrackingSoNumber) {
            const btn = $(this);
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Loading...');
            
            loadTrackingDataGlobal(window.currentTrackingSoNumber);
            
            setTimeout(function() {
                btn.prop('disabled', false).html('<i class="fas fa-sync-alt me-1"></i>Refresh');
            }, 1000);
        }
    });
    
    // Update status button
    $('#updateStatusBtn').click(function() {
        const newStatus = $('#newStatusSelect').val();
        const description = $('#statusDescription').val();
        
        if (!newStatus) {
            alert('Please select a status');
            return;
        }
        
        if (!window.currentTrackingSoNumber) {
            alert('No SO Number selected');
            return;
        }
        
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        
        $.ajax({
            url: '/so-tracking/' + window.currentTrackingSoNumber + '/status',
            type: 'POST',
            data: {
                status: newStatus,
                description: description,
                _token: $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert(response.message || 'Status updated!');
                    loadTrackingDataGlobal(window.currentTrackingSoNumber);
                    $('#statusDescription').val('');
                } else {
                    alert(response.message || 'Failed to update status');
                }
                btn.prop('disabled', false).html('<i class="fas fa-save"></i> Update');
            },
            error: function(xhr) {
                var errMsg = xhr.responseJSON ? xhr.responseJSON.message : 'Error updating status';
                alert(errMsg);
                btn.prop('disabled', false).html('<i class="fas fa-save"></i> Update');
            }
        });
    });
    
    console.log('=== SO TRACKING SCRIPT READY ===');
});
</script>
{{-- ========== MULAI COPY DARI SINI ========== --}}

<script>
$(document).ready(function() {

// Fix dropdown flickering
$(document).on('show.bs.dropdown', '.dropdown', function(e) {
    $(this).closest('tr').addClass('dropdown-active');
    e.stopPropagation();
});

$(document).on('hide.bs.dropdown', '.dropdown', function(e) {
    $(this).closest('tr').removeClass('dropdown-active');
});

$(document).on('mouseenter', '.dropdown-menu', function(e) {
    e.stopPropagation();
});
    
    // ==========================================
    // KONFIGURASI
    // ==========================================
    const CONFIG = {
        refreshInterval: 60000,      // 60 detik (1 menit)
        processDelay: 2000,
        enableAutoRefresh: true,
        enableAutoProcess: true,
        enableSound: true,
        enableReload: true
    };
    
    let isEnabled = CONFIG.enableAutoRefresh;
    let countdown = CONFIG.refreshInterval / 1000;
    let timer = null;
    
    // Update countdown display awal
    $('#countdownDisplay').text(countdown);
    
    // ==========================================
    // FUNGSI UTAMA: AUTO REFRESH
    // ==========================================
    function doAutoRefresh() {
        if (!isEnabled) return;
        
        console.log('[AutoRefresh] Checking...');
        setStatus('checking');
        
        $.ajax({
            url: '{{ route("emails.refresh") }}',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            timeout: 60000,
            success: function(response) {
                console.log('[AutoRefresh] Response:', response);
                updateLastTime();
                
                if (response.success && response.processed_count > 0) {
                    notify('📬 ' + response.processed_count + ' email baru!', 'success');
                    playBeep();
                    if (CONFIG.enableReload) {
                        setTimeout(function() { location.reload(); }, 1500);
                    }
                } else {
                    if (CONFIG.enableAutoProcess) {
                        processAllPendingPdfs();
                    }
                    setStatus('active');
                }
                countdown = CONFIG.refreshInterval / 1000;
            },
            error: function(xhr) {
                console.error('[AutoRefresh] Error:', xhr);
                setStatus('error');
                countdown = CONFIG.refreshInterval / 1000;
            }
        });
    }
    
    // ==========================================
    // AUTO PROCESS PDF PENDING
    // ==========================================
    function processAllPendingPdfs() {
        var pendingBtns = $('.process-pdf-btn').filter(function() {
            return !$(this).prop('disabled');
        });
        
        if (pendingBtns.length === 0) {
            console.log('[AutoProcess] No pending PDFs');
            return;
        }
        
        console.log('[AutoProcess] Found ' + pendingBtns.length + ' pending PDF(s)');
        notify('📄 Processing ' + pendingBtns.length + ' PDF(s)...', 'info');
        
        var processed = 0;
        pendingBtns.each(function(index) {
            var btn = $(this);
            var emailId = btn.data('email-id');
            
            setTimeout(function() {
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                
                $.ajax({
                    url: '/emails/' + emailId + '/process-pdf',
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function() {
                        processed++;
                        if (processed === pendingBtns.length) {
                            notify('✅ ' + processed + ' PDF berhasil!', 'success');
                            playBeep();
                            if (CONFIG.enableReload) {
                                setTimeout(function() { location.reload(); }, 1500);
                            }
                        }
                    },
                    error: function() {
                        btn.prop('disabled', false).html('<i class="fas fa-cog"></i>');
                    }
                });
            }, index * CONFIG.processDelay);
        });
    }
    
    // ==========================================
    // HELPER FUNCTIONS
    // ==========================================
    function setStatus(status) {
        var dot = $('#statusDot');
        var text = $('#statusText');
        
        if (status === 'active') {
            dot.css('background', '#22c55e');
            text.text('Auto-Refresh ON').css('color', '#22c55e');
        } else if (status === 'checking') {
            dot.css('background', '#f59e0b');
            text.text('Checking...').css('color', '#f59e0b');
        } else if (status === 'paused') {
            dot.css('background', '#9ca3af');
            text.text('Paused').css('color', '#9ca3af');
        } else if (status === 'error') {
            dot.css('background', '#ef4444');
            text.text('Error').css('color', '#ef4444');
        }
    }
    
    function updateLastTime() {
        var now = new Date();
        var h = now.getHours().toString().padStart(2, '0');
        var m = now.getMinutes().toString().padStart(2, '0');
        $('#lastTime').text(h + '.' + m);
    }
    
    function notify(message, type) {
        var colors = { success:'#22c55e', info:'#3b82f6', warning:'#f59e0b', error:'#ef4444' };
        var icons = { success:'check-circle', info:'info-circle', warning:'exclamation-triangle', error:'times-circle' };
        
        var el = $('<div class="position-fixed shadow-lg" style="top:20px;right:20px;z-index:10000;"><div class="alert alert-' + (type==='error'?'danger':type) + ' mb-0 d-flex align-items-center py-2 px-3" style="border-left:4px solid ' + colors[type] + ';"><i class="fas fa-' + icons[type] + ' me-2"></i><span>' + message + '</span><button class="btn-close ms-3" onclick="$(this).closest(\'.position-fixed\').remove()"></button></div></div>');
        
        $('body').append(el);
        setTimeout(function() { el.fadeOut(300, function(){ $(this).remove(); }); }, 5000);
    }
    
    function playBeep() {
        if (!CONFIG.enableSound) return;
        try {
            var ctx = new (window.AudioContext || window.webkitAudioContext)();
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.frequency.value = 880;
            gain.gain.value = 0.1;
            osc.start();
            setTimeout(function() { osc.stop(); }, 150);
        } catch(e) {}
    }
    
    // ==========================================
    // COUNTDOWN TIMER
    // ==========================================
    function startTimer() {
        timer = setInterval(function() {
            if (!isEnabled) return;
            
            countdown--;
            $('#countdownDisplay').text(countdown);
            
            if (countdown <= 0) {
                doAutoRefresh();
            }
        }, 1000);
    }
    
    // ==========================================
    // BUTTON HANDLERS
    // ==========================================
    
    // Toggle Pause/Resume
    $('#toggleBtn').click(function() {
        isEnabled = !isEnabled;
        
        if (isEnabled) {
            $(this).html('<i class="fas fa-pause fa-xs"></i>');
            setStatus('active');
            countdown = CONFIG.refreshInterval / 1000;
            notify('Auto-refresh ON', 'success');
        } else {
            $(this).html('<i class="fas fa-play fa-xs"></i>');
            setStatus('paused');
            notify('Auto-refresh OFF', 'info');
        }
    });
    
    // Manual Refresh
    $('#refreshEmailsBtn').click(function() {
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        
        $.ajax({
            url: '{{ route("emails.refresh") }}',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function(response) {
                updateLastTime();
                countdown = CONFIG.refreshInterval / 1000;
                
                if (response.success && response.processed_count > 0) {
                    notify('📬 ' + response.processed_count + ' email baru!', 'success');
                    playBeep();
                    setTimeout(function() { location.reload(); }, 1500);
                } else {
                    notify('📭 Tidak ada email baru', 'info');
                    if (CONFIG.enableAutoProcess) {
                        processAllPendingPdfs();
                    }
                }
                btn.prop('disabled', false).html('<i class="fas fa-sync-alt"></i>');
            },
            error: function() {
                notify('❌ Gagal refresh', 'error');
                btn.prop('disabled', false).html('<i class="fas fa-sync-alt"></i>');
            }
        });
    });
    
    // ==========================================
    // START!
    // ==========================================
    if (CONFIG.enableAutoRefresh) {
        setTimeout(doAutoRefresh, 5000);
        startTimer();
        updateLastTime();
        console.log('[AutoRefresh] ✅ Started - 60 seconds interval');
    }
    
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden && isEnabled) {
            doAutoRefresh();
        }
    });
});
</script>
@endsection