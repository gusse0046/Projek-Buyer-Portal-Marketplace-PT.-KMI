<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Email PDF Processor - PT. Kayu Mebel Indonesia</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --emerald-primary: #059669;
            --emerald-dark: #047857;
            --emerald-light: #10b981;
            --emerald-lighter: #d1fae5;
            --emerald-pale: #ecfdf5;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }

        /* Hero Section */
        .hero-section {
            min-height: 100vh;
            background: linear-gradient(135deg, #047857 0%, #059669 50%, #10b981 100%);
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        /* Navbar */
        .navbar-custom {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 1.25rem 0;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .navbar-brand img {
            height: 50px;
            width: auto;
            filter: brightness(0) invert(1);
        }

        .btn-login {
            background: white;
            color: var(--emerald-dark);
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
            color: var(--emerald-primary);
        }

        /* Hero Text */
        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1.5rem;
            line-height: 1.2;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }

        .hero-subtitle {
            font-size: 1.5rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 3rem;
            line-height: 1.6;
        }

        /* Feature Cards */
        .feature-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 1.5rem;
            padding: 2.5rem;
            height: 100%;
            transition: all 0.4s ease;
            color: white;
        }

        .feature-card:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-10px);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: white;
            color: var(--emerald-dark);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .feature-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: white;
        }

        .feature-description {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.7;
        }

        /* Stats Section */
        .stats-section {
            background: white;
            padding: 5rem 0;
        }

        .stat-box {
            text-align: center;
            padding: 2rem;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            color: var(--emerald-primary);
            display: block;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1.1rem;
            color: #6b7280;
            font-weight: 500;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            padding: 6rem 0;
            color: white;
        }

        .cta-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
        }

        .btn-cta {
            background: linear-gradient(135deg, var(--emerald-primary) 0%, var(--emerald-light) 100%);
            color: white;
            border: none;
            padding: 1rem 3rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(5, 150, 105, 0.4);
        }

        .btn-cta:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 12px 35px rgba(5, 150, 105, 0.5);
            color: white;
        }

        /* Footer */
        .footer {
            background: #111827;
            color: rgba(255, 255, 255, 0.7);
            padding: 3rem 0 1.5rem;
        }

        .footer-logo {
            height: 40px;
            filter: brightness(0) invert(1);
            margin-bottom: 1rem;
        }

        /* Animations */
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .float-animation {
            animation: float 3s ease-in-out infinite;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }

            .hero-subtitle {
                font-size: 1.2rem;
            }

            .feature-card {
                margin-bottom: 1.5rem;
            }

            .stat-number {
                font-size: 2.5rem;
            }

            .cta-title {
                font-size: 2rem;
            }
        }

        /* Particles Background Effect */
        .particles {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 50%;
            animation: rise 15s infinite ease-in;
        }

        @keyframes rise {
            0% {
                transform: translateY(100vh) scale(0);
                opacity: 0;
            }
            50% {
                opacity: 1;
            }
            100% {
                transform: translateY(-100vh) scale(1);
                opacity: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero-section">
        <!-- Particles Background -->
        <div class="particles" id="particles"></div>

        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
            <div class="container">
                <a class="navbar-brand" href="/">
                    <img src="{{ asset('kmi-logo.png') }}" alt="KMI Logo">
                    <span>Email PDF Processor</span>
                </a>

                <a href="{{ route('login') }}" class="btn btn-login">
                    <i class="fas fa-sign-in-alt me-2"></i>
                    Login
                </a>
            </div>
        </nav>

        <!-- Hero Content -->
        <div class="container hero-content">
            <div class="row align-items-center" style="min-height: 85vh;">
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <h1 class="hero-title float-animation">
                        Automated Email PDF Processing System
                    </h1>
                    <p class="hero-subtitle">
                        Streamline your workflow with intelligent email processing and PDF text extraction. Built for PT. Kayu Mebel Indonesia.
                    </p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="{{ route('login') }}" class="btn btn-cta">
                            <i class="fas fa-rocket me-2"></i>
                            Get Started
                        </a>
                        <a href="#features" class="btn btn-cta" style="background: transparent; border: 2px solid white;">
                            <i class="fas fa-info-circle me-2"></i>
                            Learn More
                        </a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="text-center">
                        <img src="{{ asset('kmi-logo.png') }}" alt="KMI Logo" class="float-animation" style="width: 80%; max-width: 400px; filter: brightness(0) invert(1); opacity: 0.9;">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5" style="background: linear-gradient(180deg, #ecfdf5 0%, white 100%);">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h2 class="display-4 fw-bold mb-3" style="color: var(--emerald-dark);">
                    Powerful Features
                </h2>
                <p class="lead text-muted">
                    Everything you need to automate your email PDF workflow
                </p>
            </div>

            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card" style="background: linear-gradient(135deg, var(--emerald-primary) 0%, var(--emerald-light) 100%);">
                        <div class="feature-icon">
                            <i class="fas fa-envelope-open-text"></i>
                        </div>
                        <h3 class="feature-title">Email Reader</h3>
                        <p class="feature-description">
                            Automatically fetch and process emails from allowed senders. Smart filtering ensures only relevant emails are processed.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card" style="background: linear-gradient(135deg, #0891b2 0%, #06b6d4 100%);">
                        <div class="feature-icon">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <h3 class="feature-title">PDF OCR</h3>
                        <p class="feature-description">
                            Extract text from PDF attachments using advanced OCR technology. Get structured data in both TXT and JSON formats.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card" style="background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);">
                        <div class="feature-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <h3 class="feature-title">Data Management</h3>
                        <p class="feature-description">
                            Store and manage all processed data securely. Easy access to email content, attachments, and extracted information.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card" style="background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3 class="feature-title">Analytics Dashboard</h3>
                        <p class="feature-description">
                            Monitor your email processing with real-time statistics. Track pending, completed, and failed processes at a glance.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card" style="background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3 class="feature-title">Secure Access</h3>
                        <p class="feature-description">
                            Role-based authentication ensures only authorized users can access the system. Your data is always protected.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card" style="background: linear-gradient(135deg, #059669 0%, #10b981 100%);">
                        <div class="feature-icon">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <h3 class="feature-title">Automation</h3>
                        <p class="feature-description">
                            Set it and forget it. The system automatically processes incoming emails with PDF attachments without manual intervention.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="stat-box">
                        <span class="stat-number">
                            <i class="fas fa-infinity"></i>
                        </span>
                        <span class="stat-label">Emails Processed</span>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-box">
                        <span class="stat-number">100%</span>
                        <span class="stat-label">Accuracy Rate</span>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-box">
                        <span class="stat-number">24/7</span>
                        <span class="stat-label">Availability</span>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-box">
                        <span class="stat-number">
                            <i class="fas fa-bolt"></i>
                        </span>
                        <span class="stat-label">Fast Processing</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container text-center">
            <h2 class="cta-title">Ready to Automate Your Workflow?</h2>
            <p class="lead mb-5" style="color: rgba(255, 255, 255, 0.8);">
                Join PT. Kayu Mebel Indonesia's digital transformation journey
            </p>
            <a href="{{ route('login') }}" class="btn btn-cta">
                <i class="fas fa-sign-in-alt me-2"></i>
                Access Dashboard
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-6 mb-4 mb-md-0">
                    <img src="{{ asset('kmi-logo.png') }}" alt="KMI Logo" class="footer-logo">
                    <p class="mt-3">
                        Email PDF Processor System<br>
                        Built for PT. Kayu Mebel Indonesia
                    </p>
                </div>
                <div class="col-md-3 mb-4 mb-md-0">
                    <h5 class="text-white mb-3">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <a href="{{ route('login') }}" class="text-decoration-none" style="color: rgba(255, 255, 255, 0.7);">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="#features" class="text-decoration-none" style="color: rgba(255, 255, 255, 0.7);">
                                <i class="fas fa-star me-2"></i>Features
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5 class="text-white mb-3">Contact</h5>
                    <p>
                        <i class="fas fa-building me-2"></i>
                        PT. Kayu Mebel Indonesia<br>
                        <i class="fas fa-map-marker-alt me-2"></i>
                        Sidoarjo, East Java
                    </p>
                </div>
            </div>
            <hr class="my-4" style="border-color: rgba(255, 255, 255, 0.1);">
            <div class="text-center">
                <small>
                    <i class="fas fa-copyright me-1"></i>
                    {{ date('Y') }} PT. Kayu Mebel Indonesia. All rights reserved.
                </small>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Create particles effect
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const numberOfParticles = 50;

            for (let i = 0; i < numberOfParticles; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.width = Math.random() * 10 + 5 + 'px';
                particle.style.height = particle.style.width;
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 15 + 's';
                particle.style.animationDuration = (Math.random() * 10 + 10) + 's';
                particlesContainer.appendChild(particle);
            }
        }

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Initialize
        createParticles();
    </script>
</body>
</html>