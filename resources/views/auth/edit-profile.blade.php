<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile — AuraCinema</title>
    <style>
        :root { --bg:#0A0E17; --card:#131B2E; --blue:#2563EB; --cyan:#38BDF8; --rose:#F43F5E; --red:#EF4444; --line:rgba(255,255,255,.09); }
        * { box-sizing: border-box; }
        body { background:var(--bg); color:#fff; font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif; margin:0; padding:20px 20px 60px; }
        .container { max-width: 760px; margin: 0 auto; }
        .back-btn { display:inline-flex; align-items:center; gap:8px; color:var(--cyan); text-decoration:none; font-weight:700; font-size:14px;
            padding:8px 14px 8px 10px; border-radius:999px; background:rgba(56,189,248,.08); border:1px solid rgba(56,189,248,.18); transition:background .2s, transform .2s; }
        .back-btn:hover { background:rgba(56,189,248,.16); transform:translateX(-2px); }
        h1 { font-size:28px; font-weight:800; letter-spacing:-.3px; margin:22px 0 4px; }
        .lead { color:rgba(255,255,255,.55); font-size:14px; margin:0 0 24px; }

        .panel { background:var(--card); border:1px solid var(--line); border-radius:26px; padding:26px; margin-bottom:22px; position:relative; overflow:hidden; }
        .panel::before { content:''; position:absolute; inset:0 0 auto 0; height:90px; pointer-events:none;
            background: radial-gradient(300px 120px at 10% 0, rgba(56,189,248,.18), transparent 70%), radial-gradient(300px 120px at 90% 0, rgba(139,92,246,.16), transparent 70%); }
        .panel > * { position:relative; }
        .panel-title { display:flex; align-items:center; gap:10px; font-size:17px; font-weight:800; margin:0 0 20px; }
        .panel-title i { width:4px; height:18px; border-radius:4px; background:var(--cyan); display:block; }
        .panel-title i.rose { background:var(--rose); }

        .photo { display:flex; align-items:center; gap:22px; flex-wrap:wrap; margin-bottom:24px; }
        .ring { width:116px; height:116px; border-radius:32px; padding:4px; background:linear-gradient(135deg,var(--blue),var(--cyan)); box-shadow:0 12px 34px rgba(37,99,235,.42); flex:none; }
        .pic { width:100%; height:100%; border-radius:28px; background:var(--blue); border:4px solid var(--card); display:flex; align-items:center; justify-content:center; font-size:44px; font-weight:800; overflow:hidden; }
        .pic img { width:100%; height:100%; object-fit:cover; display:block; }
        .photo-actions { display:flex; flex-direction:column; gap:10px; align-items:flex-start; }
        .hint { color:rgba(255,255,255,.45); font-size:12px; line-height:1.5; margin:0; }
        .btn { display:inline-flex; align-items:center; gap:8px; border:0; cursor:pointer; text-decoration:none; font:inherit; font-size:13.5px; font-weight:700; padding:10px 18px; border-radius:999px; transition:transform .18s, box-shadow .18s, background .18s; }
        .btn svg { width:16px; height:16px; flex:none; }
        .btn:hover { transform:translateY(-2px); }
        .btn-primary { background:linear-gradient(135deg,var(--blue),#3b82f6 55%,var(--cyan)); color:#fff; box-shadow:0 8px 22px rgba(37,99,235,.4); }
        .btn-ghost { background:rgba(255,255,255,.05); color:#fff; border:1px solid var(--line); }
        .btn-ghost:hover { background:rgba(255,255,255,.10); }
        .btn-danger { background:rgba(239,68,68,.10); color:#fca5a5; border:1px solid rgba(239,68,68,.35); }
        .btn-danger:hover { background:var(--red); color:#fff; }
        .btn[hidden] { display:none; }
        .file { position:absolute; width:1px; height:1px; opacity:0; pointer-events:none; }

        label.field { display:block; margin-bottom:18px; }
        .lbl { display:flex; justify-content:space-between; align-items:center; font-size:12.5px; font-weight:700; color:rgba(255,255,255,.7); margin-bottom:7px; letter-spacing:.2px; }
        .lbl small { font-weight:600; color:rgba(255,255,255,.4); }
        .input { width:100%; background:#0D1424; border:1px solid var(--line); border-radius:14px; color:#fff; font:inherit; font-size:15px; padding:13px 15px; outline:none; transition:border-color .2s, box-shadow .2s; }
        .input:focus { border-color:var(--cyan); box-shadow:0 0 0 4px rgba(56,189,248,.14); }
        .input[readonly] { color:rgba(255,255,255,.5); cursor:not-allowed; }
        textarea.input { resize:vertical; min-height:84px; line-height:1.5; }
        .pw { position:relative; }
        .pw .input { padding-right:46px; }
        .eye { position:absolute; right:6px; top:50%; transform:translateY(-50%); background:none; border:0; color:rgba(255,255,255,.5); cursor:pointer; padding:8px; border-radius:10px; }
        .eye:hover { color:#fff; background:rgba(255,255,255,.07); }
        .eye svg { width:18px; height:18px; display:block; }
        .error { color:#fca5a5; font-size:12.5px; margin-top:6px; }
        .alert { background:rgba(239,68,68,.10); border:1px solid rgba(239,68,68,.35); color:#fecaca; border-radius:14px; padding:12px 14px; font-size:13.5px; margin-bottom:18px; }
        .row { display:flex; gap:10px; flex-wrap:wrap; margin-top:6px; }

        .toast { position:fixed; left:50%; bottom:24px; transform:translateX(-50%); z-index:50; background:#16A34A; color:#fff; font-weight:700; font-size:14px; padding:12px 20px; border-radius:999px; box-shadow:0 12px 30px rgba(0,0,0,.45); transition:opacity .4s, transform .4s; }
        @media (max-width:520px) { body { padding:14px 14px 50px; } .panel { padding:20px; border-radius:22px; } .photo { gap:16px; } .ring { width:96px; height:96px; border-radius:28px; } .pic { border-radius:24px; font-size:36px; } }
        @media (prefers-reduced-motion: reduce) { * { transition:none !important; } }
    </style>
</head>
<body>
    <div class="container">
        <a href="{{ route('user.profile') }}" class="back-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
            Back to profile
        </a>

        <h1>Edit profile</h1>
        <p class="lead">Change your photo, name and a short line about you.</p>

        {{-- Photo + details --}}
        <form method="POST" action="{{ route('user.profile.update') }}" enctype="multipart/form-data" class="panel" id="profileForm">
            @csrf
            @method('PUT')
            <h2 class="panel-title"><i></i><span>Your details</span></h2>

            @if($errors->any() && ! $errors->hasBag('password'))
                <div class="alert">
                    @foreach($errors->all() as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <div class="photo">
                <div class="ring"><div class="pic" id="pic" data-letter="{{ strtoupper(substr($user->name, 0, 1)) }}">
                    @if($user->avatarUrl())
                        <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" id="picImg">
                    @else
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    @endif
                </div></div>

                <div class="photo-actions">
                    <input type="file" name="avatar" id="avatarInput" class="file" accept="image/png,image/jpeg,image/webp">
                    <input type="hidden" name="remove_avatar" id="removeAvatar" value="0">
                    <label for="avatarInput" class="btn btn-primary" role="button" tabindex="0">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg>
                        <span id="changeLabel">{{ $user->avatar ? 'Change photo' : 'Upload photo' }}</span>
                    </label>
                    <button type="button" class="btn btn-danger" id="removeBtn" @if(! $user->avatar) hidden @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                        Remove photo
                    </button>
                    <p class="hint">JPG, PNG or WebP, up to 4 MB. It is cropped to a square.</p>
                    <p class="error" id="fileError" hidden></p>
                </div>
            </div>

            <label class="field">
                <span class="lbl">Name</span>
                <input class="input" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required autocomplete="name">
            </label>

            <label class="field">
                <span class="lbl">About you <small><span id="bioCount">0</span>/160</small></span>
                <textarea class="input" name="bio" id="bio" maxlength="160" placeholder="Movie lover. Sinhala sub fan. Weekend binge-watcher…">{{ old('bio', $user->bio) }}</textarea>
            </label>

            <label class="field">
                <span class="lbl">Email <small>can't be changed</small></span>
                <input class="input" type="email" value="{{ $user->email }}" readonly tabindex="-1">
            </label>

            <div class="row">
                <button type="submit" class="btn btn-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                    Save changes
                </button>
                <a href="{{ route('user.profile') }}" class="btn btn-ghost">Cancel</a>
            </div>
        </form>

        {{-- Password --}}
        <form method="POST" action="{{ route('user.profile.password') }}" class="panel">
            @csrf
            @method('PUT')
            <h2 class="panel-title"><i class="rose"></i><span>Change password</span></h2>

            @if($errors->hasBag('password') && $errors->password->any())
                <div class="alert">
                    @foreach($errors->password->all() as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <label class="field">
                <span class="lbl">Current password</span>
                <span class="pw"><input class="input" type="password" name="current_password" required autocomplete="current-password">
                    <button type="button" class="eye" data-eye aria-label="Show password"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button></span>
            </label>
            <label class="field">
                <span class="lbl">New password <small>at least 8 characters</small></span>
                <span class="pw"><input class="input" type="password" name="password" required minlength="8" autocomplete="new-password">
                    <button type="button" class="eye" data-eye aria-label="Show password"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button></span>
            </label>
            <label class="field">
                <span class="lbl">Confirm new password</span>
                <span class="pw"><input class="input" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                    <button type="button" class="eye" data-eye aria-label="Show password"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button></span>
            </label>

            <div class="row">
                <button type="submit" class="btn btn-ghost">Update password</button>
            </div>
        </form>
    </div>

    @if(session('success'))
        <div class="toast" id="profileToast">{{ session('success') }}</div>
    @endif

    <script>
        (function () {
            var input = document.getElementById('avatarInput');
            var pic = document.getElementById('pic');
            var removeBtn = document.getElementById('removeBtn');
            var removeField = document.getElementById('removeAvatar');
            var changeLabel = document.getElementById('changeLabel');
            var fileError = document.getElementById('fileError');
            var letter = pic.getAttribute('data-letter');
            var MAX = 4 * 1024 * 1024;

            function showLetter() { pic.textContent = letter; }
            function showImage(src) { pic.innerHTML = ''; var i = document.createElement('img'); i.src = src; i.alt = ''; pic.appendChild(i); }

            input.addEventListener('change', function () {
                fileError.hidden = true;
                var f = input.files && input.files[0];
                if (!f) { return; }
                if (!/^image\/(png|jpeg|webp)$/.test(f.type)) {
                    fileError.textContent = 'Please choose a JPG, PNG or WebP picture.'; fileError.hidden = false; input.value = ''; return;
                }
                if (f.size > MAX) {
                    fileError.textContent = 'That picture is bigger than 4 MB.'; fileError.hidden = false; input.value = ''; return;
                }
                showImage(URL.createObjectURL(f));
                removeField.value = '0';
                removeBtn.hidden = false;
                changeLabel.textContent = 'Change photo';
            });

            removeBtn.addEventListener('click', function () {
                input.value = '';
                removeField.value = '1';
                showLetter();
                removeBtn.hidden = true;
                changeLabel.textContent = 'Upload photo';
            });

            document.querySelector('label[for=avatarInput]').addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); }
            });

            var bio = document.getElementById('bio'), count = document.getElementById('bioCount');
            function updateCount() { count.textContent = bio.value.length; }
            bio.addEventListener('input', updateCount); updateCount();

            document.querySelectorAll('[data-eye]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var f = b.parentNode.querySelector('input');
                    f.type = f.type === 'password' ? 'text' : 'password';
                });
            });

            var toast = document.getElementById('profileToast');
            if (toast) {
                setTimeout(function () {
                    toast.style.opacity = '0'; toast.style.transform = 'translate(-50%, 12px)';
                    setTimeout(function () { toast.remove(); }, 450);
                }, 5000);
            }
        })();
    </script>
</body>
</html>
