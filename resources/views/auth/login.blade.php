<x-auth-card title="Log in" heading="Members portal" intro="Log in with the member ID and password we sent you by SMS and email.">
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-5">
        @csrf
        <x-form.input name="login" label="Member ID or email" placeholder="e.g. LM-0001-2012" autocomplete="username" required autofocus />
        <x-form.input name="password" label="Password" type="password" autocomplete="current-password" required />
        <x-form.checkbox name="remember">Keep me logged in</x-form.checkbox>
        <x-form.button>Log in</x-form.button>
    </form>
    <div class="flex flex-wrap justify-between gap-3 text-[15px]">
        <a href="{{ route('password.request') }}">Forgot your password?</a>
        <a href="{{ route('register') }}" class="font-semibold">Not a member yet? Register →</a>
    </div>
</x-auth-card>
