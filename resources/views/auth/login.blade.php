<x-layouts.guest>
    <x-slot:title>Login</x-slot:title>
    <x-slot:portalSubtitle>Client & Photographer Portal</x-slot:portalSubtitle>
    <div class="auth-split">
        <div class="auth-visual">
            <x-auth.visual-panel :image="asset('images/figma/login-visual.png')" card1Title="Made for your moments" card1Subtitle="Discover your photographer." card2Title="Photography, thoughtfully booked" card2Subtitle="Find the right studio for you." statementQuote="Capture moments. Find the photographer who brings them to life." />
        </div>
        <section class="auth-card" aria-labelledby="login-title">
            <p class="auth-wordmark">SerendibSuite</p>
            <h1 id="login-title">Welcome to SerendibSuite</h1>
            <p class="auth-description">Discover photographers, explore studios, and book your perfect photography experience.</p>
            @if (session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="notice notice-error" role="alert" tabindex="-1" data-validation-summary><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form action="{{ url('/login') }}" method="POST">
                @csrf
                <x-auth.form-input label="Email" name="email" type="email" placeholder="Enter your email address" :required="true" autocomplete="email" autofocus />
                <x-auth.form-input label="Password" name="password" type="password" placeholder="Enter your password" :required="true" autocomplete="current-password" />
                <label class="remember-control"><input type="checkbox" name="remember" id="remember" @checked(old('remember'))>Remember me</label>
                <button class="auth-submit" type="submit">Login</button>
            </form>
            <footer class="auth-footer">
                <p>New here? Create an account.</p>
                <div class="action-row">
                    <a class="btn btn-secondary" href="{{ route('register.photographer') }}">Register as Photographer</a>
                    <a class="btn btn-secondary" href="{{ route('register.client') }}">Register as Client</a>
                </div>
            </footer>
        </section>
    </div>
</x-layouts.guest>
