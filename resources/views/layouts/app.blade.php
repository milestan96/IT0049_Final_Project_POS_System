<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Point of Sale') | POS</title>
    <style>
        :root{font-family:Inter,Segoe UI,Arial,sans-serif;color:#17211b;background:#f4f7f4;font-synthesis:none}
        *{box-sizing:border-box}body{margin:0}a{color:#17643e;text-decoration:none}a:hover{text-decoration:underline}
        .topbar{background:#123d2a;color:#fff;padding:14px max(20px,calc((100vw - 1180px)/2));display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}
        .brand{font-size:19px;font-weight:750;color:#fff}.nav{display:flex;align-items:center;gap:16px;flex-wrap:wrap}.nav a{color:#e2eee6}
        .user-menu{display:flex;align-items:center;gap:12px}.user-menu form{margin:0}
        main{max-width:1180px;margin:32px auto;padding:0 20px 50px}.page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:22px}
        h1{font-size:28px;margin:0;color:#153a28}h2{font-size:19px;margin:0 0 16px}.muted{color:#637168}.card{background:#fff;border:1px solid #dfe7e1;border-radius:12px;padding:22px;box-shadow:0 3px 14px #183d2810}
        .button,button{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:7px;background:#17643e;color:#fff;padding:10px 15px;font:inherit;font-weight:650;cursor:pointer}
        .button:hover,button:hover{background:#104c2f;text-decoration:none}.button.secondary,button.secondary{background:#e8efe9;color:#244b34}.button.danger,button.danger{background:#a63434}
        .button.small,button.small{font-size:13px;padding:7px 10px}.actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.actions form{display:inline}
        table{width:100%;border-collapse:collapse;background:#fff}th,td{text-align:left;padding:12px;border-bottom:1px solid #e8ede9;vertical-align:middle}th{font-size:13px;text-transform:uppercase;letter-spacing:.04em;color:#536258;background:#f8faf8}
        .table-wrap{overflow-x:auto;border:1px solid #dfe7e1;border-radius:10px;background:#fff}.table-wrap table{min-width:650px}.thumb{width:54px;height:54px;object-fit:cover;border-radius:8px;background:#eef2ee}
        .badge{display:inline-block;padding:4px 8px;border-radius:99px;background:#e6f3e9;color:#20663c;font-size:12px;font-weight:700}.badge.off{background:#fceaea;color:#9e3232}
        .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.field{display:flex;flex-direction:column;gap:6px}.field.full{grid-column:1/-1}
        label{font-size:14px;font-weight:650}input,select,textarea{width:100%;border:1px solid #cbd6ce;border-radius:7px;padding:10px 11px;font:inherit;background:#fff;color:#17211b}textarea{min-height:90px;resize:vertical}
        input:focus,select:focus,textarea:focus{outline:2px solid #75b58e;outline-offset:1px}.field-error{font-size:13px;color:#a63434}.flash{padding:12px 15px;margin-bottom:16px;border-radius:8px;background:#e5f4e8;color:#175b32}.flash.error{background:#fdeaea;color:#8e2525}
        .pagination{margin-top:18px}.pagination nav{display:flex;gap:8px}.pagination a,.pagination span{padding:7px 10px;border:1px solid #dce5de;border-radius:6px;background:#fff}
        .auth-wrap{max-width:460px;margin:8vh auto;padding:20px}.auth-brand{font-size:25px;font-weight:800;color:#123d2a;margin:0 0 8px}.auth-card{padding:26px}.stack{display:grid;gap:16px}
        .profile{display:flex;align-items:center;gap:10px}.profile img,.profile-placeholder{width:42px;height:42px;object-fit:cover;border-radius:50%;background:#e8efe9}
        .profile-placeholder{display:grid;place-items:center;color:#17643e;font-weight:700}
        @media(max-width:700px){.topbar{align-items:flex-start}.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}main{margin-top:22px}.page-head h1{font-size:24px}}
    </style>
</head>
<body>
    @auth
        <header class="topbar">
            <a class="brand" href="{{ route('products.index') }}">POS Manager</a>
            <nav class="nav" aria-label="Main navigation">
                <a href="{{ route('products.index') }}">Products</a>
                <a href="{{ route('customers.index') }}">Customers</a>
                <a href="{{ route('sales.create') }}">Record sale</a>
                <a href="{{ route('sales.index') }}">Sales history</a>
                <a href="{{ route('staff.index') }}">Staff</a>
            </nav>
            <div class="user-menu">
                <span>{{ auth()->user()->full_name }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="secondary small" type="submit">Sign out</button></form>
            </div>
        </header>
    @endauth

    <main @guest class="auth-wrap" @endguest>
        @if(session('success'))<div class="flash" role="status">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="flash error" role="alert">{{ session('error') }}</div>@endif
        @if($errors->any())
            <div class="flash error" role="alert">
                <strong>Please correct the following:</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
