{{-- Render errors without waiting for a toast script or any external asset. --}}
<div id="auth-feedback" role="alert" aria-live="polite" @if(!$errors->any() && !session('error')) hidden @endif>
    @if(session('error'))<p>{{ session('error') }}</p>@endif
    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
</div>
<style>
    #auth-feedback { margin: 12px 0; padding: 12px; border-radius: 8px; background: #fff0f0; color: #9e2020; font: 14px/1.5 Arial, sans-serif; }
    #auth-feedback p { margin: 0; }
    .login-form .form_container, .register-form .form_container { min-width: 0; }
    .auth-phone-row {
        display: grid !important; grid-template-columns: minmax(0, 46fr) minmax(0, 54fr); gap: 8px;
    }
    .auth-phone-row > * {
        width: 100% !important; min-width: 0 !important; box-sizing: border-box;
    }
    .auth-phone-row select[name="phone_code"] {
        width: 100% !important; min-width: 0 !important; padding-left: 10px; padding-right: 2px;
    }
    .auth-phone-row input[name="phone"] {
        padding-left: 12px; padding-right: 8px;
    }
</style>
<script>
(() => {
    const form = document.querySelector('.login-form, .register-form');
    const feedback = document.getElementById('auth-feedback');
    form.prepend(feedback);
    const phone = form.elements.phone;
    const country = form.elements.phone_code;
    let hasClientError = false;
    const rules = @json(collect(config('countries.phone_codes'))->mapWithKeys(fn ($name, $code) => [$code => [
        'message' => app(\App\Services\PhoneNumberFormat::class)->errorMessageForPhoneCode($code),
    ]]));
    const formats = {
        '+228': ['[0-9]{8}', 8, 8],
        '+229': ['01[0-9]{8}', 10, 10],
        '+225': ['0[0-9]{9}', 10, 10],
        '+237': ['([1-9][0-9]{8}|0[0-9]{9})', 9, 10],
    };
    function validatePhone() {
        const [pattern, min, max] = formats[country.value] || ['[0-9]+', 1, 10];
        phone.pattern = pattern;
        phone.removeAttribute('minlength');
        phone.removeAttribute('maxlength');
        phone.minLength = min;
        phone.maxLength = max;
        phone.setCustomValidity(phone.value && !new RegExp('^(?:' + pattern + ')$').test(phone.value)
            ? rules[country.value].message : '');
    }
    function showError(text) {
        feedback.textContent = text;
        feedback.hidden = false;
    }
    phone.addEventListener('input', () => {
        phone.value = phone.value.replace(/[^0-9]/g, '');
        validatePhone();
        if (hasClientError) feedback.hidden = true;
    });
    country.addEventListener('change', () => {
        validatePhone();
        if (hasClientError) feedback.hidden = true;
    });
    form.addEventListener('invalid', event => {
        event.preventDefault();
        const firstInvalid = form.querySelector(':invalid');
        let text = 'Veuillez remplir ce champ.';
        if (firstInvalid === phone) {
            text = phone.value ? rules[country.value].message : 'Saisissez votre numéro de téléphone.';
        } else if (firstInvalid?.name === 'password') {
            text = firstInvalid.validity.tooShort
                ? 'Le mot de passe doit contenir au moins 6 caractères.'
                : 'Saisissez votre mot de passe.';
        } else if (firstInvalid?.name === 'code') {
            text = 'Saisissez le code de vérification.';
        }
        hasClientError = true;
        showError(text);
        firstInvalid?.focus();
    }, true);
    form.addEventListener('submit', event => {
        validatePhone();
        if (!form.checkValidity()) {
            event.preventDefault();
            return;
        }
        feedback.hidden = true;
        const button = form.querySelector('button[type="submit"], .login_btn');
        button.disabled = true;
        button.textContent = 'Veuillez patienter…';
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            window.location.reload();
            return;
        }
        const button = form.querySelector('.login_btn');
        button.disabled = false;
        button.textContent = form.classList.contains('register-form') ? 'Créer mon compte' : 'Se connecter';
    });
    window.message = showError;
    validatePhone();
})();
</script>
