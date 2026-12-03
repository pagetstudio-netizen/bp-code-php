<html>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Register_First</title>
    <link rel="stylesheet" href="/public/site/layui/css/layui.css">
    <link rel="stylesheet" href="/public/site/css/common.css">
  </head>
  <body class="login_body">
    <div class="login_bg">
      <div class="main">
        <p style="font-family: Arial, Arial;font-weight: 700;font-size: 30px;color: #FFFFFF;margin-top:20px;margin-left:20px;">Welcome to register</p>
        <div class="login_form position">
          <form action="{{url('register')}}" method="post" class="register-form">
            @csrf
            <for class="layui-form layui-form-pane" style="padding-top: 40px">
              <div class="form_container">
                <div class="label">
                  Numéro de téléphone mobile
                </div>
                <div class="layui-form-item">
                  <div class="layui-input-wrap auth-phone-row" style="display:flex;gap:8px;">
                    <select name="phone_code" class="layui-input" style="display:block !important;width:155px;min-width:155px;flex:0 0 155px;height:50px;border-radius:100px;appearance:auto;-webkit-appearance:menulist;" aria-label="Pays" required>
                      @foreach ($phoneCountries as $code => $country)
                        <option value="{{ $code }}" @selected($code === old('phone_code', '+228'))>{{ $country }} ({{ $code }})</option>
                      @endforeach
                    </select>
                    <input type="tel" inputmode="numeric" name="phone" style="min-width:0;flex:1;border-radius:100px;" value="{{ old('phone') }}" lay-verify="required" placeholder="Numéro local" autocomplete="tel-national" class="layui-input" lay-affix="clear" required>
                  </div>
                </div>
                <div class="label">
                  Mot de passe
                </div>
                <div class="layui-form-item">
                  <div class="layui-input-wrap">
                    <input type="password" style="border-radius: 100px;" name="password" value="" minlength="6" maxlength="255" lay-verify="required" placeholder="Saisissez votre mot de passe" autocomplete="new-password" class="layui-input" lay-affix="eye" required>
                    <button type="button" class="layui-input-affix layui-input-suffix password-toggle" style="border:0;background:transparent;color:#888;padding:0 12px;cursor:pointer;" aria-label="Afficher le mot de passe">
                      <svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                    </button>
                  </div>
                </div>
                <div class="label">
                  Code de parrainage (facultatif)
                </div>
                <div class="layui-form-item">
                  <div class="layui-input-wrap">
                    <input type="text" style="border-radius: 100px;" name="ref_by" value="{{ old('ref_by', $ref_by ?? '') }}" placeholder="Laissez vide si vous n’en avez pas" autocomplete="off" class="layui-input">
                  </div>
                </div>
                <div class="label">
                  Code de vérification (OTP)
                </div>
                <div class="layui-form-item">
                  <div class="layui-row" style="background: none">
                    <div class="layui-col-xs8">
                      <div class="layui-input-wrap border_noe">
                        <input type="number" style="border-top-left-radius: 100px;border-bottom-left-radius: 100px" name="code" id="code" lay-verify="required" placeholder="Code de vérification" autocomplete="off" class="layui-input border_noe" required>
                      </div>
                    </div>
                    <div class="layui-col-xs4">
                      <div style="margin-left: 11px;">
                        <div onclick="getOtp()" class="layui-btn layui-btn-fluid layui-btn-primary" style="color: #1A53CF ;border: none;line-height: 50px;" name="otp">
                          Envoyer
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div style="margin-top: 40px">
                  <button class="layui-btn layui-btn-lg layui-btn-fluid layui-btn-radius login_btn" lay-submit="" lay-filter="register">Créer mon compte</button>
                </div>
              </div>
            </form>
          </div>
          <div style="background: rgba(255,255,255,0.8);border-radius: 0px 0px 16px 16px;margin: 0 30px;padding: 15px;text-align: center">
            <a href="{{url('login')}}" style="font-family: Arial, Arial;font-weight: 400;font-size: 16px;color: #888888;">Vous avez déjà un compte ? <span style="color:#138140;font-weight: 700">Se connecter</span></a>
          </div>
        </div>
      </div>
      <!-- Loading animation overlay (hidden by default) -->
      <div class="loadingClass" style="display: none;">
        <div class="spinner"></div>
        <p>Success...</p>
      </div>

      <!-- Include additional components like loading animation and alert messages -->
      @include('loading')
      @include('app.auth._feedback')

      <style>
        /* Loading animation styles */
        .loadingClass {
          display: flex;
          flex-direction: column;
          align-items: center;
          justify-content: center;
          position: fixed;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          background: rgba(0, 0, 0, 0.5);
          color: #fff;
          font-size: 18px;
          z-index: 9999;
        }

        /* Spinner style */
        .spinner {
          width: 40px;
          height: 40px;
          border: 4px solid #fff;
          border-top: 4px solid transparent;
          border-radius: 50%;
          animation: spin 0.8s linear infinite;
          margin-bottom: 15px;
        }

        /* Keyframe animation for spinner */
        @keyframes spin {
          0% { transform: rotate(0deg); }
          100% { transform: rotate(360deg); }
        }
      </style>

      <script>
        /* Register user function with validation checks */
        function registerUser() {
          document.querySelector('.loadingClass').style.display = 'flex';

          // Validate phone number
          if (document.querySelector('input[name="phone"]').value == '') {
            message('Please enter your phone number');
            document.querySelector('.loadingClass').style.display = 'none';
            return;
          }

          // Validate OTP
          if (document.querySelector('input[name="otp"]').value == '') {
            message('Please enter the OTP');
            document.querySelector('.loadingClass').style.display = 'none';
            return;
          }

          // Check if OTP is correct (this should ideally be verified server-side)
          var generatedOtp = document.querySelector('input[name="otp"]').value;
          if (generatedOtp !== '1234') { // Replace with actual OTP validation
            message('Incorrect OTP');
            document.querySelector('.loadingClass').style.display = 'none';
            return;
          }

          // Submit the registration form
          document.querySelector('.register-form').submit();
        }

        /* Function to simulate OTP sending and populating the OTP field */
        function getOtp() {
          if (document.querySelector('input[name="phone"]').value == '') {
            message('Please enter a phone number');
            return;
          }

          // Show loading animation
          document.querySelector('.loadingClass').style.display = 'flex';

          // Simulate OTP sending and receiving
          setTimeout(function (){
            document.querySelector('.loadingClass').style.display = 'none';
            var otp = generateOtp(); // Generate a random OTP
            document.querySelector('input[name="code"]').value = otp; // Insert the OTP in the code field
            message('OTP sent: ' + otp); // Notify the user with the OTP (you can remove this line in production)
          }, 1000);
        }

        /* Function to generate a random OTP */
        function generateOtp() {
          return Math.floor(1000 + Math.random() * 9000); // Generates a 4-digit OTP
        }

      </script>
    </div>
  </body>
</html>