<html>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Login</title>
    <link rel="stylesheet" href="/public/site/layui/css/layui.css">
    <link rel="stylesheet" href="/public/site/css/common.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/layui/2.5.7/css/layui.min.css">
    <script type="text/javascript" src="/static/layui.js"></script>
    <script type="text/javascript" src="/static/jquery-3.5.1.min.js"></script>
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
                  Mobile phone number
                </div>
                <div class="layui-form-item">
                  <label class="layui-form-label">+63</label>
                  <div class="layui-input-block">
                    <div class="layui-input-wrap">
                      <input type="text" style="border-top-right-radius: 100px;border-bottom-right-radius: 100px" name="phone" value="" lay-verify="required" placeholder="Please enter your phone number" autocomplete="off" class="layui-input" lay-affix="clear" required>
                      <div class="layui-input-affix layui-input-suffix layui-hide">
                        <i class="layui-icon layui-icon-clear"></i>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="label">
                  Password
                </div>
                <div class="layui-form-item">
                  <div class="layui-input-wrap" style="border: none;background: none;">
                    <input type="password" name="password" style="border-radius: 100px;" value="" lay-verify="required" placeholder="password" autocomplete="off" class="layui-input" lay-affix="eye" required>
                    <div class="layui-input-affix layui-input-suffix">
                      <i class="layui-icon layui-icon-eye-invisible"></i>
                    </div>
                  </div>
                </div>
                <div style="margin-top: 40px;">
                  <button class="layui-btn layui-btn-lg layui-btn-fluid layui-btn-radius login_btn" lay-submit="" lay-filter="demo-login">Login Now</button>
                </div>
              </div>
            </form>
          </div>
          <div style="background: rgba(255,255,255,0.8);border-radius: 0px 0px 16px 16px;margin: 0 30px;padding: 15px;text-align: center">
            <a onclick="window.location.href='{{url('register')}}'" style="font-family: Arial, Arial;font-weight: 400;font-size: 16px;color: #888888;">Don't have an account? <span style="color:#138140;font-weight: 700">Sign up</span></a>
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
      @include('alert-message')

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