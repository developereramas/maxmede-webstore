<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('admin-assets/images/favicon-maxmede.png') }}" type="image/png">
    <title>Login - {{ $storeName }} Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/vendors/bootstrap.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/style.css') }}">
</head>

<body>
    <section class="log-in-section section-b-space">
        <a href="{{ route('admin.login') }}" class="logo-login">
            <img src="{{ asset('admin-assets/images/logo/maxmede.png') }}" class="img-fluid" alt="Max Mede">
        </a>
        <div class="container w-100">
            <div class="row">
                <div class="col-xl-5 col-lg-6 me-auto">
                    <div class="log-in-box">
                        <div class="log-in-title">
                            <h3>Selamat datang di {{ $storeName }}</h3>
                            <h4>Masuk ke Backend</h4>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                        @endif

                        <div class="input-box">
                            <form class="row g-4" method="POST" action="{{ route('admin.login.attempt') }}">
                                @csrf
                                <div class="col-12">
                                    <div class="form-floating theme-form-floating log-in-form">
                                        <input type="email" class="form-control" id="email" name="email"
                                            value="{{ old('email') }}" placeholder="Email" required autofocus>
                                        <label for="email">Email</label>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="form-floating theme-form-floating log-in-form">
                                        <input type="password" class="form-control" id="password" name="password"
                                            placeholder="Password" required>
                                        <label for="password">Password</label>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="forgot-box">
                                        <div class="form-check ps-0 m-0 remember-box">
                                            <input class="checkbox_animated check-box" type="checkbox" id="remember" name="remember" value="1">
                                            <label class="form-check-label" for="remember">Ingat saya</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <button type="submit" class="btn btn-animation w-100 justify-content-center">Masuk</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</body>

</html>
