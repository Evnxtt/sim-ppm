<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="IE=edge,chrome=1" http-equiv="X-UA-Compatible"/>
  <meta content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=0" name="viewport"/>
  <title>{{ config('app.name', 'SIM-PPM') }} - Login</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/themify-icons@0.1.2/css/themify-icons.css">
  @vite(['resources/css/app.css'])
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
      background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .login-wrapper {
      width: 100%;
      max-width: 450px;
      animation: fadeInUp 0.6s ease-out;
    }

    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .card {
      background: rgba(30, 41, 59, 0.95);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(148, 163, 184, 0.1);
      border-radius: 16px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
      overflow: hidden;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 25px 70px rgba(0, 0, 0, 0.4);
    }

    .card-body {
      padding: 32px;
    }

    .logo-section {
      text-align: center;
      padding: 40px 32px 32px;
      background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
      border-bottom: 1px solid rgba(148, 163, 184, 0.1);
    }

    .logo-title {
      font-size: 32px;
      font-weight: 700;
      background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin-bottom: 8px;
      letter-spacing: -0.5px;
    }

    .login-subtitle {
      font-size: 13px;
      color: #94a3b8;
      line-height: 1.5;
      font-weight: 400;
    }

    .form-header {
      text-align: center;
      margin-bottom: 28px;
    }

    .form-header h5 {
      font-size: 20px;
      font-weight: 600;
      color: #f1f5f9;
      margin-bottom: 8px;
    }

    .form-header p {
      font-size: 14px;
      color: #94a3b8;
    }

    .input-group {
      margin-bottom: 20px;
      position: relative;
    }

    .input-group-prepend {
      position: absolute;
      left: 18px; /* jarak kiri ikon */
      top: 50%;
      transform: translateY(-50%);
      display: flex;
      align-items: center;
      justify-content: center;
      pointer-events: none;
    }

    .input-group-text i {
      font-size: 19px;
      color: #a0aec0; /* abu-abu halus */
      transition: color 0.3s ease;
    }

    .form-control {
      width: 100%;
      padding: 14px 16px 14px 65px; /* tambahin jarak kiri dari ikon ke teks */
      background: rgba(15, 23, 42, 0.55);
      border: 1px solid rgba(148, 163, 184, 0.25);
      border-radius: 10px;
      color: #f1f5f9;
      font-size: 15px;
      transition: all 0.3s ease;
    }

    /* Efek hover biar elegan */
    .form-control:hover {
      border-color: #60a5fa; /* biru lembut */
      background: rgba(30, 41, 59, 0.65);
    }

    /* Saat fokus (klik di input) */
    .form-control:focus {
      outline: none;
      border-color: #3b82f6;
      background: rgba(30, 41, 59, 0.75);
      box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
    }

    /* Saat input aktif, ikon ikut berubah warna */
    .input-group:focus-within .input-group-text i {
      color: #60a5fa;
    }

    .form-control::placeholder {
      color: #64748b;
    }

    .form-checkbox {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
      font-size: 14px;
    }

    .form-checkbox label {
      display: flex;
      align-items: center;
      color: #cbd5e1;
      cursor: pointer;
      user-select: none;
    }

    .form-checkbox input[type="checkbox"] {
      margin-right: 8px;
      cursor: pointer;
    }

    .form-checkbox a {
      color: #3b82f6;
      text-decoration: none;
      transition: color 0.2s ease;
    }

    .form-checkbox a:hover {
      color: #60a5fa;
    }

    .btn {
      padding: 12px 28px;
      border-radius: 10px;
      font-size: 15px;
      font-weight: 500;
      border: none;
      cursor: pointer;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .btn-primary {
      background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
      color: white;
      width: 100%;
      box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
    }

    .btn-primary:active {
      transform: translateY(0);
    }

    .btn-secondary {
      background: rgba(148, 163, 184, 0.1);
      color: #cbd5e1;
      border: 1px solid rgba(148, 163, 184, 0.2);
    }

    .btn-secondary:hover {
      background: rgba(148, 163, 184, 0.15);
      border-color: rgba(148, 163, 184, 0.3);
    }

    .divider {
      display: flex;
      align-items: center;
      margin: 28px 0;
      color: #64748b;
      font-size: 13px;
    }

    .divider::before,
    .divider::after {
      content: '';
      flex: 1;
      height: 1px;
      background: rgba(148, 163, 184, 0.2);
    }

    .divider span {
      padding: 0 16px;
    }

    .sso-login-btn {
      width: 100%;
      background: rgba(59, 130, 246, 0.1);
      color: #3b82f6;
      border: 1px solid rgba(59, 130, 246, 0.3);
      margin: 0;
    }

    .sso-login-btn:hover {
      background: rgba(59, 130, 246, 0.15);
      border-color: rgba(59, 130, 246, 0.4);
      transform: translateY(-2px);
    }

    .card-footer {
      background: rgba(15, 23, 42, 0.3);
      border-top: 1px solid rgba(148, 163, 184, 0.1);
      padding: 24px 32px;
      text-align: center;
    }

    .card-footer p {
      margin: 8px 0;
      color: #64748b;
      font-size: 13px;
    }

    .card-footer a {
      color: #3b82f6;
      text-decoration: none;
      transition: color 0.2s ease;
    }

    .card-footer a:hover {
      color: #60a5fa;
    }

    .text-center {
      text-align: center;
    }

    .mb-3 {
      margin-bottom: 20px;
    }

    .mb-4 {
      margin-bottom: 28px;
    }

    .pb-2 {
      padding-bottom: 16px;
    }

    .pb-3 {
      padding-bottom: 24px;
    }

    /* Loading animation */
    .btn.loading {
      pointer-events: none;
      opacity: 0.7;
    }

    .btn.loading::after {
      content: '';
      width: 16px;
      height: 16px;
      border: 2px solid white;
      border-top-color: transparent;
      border-radius: 50%;
      animation: spin 0.6s linear infinite;
      margin-left: 8px;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }
  </style>
</head>
<body class="theme-dark">
  <div class="login-wrapper">
    <div class="card" id="login-card">
      <div class="logo-section">
        <h1 class="logo-title">SIM-PPM</h1>
        <div class="login-subtitle">
          Sistem Informasi Manajemen Penelitian & Pengabdian Masyarakat
        </div>
      </div>

      <div class="card-body">
        <form method="POST" action="{{ route('login') }}">
          @csrf
          <div class="form-header">
            <h5>Selamat Datang</h5>
            <p>Silakan masuk ke akun Anda</p>
          </div>

          @if ($errors->any())
            <div class="alert alert-danger mb-3">
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <div class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text">
                <i class="ti-email"></i>
              </span>
            </div>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" placeholder="Email" required autocomplete="email" autofocus>
          </div>

          <div class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text">
                <i class="ti-lock"></i>
              </span>
            </div>
            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" placeholder="Password" required autocomplete="current-password">
          </div>

          <div class="form-checkbox">
            <label>
              <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
              Ingat saya
            </label>
            @if (Route::has('password.request'))
            <a href="{{ route('password.request') }}">Lupa password?</a>
            @endif
          </div>

          <button type="submit" class="btn btn-primary">
            <i class="ti-arrow-right"></i>
            Masuk
          </button>
        </form>

        <div class="divider">
          <span>Atau masuk dengan</span>
        </div>

        <button class="btn sso-login-btn" type="button">
          <i class="ti-id-badge"></i>
          SSO (Stub)
        </button>
      </div>

      <div class="card-footer">
        <p>
          Butuh akun?
          <a href="javascript:;">Hubungi Administrator</a>
        </p>
        <p>&copy; 2025 SIM-PPM. All rights reserved.</p>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Handle login form
      const loginForm = document.querySelector('#login-card form');
      if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
          e.preventDefault();

          const submitBtn = this.querySelector('button[type="submit"]');
          const emailInput = this.querySelector('input[type="email"]');
          const passwordInput = this.querySelector('input[type="password"]');

          const email = emailInput.value;
          const password = passwordInput.value;

          if (email && password) {
            // Add loading state
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;

            // Submit the form
            this.submit();
          }
        });
      }

      // Handle SSO login
      const ssoButton = document.querySelector('.sso-login-btn');
      if (ssoButton) {
        ssoButton.addEventListener('click', function() {
          this.classList.add('loading');
          this.disabled = true;

          // Simulate SSO login process
          setTimeout(function() {
            alert('Fitur SSO masih dalam pengembangan');
            ssoButton.classList.remove('loading');
            ssoButton.disabled = false;
          }, 1500);
        });
      }
    });
  </script>
</body>
</html>