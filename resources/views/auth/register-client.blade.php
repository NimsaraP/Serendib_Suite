<x-layouts.guest>
    <x-slot:title>Client Registration</x-slot:title>
    <x-slot:portalSubtitle>Client & Photographer Portal</x-slot:portalSubtitle>
    <div class="auth-split auth-registration">
        <div class="auth-visual">
            <x-auth.visual-panel :image="asset('images/figma/client-register.png')" card1Title="Celebrate your story" card1Subtitle="Find a photographer who gets you." card2Title="From moments to memories" card2Subtitle="Discover your perfect photography experience." statementQuote="Your moments deserve to be remembered beautifully." />
        </div>
        <section class="auth-card" aria-labelledby="register-title">
            <p class="auth-wordmark">SerendibSuite</p>
            <h1 id="register-title">Create your client account</h1>
            <p class="auth-description">Discover talented photographers and find the perfect package for your special moments.</p>
            @if ($errors->any())<div class="notice notice-error" role="alert" tabindex="-1" data-validation-summary><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form method="POST" action="{{ url('/register/client') }}">
                @csrf
                <x-auth.form-input label="First Name" name="first_name" placeholder="Enter your first name" :required="true" autocomplete="given-name" autofocus />
                <x-auth.form-input label="Last Name" name="last_name" placeholder="Enter your last name" :required="true" autocomplete="family-name" />
                <x-auth.form-input label="Email" name="email" type="email" placeholder="Enter your email address" :required="true" autocomplete="email" />
                <x-auth.form-input label="Phone" name="phone" type="tel" placeholder="Enter your phone number" autocomplete="tel" />
                <x-auth.form-input label="Password" name="password" type="password" placeholder="Enter your password" :required="true" autocomplete="new-password" />
                <x-auth.form-input label="Confirm Password" name="password_confirmation" type="password" placeholder="Confirm your password" :required="true" autocomplete="new-password" />
                <button class="auth-submit client" type="submit">Create Client Account</button>
            </form>
            <footer class="auth-footer">Already have an account? <a class="underline" href="{{ route('login') }}">Login</a></footer>
        </section>
    </div>
</x-layouts.guest>
