<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Quản Lý Sinh Viên</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #dbeafe, #eff6ff, #f8fafc);
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            border: none;
            border-radius: 16px;
        }

        .login-icon {
            width: 65px;
            height: 65px;
            background: #dbeafe;
            color: #2563eb;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin: 0 auto 15px;
        }

        .form-control {
            padding: 11px 13px;
        }

        .btn-login {
            padding: 11px;
            font-weight: 600;
        }
    </style>
</head>

<body class="d-flex align-items-center justify-content-center p-3">

    <div class="card login-card shadow-lg">
        <div class="card-body p-4 p-md-5">

            <div class="login-icon">
                <i class="bi bi-mortarboard-fill"></i>
            </div>

            <h4 class="fw-bold text-center text-primary mb-1">
                ĐĂNG NHẬP
            </h4>

            <p class="text-muted text-center small mb-4">
                Hệ thống Quản lý sinh viên
            </p>

            @if ($errors->any())
                <div class="alert alert-danger py-2 small">
                    <i class="bi bi-exclamation-circle"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            @if (session('success'))
                <div class="alert alert-success py-2 small">
                    {{ session('success') }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="login-identifier">Tên đăng nhập hoặc email</label>
                    <input
                        type="text"
                        id="login-identifier"
                        name="email"
                        value="{{ old('email') }}"
                        class="form-control"
                        placeholder="Nhập email"
                        required
                        autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="login-password">Mật khẩu</label>
                    <div class="input-group">
                        <input
                            type="password"
                            id="login-password"
                            name="password"
                            class="form-control"
                            autocomplete="current-password"
                            placeholder="Nhập mật khẩu"
                            required>
                        <button type="button" id="password-visibility" class="btn btn-outline-secondary d-none"
                            aria-label="Hiện mật khẩu" aria-controls="login-password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4 form-check">
                    <input
                        type="checkbox"
                        name="remember"
                        class="form-check-input"
                        id="remember">
                    <label class="form-check-label small" for="remember">
                        Ghi nhớ đăng nhập
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-login w-100">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Đăng nhập
                </button>
            </form>

            @if ($demoAccounts !== [])
                <section class="border rounded-3 bg-light p-3 mt-3 small" aria-labelledby="demo-accounts-heading">
                    <h2 class="fw-semibold fs-6 mb-2" id="demo-accounts-heading">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>Tài khoản dùng thử
                    </h2>
                    <ul class="ps-3 mb-0">
                        @foreach ($demoAccounts as $account)
                            <li class="mb-1">
                                <span class="fw-semibold">{{ $account['label'] }}</span>
                                <code class="text-break">{{ $account['email'] }}</code>
                                <span aria-hidden="true"> / </span>
                                <code aria-label="Mật khẩu dùng thử">{{ $account['password'] }}</code>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <div class="text-center mt-4">
                <small class="text-muted">
                    © 2026 - Hệ thống Quản lý sinh viên
                </small>
            </div>

        </div>
    </div>

    <script>
        const password = document.getElementById('login-password');
        const visibility = document.getElementById('password-visibility');
        const eye = visibility.querySelector('i');

        visibility.classList.remove('d-none');
        visibility.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            visibility.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            eye.classList.toggle('bi-eye', !show);
            eye.classList.toggle('bi-eye-slash', show);
        });
    </script>
</body>
</html>
