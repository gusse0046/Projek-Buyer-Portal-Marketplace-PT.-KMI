@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center align-items-center" style="min-height: 80vh;">
        <div class="col-md-10 col-lg-8">
            <div class="row g-0 shadow-lg" style="border-radius: 1.5rem; overflow: hidden;">
                <!-- Left Side - Brand -->
                <div class="col-md-6 d-none d-md-flex" style="background: linear-gradient(135deg, var(--emerald-dark) 0%, var(--emerald-primary) 100%);">
                    <div class="d-flex flex-column justify-content-center align-items-center text-white p-5 w-100">
                        <img src="{{ asset('kmi-logo.png') }}" alt="KMI Logo" class="mb-4" style="width: 120px; height: auto; filter: brightness(0) invert(1);">
                        <h2 class="fw-bold mb-3 text-center">Buyer Portal</h2>
                        <p class="text-center text-white-50 mb-4">
                            Automated PO to Create SO
                        </p>
                        <div class="d-flex gap-3 mb-4">
                            <div class="text-center">
                                <i class="fas fa-envelope-open-text fa-2x mb-2"></i>
                                <div class="small">Email Reader</div>
                            </div>
                            <div class="text-center">
                                <i class="fas fa-file-pdf fa-2x mb-2"></i>
                                <div class="small">PDF Scanner</div>
                            </div>
                            <div class="text-center">
                                <i class="fas fa-database fa-2x mb-2"></i>
                                <div class="small">Create SO</div>
                            </div>
                        </div>
                        <div class="mt-auto">
                            <small class="text-white-50">
                                <i class="fas fa-shield-alt me-1"></i>
                                Secure & Reliable System
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Right Side - Login Form -->
                <div class="col-md-6 bg-white">
                    <div class="p-5">
                        <!-- Mobile Logo -->
                        <div class="text-center d-md-none mb-4">
                            <img src="{{ asset('kmi-logo.png') }}" alt="KMI Logo" style="width: 80px; height: auto;">
                        </div>

                        <div class="text-center mb-4">
                            <h3 class="fw-bold text-emerald mb-2">Welcome Back!</h3>
                            <p class="text-muted">Sign in to your account to continue</p>
                        </div>

                        <form method="POST" action="{{ route('login') }}">
                            @csrf

                            <!-- Email Input -->
                            <div class="mb-4">
                                <label for="email" class="form-label fw-semibold">
                                    <i class="fas fa-envelope text-emerald me-2"></i>
                                    Email Address
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-emerald-pale border-emerald">
                                        <i class="fas fa-at text-emerald"></i>
                                    </span>
                                    <input id="email" 
                                           type="email" 
                                           class="form-control form-control-lg border-emerald @error('email') is-invalid @enderror" 
                                           name="email" 
                                           value="{{ old('email') }}" 
                                           required 
                                           autocomplete="email" 
                                           autofocus
                                           placeholder="Enter your email"
                                           style="border-left: none;">

                                    @error('email')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Password Input -->
                            <div class="mb-4">
                                <label for="password" class="form-label fw-semibold">
                                    <i class="fas fa-lock text-emerald me-2"></i>
                                    Password
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-emerald-pale border-emerald">
                                        <i class="fas fa-key text-emerald"></i>
                                    </span>
                                    <input id="password" 
                                           type="password" 
                                           class="form-control form-control-lg border-emerald @error('password') is-invalid @enderror" 
                                           name="password" 
                                           required 
                                           autocomplete="current-password"
                                           placeholder="Enter your password"
                                           style="border-left: none;">

                                    @error('password')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Remember Me -->
                            <div class="mb-4 form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       name="remember" 
                                       id="remember" 
                                       {{ old('remember') ? 'checked' : '' }}
                                       style="border-color: var(--emerald-primary);">
                                <label class="form-check-label text-muted" for="remember">
                                    Keep me signed in
                                </label>
                            </div>

                            <!-- Login Button -->
                            <div class="d-grid mb-4">
                                <button type="submit" class="btn btn-primary btn-lg fw-semibold" style="padding: 0.875rem;">
                                    <i class="fas fa-sign-in-alt me-2"></i>
                                    Sign In
                                </button>
                            </div>

                            <!-- Divider -->
                            <div class="position-relative mb-4">
                                <hr class="text-muted">
                                <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 text-muted small">
                                    Demo Credentials
                                </span>
                            </div>

                            <!-- Demo Info -->
                            <div class="alert alert-info border-0 shadow-sm" style="background-color: var(--emerald-pale);">
                                <div class="d-flex align-items-start">
                                    <i class="fas fa-info-circle text-emerald me-3 mt-1"></i>
                                    <div class="small">
                                        <strong class="text-emerald">Default Login:</strong><br>
                                        <span class="text-muted">Email:</span> <code class="text-dark">admin@admin.com</code><br>
                                        <span class="text-muted">Password:</span> <code class="text-dark">admin123</code>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <!-- Footer -->
                        <div class="text-center mt-4">
                            <small class="text-muted">
                                <i class="fas fa-copyright me-1"></i>
                                {{ date('Y') }} PT. Kayu Mebel Indonesia
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-emerald-pale {
        background-color: var(--emerald-pale) !important;
    }

    .border-emerald {
        border-color: var(--emerald-primary) !important;
    }

    .form-control:focus,
    .form-check-input:focus {
        border-color: var(--emerald-primary);
        box-shadow: 0 0 0 0.25rem rgba(5, 150, 105, 0.25);
    }

    .form-check-input:checked {
        background-color: var(--emerald-primary);
        border-color: var(--emerald-primary);
    }

    .input-group-text {
        transition: all 0.3s ease;
    }

    .form-control:focus + .input-group-text,
    .input-group:focus-within .input-group-text {
        background-color: var(--emerald-primary);
        color: white;
    }

    .form-control:focus + .input-group-text i {
        color: white !important;
    }

    code {
        background-color: rgba(5, 150, 105, 0.1);
        padding: 0.2rem 0.4rem;
        border-radius: 0.25rem;
        font-size: 0.875rem;
    }

    @media (max-width: 768px) {
        .row.g-0 {
            border-radius: 1rem !important;
        }
    }
</style>
@endsection