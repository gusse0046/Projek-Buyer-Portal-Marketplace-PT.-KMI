<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order {{ $tracking->sap_so_number }}</title>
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
        
        .navbar .logo-small {
            width: 40px;
            height: 40px;
            object-fit: contain;
            background: white;
            border-radius: 50%;
            padding: 5px;
            margin-right: 10px;
        }
        
        .info-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            background: white;
            margin-bottom: 20px;
        }
        
        .info-card .card-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.25rem;
            font-weight: 700;
        }
        
        .progress-custom {
            height: 35px;
            border-radius: 20px;
            background: linear-gradient(135deg, #f1f8f4 0%, #e8f5e9 100%);
            border: 3px solid var(--light-green);
        }
        
        .progress-bar-custom {
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
            border-radius: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1rem;
        }
        
        /* Timeline Styles - SIMPLIFIED FOR 3 STEPS */
        .timeline {
            position: relative;
            padding: 30px 0;
        }
        
        .timeline-item {
            position: relative;
            padding-left: 80px;
            padding-bottom: 60px;
        }
        
        .timeline-item:last-child {
            padding-bottom: 0;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: 30px;
            top: 50px;
            bottom: -10px;
            width: 4px;
            background: linear-gradient(180deg, var(--light-green), var(--accent-color));
        }
        
        .timeline-item:last-child::before {
            display: none;
        }
        
        .timeline-icon {
            position: absolute;
            left: 0;
            top: 0;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 2;
        }
        
        .timeline-icon.completed {
            background: linear-gradient(135deg, var(--accent-color), var(--secondary-color));
            animation: pulse 2s infinite;
        }
        
        .timeline-icon.current {
            background: linear-gradient(135deg, #ff9800, #f57c00);
            box-shadow: 0 0 0 10px rgba(255, 152, 0, 0.2);
            animation: glow 2s ease-in-out infinite;
        }
        
        .timeline-icon.pending {
            background: linear-gradient(135deg, #e0e0e0, #bdbdbd);
            color: #757575;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        @keyframes glow {
            0%, 100% { 
                box-shadow: 0 0 0 10px rgba(255, 152, 0, 0.2);
                transform: scale(1);
            }
            50% { 
                box-shadow: 0 0 0 15px rgba(255, 152, 0, 0.4);
                transform: scale(1.03);
            }
        }
        
        .timeline-content {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-left: 5px solid var(--accent-color);
            transition: all 0.3s;
        }
        
        .timeline-content:hover {
            transform: translateX(10px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
            border-left-color: var(--primary-color);
        }
        
        .timeline-content h5 {
            color: var(--dark-forest);
            font-size: 1.3rem;
            margin-bottom: 10px;
        }
        
        .sidebar-card {
            position: sticky;
            top: 20px;
        }
        
        .info-item {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            transition: background 0.2s;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-item:hover {
            background: #f8fdf9;
        }
        
        .doc-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: linear-gradient(135deg, #f1f8f4 0%, #e8f5e9 100%);
            border-radius: 10px;
            font-weight: 600;
            color: var(--dark-forest);
            margin-bottom: 10px;
            border-left: 4px solid var(--accent-color);
        }
        
        .activity-log-item {
            padding: 18px;
            border-left: 4px solid var(--light-green);
            margin-bottom: 12px;
            background: #f8fdf9;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .activity-log-item:hover {
            background: #f1f8f4;
            border-left-color: var(--accent-color);
            transform: translateX(8px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        
        .btn-back {
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.5);
            color: white;
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-back:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: white;
            color: white;
            transform: translateX(-5px);
        }
        
        .status-badge-large {
            padding: 15px 30px;
            border-radius: 30px;
            font-size: 1.2rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .status-indicator {
            width: 100%;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .status-indicator i {
            font-size: 1.2rem;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <a href="{{ route('buyer.dashboard') }}" class="btn btn-back">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
            <a class="navbar-brand d-flex align-items-center mx-auto" href="#">
                <img src="{{ asset('kmi-logo.png') }}" alt="Logo" class="logo-small">
                <div>
                    <div>Order Tracking</div>
                    <small style="font-size: 0.75rem; opacity: 0.8;">
                        <i class="fas fa-leaf me-1"></i>Real-time Updates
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

    <div class="container py-4">
        <!-- Header Card -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="info-card">
                    <div class="card-body" style="padding: 2rem;">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h2 class="mb-3" style="color: var(--primary-color);">
                                    <i class="fas fa-file-invoice me-3"></i>
                                    Order #{{ $tracking->sap_so_number }}
                                </h2>
                                <p class="text-muted mb-0" style="font-size: 1.1rem;">
                                    <i class="fas fa-shopping-cart me-2"></i>
                                    PO Number: <strong>{{ $salesOrder->purch_no_c }}</strong>
                                </p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <h6 class="mb-3 text-muted">Current Status</h6>
                                <span class="status-badge-large bg-{{ $tracking->status_color }} text-white">
                                    <i class="fas {{ $tracking->status_icon }}"></i>
                                    {{ $tracking->status_label }}
                                </span>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <div class="d-flex justify-content-between mb-3">
                                <h6 style="color: var(--primary-color);">
                                    <i class="fas fa-tasks me-2"></i>Overall Progress
                                </h6>
                                <h5 class="fw-bold text-success">{{ $tracking->progress_percentage }}%</h5>
                            </div>
                            <div class="progress progress-custom">
                                <div class="progress-bar progress-bar-custom" 
                                     role="progressbar" 
                                     style="width: {{ $tracking->progress_percentage }}%">
                                    {{ $tracking->progress_percentage }}% Complete
                                </div>
                            </div>
                            
                            <!-- Progress Steps Indicator -->
                            <div class="row mt-4 text-center">
                                @foreach(['in_production' => 'Production', 'in_warehouse' => 'Warehouse', 'goods_issue' => 'Goods Issue'] as $key => $label)
                                    @php
                                        $statusOrder = array_keys(\App\Models\SoTracking::STATUSES);
                                        $currentIndex = array_search($tracking->current_status, $statusOrder);
                                        $thisIndex = array_search($key, $statusOrder);
                                        $isCompleted = $thisIndex < $currentIndex || ($thisIndex == $currentIndex && $currentIndex !== false);
                                        $isCurrent = $tracking->current_status === $key;
                                    @endphp
                                    <div class="col-4">
                                        <div class="status-indicator 
                                            @if($isCompleted) bg-success text-white
                                            @elseif($isCurrent) bg-warning text-white
                                            @else bg-light text-muted
                                            @endif">
                                            <i class="fas 
                                                @if($isCompleted) fa-check-circle
                                                @elseif($isCurrent) fa-spinner fa-spin
                                                @else fa-circle
                                                @endif"></i>
                                            <div class="mt-2">{{ $label }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Timeline -->
            <div class="col-lg-8">
                <div class="info-card">
                    <div class="card-header">
                        <i class="fas fa-route me-2"></i>Tracking Timeline
                    </div>
                    <div class="card-body" style="padding: 2.5rem;">
                        <div class="timeline">
                            @foreach($tracking->timeline as $item)
                                <div class="timeline-item">
                                    <div class="timeline-icon {{ $item['completed'] ? 'completed' : ($item['is_current'] ? 'current' : 'pending') }}">
                                        <i class="fas {{ $item['icon'] }}"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <h5>{{ $item['label'] }}</h5>
                                        <p class="text-muted mb-3" style="font-size: 1.05rem;">{{ $item['description'] }}</p>
                                        @if($item['completed'] && $item['timestamp'])
                                            <div class="d-flex align-items-center text-success">
                                                <i class="fas fa-check-circle me-2 fa-lg"></i>
                                                <strong style="font-size: 1.05rem;">Completed: {{ $item['timestamp']->format('d M Y, H:i') }}</strong>
                                            </div>
                                        @elseif($item['is_current'])
                                            <div class="d-flex align-items-center" style="color: #ff9800;">
                                                <i class="fas fa-spinner fa-spin me-2 fa-lg"></i>
                                                <strong style="font-size: 1.05rem;">Currently In Progress...</strong>
                                            </div>
                                        @else
                                            <div class="d-flex align-items-center text-muted">
                                                <i class="fas fa-clock me-2"></i>
                                                <span>Awaiting Process</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Activity Log -->
                @if($tracking->logs->count() > 0)
                    <div class="info-card mt-4">
                        <div class="card-header">
                            <i class="fas fa-history me-2"></i>Activity Log
                        </div>
                        <div class="card-body">
                            @foreach($tracking->logs as $log)
                                <div class="activity-log-item">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="mb-0" style="color: var(--primary-color); font-size: 1.1rem;">
                                            <i class="fas {{ $log->status_info['icon'] }} me-2"></i>
                                            {{ $log->status_info['label'] }}
                                        </h6>
                                        <small class="text-muted" style="font-size: 0.95rem;">
                                            <i class="fas fa-clock me-1"></i>
                                            {{ $log->created_at->format('d M Y, H:i') }}
                                        </small>
                                    </div>
                                    <p class="mb-2" style="font-size: 1rem;">{{ $log->description }}</p>
                                    @if($log->sap_document)
                                        <div class="doc-badge">
                                            <i class="fas fa-file-alt"></i>
                                            <span>{{ $log->sap_document }}</span>
                                        </div>
                                    @endif
                                    @if($log->updated_by)
                                        <small class="text-muted">
                                            <i class="fas fa-user me-1"></i>
                                            Updated by: {{ $log->updated_by }}
                                        </small>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Order Info -->
                <div class="info-card sidebar-card">
                    <div class="card-header">
                        <i class="fas fa-info-circle me-2"></i>Order Information
                    </div>
                    <div class="card-body p-0">
                        <div class="info-item">
                            <small class="text-muted d-block mb-1">SO Number</small>
                            <strong style="color: var(--primary-color); font-size: 1.1rem;">
                                {{ $tracking->sap_so_number }}
                            </strong>
                        </div>
                        <div class="info-item">
                            <small class="text-muted d-block mb-1">PO Number</small>
                            <strong>{{ $salesOrder->purch_no_c }}</strong>
                        </div>
                        <div class="info-item">
                            <small class="text-muted d-block mb-1">Order Date</small>
                            <strong>{{ $salesOrder->created_at->format('d M Y') }}</strong>
                        </div>
                        <div class="info-item">
                            <small class="text-muted d-block mb-1">Total Items</small>
                            <strong>{{ count($salesOrder->order_items ?? []) }} items</strong>
                        </div>
                    </div>
                </div>

                <!-- Documents -->
                @if($tracking->production_order || $tracking->delivery_number || $tracking->gi_document)
                    <div class="info-card mt-3">
                        <div class="card-header">
                            <i class="fas fa-file-alt me-2"></i>Documents
                        </div>
                        <div class="card-body">
                            @if($tracking->production_order)
                                <div class="doc-badge">
                                    <i class="fas fa-industry text-warning" style="font-size: 1.3rem;"></i>
                                    <div class="flex-grow-1">
                                        <small class="text-muted d-block">Production Order</small>
                                        <strong>{{ $tracking->production_order }}</strong>
                                    </div>
                                </div>
                            @endif
                            @if($tracking->delivery_number)
                                <div class="doc-badge">
                                    <i class="fas fa-truck text-info" style="font-size: 1.3rem;"></i>
                                    <div class="flex-grow-1">
                                        <small class="text-muted d-block">Delivery Number</small>
                                        <strong>{{ $tracking->delivery_number }}</strong>
                                    </div>
                                </div>
                            @endif
                            @if($tracking->gi_document)
                                <div class="doc-badge">
                                    <i class="fas fa-dolly text-success" style="font-size: 1.3rem;"></i>
                                    <div class="flex-grow-1">
                                        <small class="text-muted d-block">Goods Issue</small>
                                        <strong>{{ $tracking->gi_document }}</strong>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Estimated Dates -->
                @if($tracking->estimated_production_date || $tracking->estimated_delivery_date)
                    <div class="info-card mt-3">
                        <div class="card-header">
                            <i class="fas fa-calendar-alt me-2"></i>Estimated Dates
                        </div>
                        <div class="card-body">
                            @if($tracking->estimated_production_date)
                                <p class="mb-3">
                                    <small class="text-muted d-block mb-1">
                                        <i class="fas fa-industry me-1"></i>Production Complete
                                    </small>
                                    <strong style="font-size: 1.1rem;">{{ $tracking->estimated_production_date->format('d M Y') }}</strong>
                                </p>
                            @endif
                            @if($tracking->estimated_delivery_date)
                                <p class="mb-0">
                                    <small class="text-muted d-block mb-1">
                                        <i class="fas fa-warehouse me-1"></i>Warehouse Arrival
                                    </small>
                                    <strong style="font-size: 1.1rem;">{{ $tracking->estimated_delivery_date->format('d M Y') }}</strong>
                                </p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto refresh every 30 seconds
        setInterval(function() {
            fetch('{{ route('buyer.tracking.data', $tracking->sap_so_number) }}')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Tracking updated:', data);
                        // Optional: Add visual feedback or update progress
                    }
                })
                .catch(error => console.error('Error:', error));
        }, 30000);
    </script>
</body>
</html>