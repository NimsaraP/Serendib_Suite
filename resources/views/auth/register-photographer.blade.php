<x-layouts.guest>
    <x-slot:title>Photographer Registration</x-slot:title>
    <x-slot:portalSubtitle>Photographer Portal</x-slot:portalSubtitle>
    <div class="auth-split auth-registration">
        <div class="auth-visual">
            <x-auth.visual-panel :image="asset('images/figma/photographer-register.png')" card1Title="Your creative business" card1Subtitle="Showcase what makes you different." card2Title="More room to create" card2Subtitle="Connect with your next client." statementQuote="Build your studio. Connect with clients. Capture more moments." />
        </div>
        <section class="auth-card" aria-labelledby="register-title">
            <p class="auth-wordmark">SerendibSuite</p>
            <h1 id="register-title">Create your photographer account</h1>
            <p class="auth-description">Showcase your studio and make it easier for clients to discover and book your photography services.</p>
            @if ($errors->any())<div class="notice notice-error" role="alert" tabindex="-1" data-validation-summary><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form method="POST" action="{{ url('/register/photographer') }}">
                @csrf
                <x-auth.form-input label="First Name" name="first_name" placeholder="Enter your first name" :required="true" autocomplete="given-name" autofocus />
                <x-auth.form-input label="Last Name" name="last_name" placeholder="Enter your last name" :required="true" autocomplete="family-name" />
                <x-auth.form-input label="Email" name="email" type="email" placeholder="Enter your email address" :required="true" autocomplete="email" />
                <x-auth.form-input label="Phone" name="phone" type="tel" placeholder="Enter your phone number" autocomplete="tel" />
                <x-auth.form-input label="Password" name="password" type="password" placeholder="Enter your password" :required="true" autocomplete="new-password" />
                <x-auth.form-input label="Confirm Password" name="password_confirmation" type="password" placeholder="Confirm your password" :required="true" autocomplete="new-password" />
                <button class="auth-submit photographer" type="submit">Create Photographer Account</button>
            </form>
            <footer class="auth-footer">Already have an account? <a class="underline" href="{{ route('login') }}">Login</a></footer>
        </section>
    </div>
</x-layouts.guest>
