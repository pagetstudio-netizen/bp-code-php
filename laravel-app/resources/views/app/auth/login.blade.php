<html>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Login</title>
    <link rel="stylesheet" href="/public/site/layui/css/layui.css">
    <link rel="stylesheet" href="/public/site/css/common.css">
  </head>
  <body class="login_body">
    <div class="login_bg">
      <div class="main">
        <p style="font-family: Arial, Arial;font-weight: 700;font-size: 30px;color: #FFFFFF;margin-top:20px;margin-left:20px;">Welcome to login</p>
        <div class="login_form position">
          <form action="{{ url('login') }}" method="post" class="login-form">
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
                    <input type="tel" inputmode="numeric" style="min-width:0;flex:1;border-radius:100px;" name="phone" value="{{ old('phone') }}" lay-verify="required" placeholder="Numéro local" autocomplete="tel-national" class="layui-input" lay-affix="clear" required>
                  </div>
                </div>
                <div class="label">
                  Mot de passe
                </div>
                <div class="layui-form-item">
                  <div class="layui-input-wrap" style="border: none;background: none;">
                    <input type="password" name="password" style="border-radius: 100px;" value="" lay-verify="required" placeholder="Saisissez votre mot de passe" autocomplete="off" class="layui-input" lay-affix="eye" required>
                    <button type="button" class="layui-input-affix layui-input-suffix password-toggle" style="border:0;background:transparent;color:#888;padding:0 12px;cursor:pointer;" aria-label="Afficher le mot de passe">
                      <svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                    </button>
                  </div>
                </div>
                <div style="margin-top: 40px;">
                  <button class="layui-btn layui-btn-lg layui-btn-fluid layui-btn-radius login_btn" lay-submit="" lay-filter="demo-login">Se connecter</button>
                </div>
              </div>
            </form>
          </div>
          <div style="background: rgba(255,255,255,0.8);border-radius: 0px 0px 16px 16px;margin: 0 30px;padding: 15px;text-align: center">
            <a onclick="window.location.href='{{url('register')}}'" style="font-family: Arial, Arial;font-weight: 400;font-size: 16px;color: #888888;">Vous n’avez pas de compte ? <span style="color:#138140;font-weight: 700">S’inscrire</span></a>
          </div>
        </div>
      </div>
      <!-- Loading animation (hidden by default) -->
      <div class="loadingClass" style="display: none;">
        <div class="spinner"></div>
        <p>Success..</p>
      </div>

      <!-- Include additional components like loading animation and alert messages -->
      @include('loading')
      @include('app.auth._feedback')

      <!-- Loading animation CSS styles -->
      <style>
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

      <!-- Login form submission function -->
      <script>
        function login(){
          // Show the loading animation
          document.querySelector('.loadingClass').style.display = 'flex';

          // Submit the login form
          document.querySelector('.login-form').submit();
        }
      </script>
    </div>
  </body>
</html>