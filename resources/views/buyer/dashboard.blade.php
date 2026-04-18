<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - {{ $buyer->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a5f3d;
            --secondary-color: #2d8659;
            --accent-color: #47a76a;
            --light-green: #8fbc8f;
            --dark-forest: #0d3b24;
            --leaf-green: #90ee90;
        }
        
        body {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            padding: 1rem 0;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.3rem;
        }
        
        .navbar .logo-small {
            width: 40px;
            height: 40px;
            object-fit: contain;
            background: white;
            border-radius: 50%;
            padding: 5px;
            margin-right: 10px;
        }
        
        .stats-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-color), var(--leaf-green));
        }
        
        .stats-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }
        
        .stats-card.bg-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%) !important;
        }
        
        .stats-card.bg-warning {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%) !important;
        }
        
        .stats-card.bg-info {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%) !important;
        }
        
        .stats-card.bg-success {
            background: linear-gradient(135deg, var(--accent-color) 0%, var(--secondary-color) 100%) !important;
        }
        
        .table-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            background: white;
        }
        
        .table-card .card-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.25rem;
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .progress-bar-custom {
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
            border-radius: 10px;
        }
        
        .table thead th {
            background: linear-gradient(135deg, #f1f8f4 0%, #e8f5e9 100%);
            color: var(--dark-forest);
            font-weight: 700;
            border: none;
            padding: 1rem;
        }
        
        .table tbody tr {
            transition: all 0.2s;
        }
        
        .table tbody tr:hover {
            background: linear-gradient(135deg, #f1f8f4 0%, #ffffff 100%);
            transform: scale(1.01);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 10px;
            padding: 8px 20px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--dark-forest) 0%, var(--primary-color) 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(26, 95, 61, 0.3);
        }
        
        .btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: white;
        }
        
        /* Material Details Dropdown */
        .material-details {
            background: linear-gradient(135deg, #f8fdf9 0%, #f1f8f4 100%);
            border-left: 4px solid var(--accent-color);
            border-radius: 10px;
            padding: 15px;
            margin-top: 10px;
        }
        
        .material-details table {
            margin: 0;
        }
        
        .material-details th {
            background: var(--primary-color);
            color: white;
            font-size: 0.85rem;
            padding: 10px;
        }
        
        .material-details td {
            padding: 10px;
            font-size: 0.9rem;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .material-details tr:last-child td {
            border-bottom: none;
        }
        
        .collapse-toggle {
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .collapse-toggle:hover {
            background: rgba(45, 134, 89, 0.05);
        }
        
        .collapse-toggle i {
            transition: transform 0.3s;
        }
        
        .collapse-toggle.collapsed i {
            transform: rotate(0deg);
        }
        
        .collapse-toggle:not(.collapsed) i {
            transform: rotate(180deg);
        }
        
        .empty-state {
            padding: 60px 20px;
        }
        
        .empty-state i {
            color: var(--light-green);
        }
        
        .tropical-pattern {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0.03;
            pointer-events: none;
            background-image: 
                radial-gradient(circle at 20% 50%, var(--primary-color) 2px, transparent 2px),
                radial-gradient(circle at 80% 80%, var(--accent-color) 2px, transparent 2px);
            background-size: 100px 100px;
        }
    </style>
</head>
<body>
    <div class="tropical-pattern"></div>
    
    <!-- Navbar -->
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <img src="{{ asset('kmi-logo.png') }}" alt="Logo" class="logo-small">
                <div>
                    <div>PO Tracking - {{ $buyer->name }}</div>
                    <small style="font-size: 0.75rem; opacity: 0.8;">
                    Buyer Portal
                    </small>
                </div>
            </a>
            <form method="POST" action="{{ route('buyer.logout') }}" class="d-flex">
                @csrf
                <button class="btn btn-outline-light" type="submit">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </button>
            </form>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Stats Cards - UPDATED FOR 3 STATUSES -->
        <div class="row mb-4 g-3">
            <div class="col-md-3">
                <div class="card stats-card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white-50 mb-2">Total Orders</h6>
                                <h2 class="mb-0 fw-bold">{{ $stats['total'] }}</h2>
                            </div>
                            <div style="font-size: 3.5rem; opacity: 0.3;">
                                <i class="fas fa-file-invoice"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white-50 mb-2">In Production</h6>
                                <h2 class="mb-0 fw-bold">{{ $stats['in_production'] }}</h2>
                            </div>
                            <div style="font-size: 3.5rem; opacity: 0.3;">
                                <i class="fas fa-industry"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white-50 mb-2">In Warehouse</h6>
                                <h2 class="mb-0 fw-bold">{{ $stats['in_warehouse'] }}</h2>
                            </div>
                            <div style="font-size: 3.5rem; opacity: 0.3;">
                                <i class="fas fa-warehouse"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white-50 mb-2">Goods Issue (GI)</h6>
                                <h2 class="mb-0 fw-bold">{{ $stats['goods_issue'] }}</h2>
                            </div>
                            <div style="font-size: 3.5rem; opacity: 0.3;">
                                <i class="fas fa-dolly"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="card table-card">
            <div class="card-header">
                <h5 class="mb-0 d-flex align-items-center">
                    <i class="fas fa-list me-2"></i>
                    My Sales Orders
                    <span class="badge bg-light text-dark ms-3">{{ $stats['total'] }} Orders</span>
                </h5>
            </div>
            <div class="card-body p-0">
                @if($salesOrders->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 50px;"></th>
                                    <th>SO Number</th>
                                    <th>PO Number</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Status</th>
                                    <th style="width: 180px;">Progress</th>
                                    <th style="width: 120px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($salesOrders as $index => $so)
                                    @php
                                        $tracking = \App\Models\SoTracking::where('sap_so_number', $so->sap_so_number)->first();
                                        $collapseId = 'collapse-' . $index;
                                    @endphp
                                    <tr>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-link collapse-toggle collapsed" 
                                                    type="button" 
                                                    data-bs-toggle="collapse" 
                                                    data-bs-target="#{{ $collapseId }}" 
                                                    aria-expanded="false">
                                                <i class="fas fa-chevron-down text-success"></i>
                                            </button>
                                        </td>
                                        <td>
                                            <strong class="text-primary">{{ $so->sap_so_number }}</strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark">{{ $so->purch_no_c ?? '-' }}</span>
                                        </td>
                                        <td>
                                            <i class="fas fa-calendar-alt text-muted me-1"></i>
                                            {{ $so->created_at->format('d M Y') }}
                                        </td>
                                        <td>
                                            <span class="badge" style="background: var(--primary-color);">
                                                <i class="fas fa-box me-1"></i>
                                                {{ count($so->order_items ?? []) }} items
                                            </span>
                                        </td>
                                        <td>
                                            @if($tracking)
                                                <span class="status-badge bg-{{ $tracking->status_color }} text-white">
                                                    <i class="fas {{ $tracking->status_icon }}"></i>
                                                    {{ $tracking->status_label }}
                                                </span>
                                            @else
                                                <span class="text-muted" style="font-size: 0.85rem;">
                                                    <i class="fas fa-clock me-1"></i>
                                                    Awaiting SAP Update
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($tracking)
                                                <div class="progress" style="height: 24px; border-radius: 12px;">
                                                    <div class="progress-bar progress-bar-custom" 
                                                         role="progressbar" 
                                                         style="width: {{ $tracking->progress_percentage }}%"
                                                         aria-valuenow="{{ $tracking->progress_percentage }}" 
                                                         aria-valuemin="0" 
                                                         aria-valuemax="100">
                                                        <strong>{{ $tracking->progress_percentage }}%</strong>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('buyer.tracking.show', $so->sap_so_number) }}" 
                                               class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye me-1"></i>Track
                                            </a>
                                        </td>
                                    </tr>
                                    <!-- Material Details Dropdown Row -->
                                    <tr class="collapse" id="{{ $collapseId }}">
                                        <td colspan="8" class="p-0">
                                            <div class="material-details mx-3 mb-3">
                                                <h6 class="mb-3" style="color: var(--primary-color);">
                                                    <i class="fas fa-clipboard-list me-2"></i>
                                                    Material Details
                                                </h6>
                                                @if(!empty($so->order_items) && count($so->order_items) > 0)
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered mb-0">
                                                            <thead>
                                                                <tr>
                                                                    <th style="width: 60px;">#</th>
                                                                    <th>SKU / Material Code</th>
                                                                    <th>Description</th>
                                                                    <th style="width: 100px;">Quantity</th>
                                                                    <th style="width: 80px;">UOM</th>
                                                                    <th style="width: 120px;">Unit Price</th>
                                                                    <th style="width: 120px;">Total</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @php $grandTotal = 0; @endphp
                                                                @foreach($so->order_items as $itemIndex => $item)
                                                                    @php
                                                                        $qty = floatval($item['QTY'] ?? $item['qty'] ?? 0);
                                                                        $price = floatval($item['UNIT_PRICE'] ?? $item['unit_price'] ?? 0);
                                                                        $total = floatval($item['ITEM_TOTAL'] ?? $item['item_total'] ?? 0);
                                                                        if ($total == 0 && $qty > 0 && $price > 0) {
                                                                            $total = $qty * $price;
                                                                        }
                                                                        $grandTotal += $total;
                                                                    @endphp
                                                                    <tr>
                                                                        <td class="text-center">{{ $itemIndex + 1 }}</td>
                                                                        <td>
                                                                            <strong>{{ $item['SKU'] ?? $item['sku'] ?? '-' }}</strong>
                                                                        </td>
                                                                        <td>{{ $item['DESCRIPTION'] ?? $item['description'] ?? '-' }}</td>
                                                                        <td class="text-end">{{ number_format($qty, 2) }}</td>
                                                                        <td class="text-center">
                                                                            <span class="badge bg-secondary">
                                                                                {{ $item['UOM'] ?? $item['uom'] ?? 'EA' }}
                                                                            </span>
                                                                        </td>
                                                                        <td class="text-end">
                                                                            ${{ number_format($price, 2) }}
                                                                        </td>
                                                                        <td class="text-end">
                                                                            <strong>${{ number_format($total, 2) }}</strong>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                                <tr style="background: linear-gradient(135deg, #f1f8f4 0%, #e8f5e9 100%);">
                                                                    <td colspan="6" class="text-end">
                                                                        <strong>GRAND TOTAL:</strong>
                                                                    </td>
                                                                    <td class="text-end">
                                                                        <strong style="color: var(--primary-color); font-size: 1.1rem;">
                                                                            ${{ number_format($grandTotal, 2) }}
                                                                        </strong>
                                                                    </td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @else
                                                    <p class="text-muted mb-0">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        No material details available
                                                    </p>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($salesOrders->hasPages())
                        <div class="d-flex justify-content-center p-3" style="background: #f8f9fa;">
                            {{ $salesOrders->links() }}
                        </div>
                    @endif
                @else
                    <div class="empty-state text-center">
                        <i class="fas fa-box-open fa-5x mb-4"></i>
                        <h4 style="color: var(--primary-color);">No Sales Orders Yet</h4>
                        <p class="text-muted">Your orders will appear here once they are created.</p>
                        <i class="fas fa-leaf text-success mt-3" style="font-size: 2rem;"></i>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-collapse other dropdowns when opening new one
        document.querySelectorAll('[data-bs-toggle="collapse"]').forEach(button => {
            button.addEventListener('click', function() {
                const target = this.getAttribute('data-bs-target');
                document.querySelectorAll('.collapse.show').forEach(collapse => {
                    if ('#' + collapse.id !== target) {
                        const bsCollapse = new bootstrap.Collapse(collapse, { toggle: false });
                        bsCollapse.hide();
                    }
                });
            });
        });
    </script>
</body>
</html>