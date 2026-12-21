<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — PINK STORE POS & Inventory</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #1f242d 0%, #2d1828 50%, #be185d 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .login-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            max-width: 920px;
            width: 100%;
        }
        .login-hero {
            background: linear-gradient(160deg, #1f242d 0%, #3b122b 100%);
            color: #fff;
            padding: 3rem 2.5rem;
        }
        .brand-badge {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            background: linear-gradient(135deg, #f472b6, #db2777);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            box-shadow: 0 10px 25px rgba(236, 72, 153, 0.45);
        }
        .btn-pink {
            background: linear-gradient(135deg, #ec4899, #db2777);
            color: #fff;
            border: none;
            font-weight: 600;
            padding: 0.7rem;
            border-radius: 10px;
        }
        .btn-pink:hover {
            background: linear-gradient(135deg, #db2777, #be185d);
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="login-card row g-0">
        <div class="col-md-5 login-hero d-flex flex-column justify-content-between">
            <div>
                <div class="brand-badge mb-4"><i class="bi bi-bag-heart-fill"></i></div>
                <h2 class="fw-extrabold mb-1" style="letter-spacing:0.04em;">PINK STORE</h2>
                <p class="text-white-50 mb-4">Girls' Clothing Inventory &amp; POS Billing Software</p>
                <div class="d-flex flex-column gap-2 small text-white-75">
                    <div><i class="bi bi-check-circle-fill me-2" style="color:#f472b6;"></i> Size &amp; Color Variant Management</div>
                    <div><i class="bi bi-check-circle-fill me-2" style="color:#f472b6;"></i> Batch-wise FIFO Stock &amp; Profit Costing</div>
                    <div><i class="bi bi-check-circle-fill me-2" style="color:#f472b6;"></i> Code 128 Barcode Printing &amp; USB Scanner</div>
                    <div><i class="bi bi-check-circle-fill me-2" style="color:#f472b6;"></i> 58mm / 80mm Thermal &amp; A4 PDF Invoices</div>
                </div>
            </div>
            <div class="small text-white-50 pt-4 mt-4 border-top border-light border-opacity-10">
                &copy; {{ date('Y') }} PINK STORE Retail Suite
            </div>
        </div>
        <div class="col-md-7 p-4 p-md-5 d-flex flex-column justify-content-center">
            <h4 class="fw-bold mb-1 text-dark">Welcome back</h4>
            <p class="text-muted small mb-4">Sign in with your Admin or Cashier account.</p>

            @if(session('error'))
                <div class="alert alert-danger small py-2">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="alert alert-success small py-2">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg fs-6" placeholder="admin@pinkstore.in" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password</label>
                    <input type="password" name="password" class="form-control form-control-lg fs-6" placeholder="••••••••" required>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small text-muted" for="remember">Keep me signed in</label>
                </div>
                <button type="submit" class="btn btn-pink w-100">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to PINK STORE
                </button>
            </form>

            <div class="mt-4 p-3 rounded-3 small" style="background:#fdf2f8;border:1px dashed #f9a8d4;">
                <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle me-1" style="color:#db2777;"></i> Default Accounts</div>
                <div class="d-flex justify-content-between flex-wrap gap-2 text-muted">
                    <span><strong>Admin:</strong> admin@pinkstore.in / admin123</span>
                    <span><strong>Cashier:</strong> cashier@pinkstore.in / cashier123</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
