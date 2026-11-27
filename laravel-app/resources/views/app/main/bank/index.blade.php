<html>
<head> 
    <meta charset="utf-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"> 
    <title>Moyen de retrait</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/layui/2.5.7/css/layui.min.css">
    <link rel="stylesheet" href="/public/site/layui/css/layui.css"> 
    <link rel="stylesheet" href="/public/site/css/common.css"> 
    <style>
        .layui-form-item {
            background: none;
            border-radius: 4px 4px 4px 4px;
            border: 1px solid #DCDCDC;
        }
        .layui-input {
            background: none;
            color: #333333;
            border: none;
        }
    </style>   
</head>
@php
    $user = auth()->user();
@endphp
<body class="common_body"> 
    <div class="common_header common_header_order" style=" "> 
                <a href="javascript:history.back(-1)" class="back position">
            <p class="btn"><i class="layui-icon layui-icon-left layui-font-20"></i></p> Moyen de retrait
        </a> 
    </div> 
    <div style="position:relative;top: -60px;margin: 15px"> 
        <div class="common_card"> 
            <div class="common_card_content"> 
                <form action="{{route('user.bank_setup_confirm')}}" class="layui-form" lay-filter="saveBankCardInfoForm" method="post">
                    @csrf
                    <input name="id" type="hidden" value=""> 
                    <div class="demo-login-container"> 
                        <div class="layui-form-item"> 
                            <div class="layui-input-wrap"> 
                                <div class="layui-input-prefix"> 
                                    <i class="layui-icon layui-icon-list"></i> 
                                </div> 
                                 <select name="gateway_method" lay-verify="required" lay-reqtext="Choisissez votre opérateur">
                                     <option value="">Choisissez votre opérateur</option>
                                     @foreach($operators as $operator)
                                         <option value="{{ $operator['code'] }}" @if($user->gateway_method == $operator['code']) selected @endif>{{ $operator['name'] }}</option>
                                     @endforeach
                                </select>
                            </div> 
                        </div> 
                        <div class="layui-form-item"> 
                            <div class="layui-input-wrap"> 
                                <div class="layui-input-prefix"> 
                                    <i class="layui-icon layui-icon-username"></i> 
                                </div> 
                                  <input type="text" name="realname" value="{{ $user->realname }}" lay-verify="required" placeholder="Nom du titulaire" autocomplete="off" class="layui-input">
                            </div> 
                        </div> 
                        <div class="layui-form-item"> 
                            <div class="layui-input-wrap"> 
                                <div class="layui-input-prefix"> 
                                    <i class="layui-icon layui-icon-layer"></i> 
                                </div> 
                                  <input type="text" name="gateway_address" value="{{ $user->gateway_address }}" lay-verify="required" placeholder="Numéro du compte mobile money" autocomplete="off" class="layui-input">
                            </div> 
                        </div> 
                        <div class="layui-form-item"> 
                            <div class="layui-input-wrap"> 
                                <div class="layui-input-prefix"> 
                                    <i class="layui-icon layui-icon-password"></i> 
                                </div> 
                                  <input type="password" name="trade_password" lay-verify="required" placeholder="Mot de passe de transaction" autocomplete="current-password" class="layui-input">
                            </div> 
                        </div> 
                        <div class="layui-form-item" style="border: none"> 
                              <button type="submit" class="layui-btn layui-btn-lg layui-btn-fluid layui-btn-radius" style="background: linear-gradient( 102deg, #27C85D 0%, #24A196 100%);color: #FFFFFF !important;">Enregistrer</button>
                        </div> 
                    </div> 
                </form> 
            </div> 
        </div> 
        <div class="common_card"> 
            <div class="common_card_content"> 
                <div class="demo-login-container" style=""> 
                     <p class="common_explain">Informations</p>
                    <div class="common_content"> 
                         <p> 1. Les opérateurs proposés correspondent au pays sélectionné lors de votre inscription ({{ $countryName }}).</p>
                         <p> 2. Saisissez le numéro associé à votre compte mobile money.</p>
                    </div> 
                </div> 
            </div> 
        </div> 
    </div> 
    <img style="position: fixed;
        display: none;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 100%;" src="{{asset('public/loading.gif')}}" class="loading" alt="">
    <div class="layui-layer-move"></div>
    @include('alert-message')

    <!-- Include layui's JavaScript and initialize the form -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/layui/2.5.7/layui.all.js"></script>
    <script>
        layui.use('form', function() {
            var form = layui.form;

            // Listen for form submission
            form.on('submit(saveBankCardInfoForm)', function(data){
                // Show loading animation
                document.querySelector('.loading').style.display = 'block';

                // Validate all fields before submitting
                var isValid = true;

                // Triggering the verification explicitly for each input
                form.verify({
                    required: function(value, item) {
                        if (!value.trim()) {
                            return 'This field is required!';
                        }
                    }
                });

                // Check if the form is valid
                if (!form.checkValidity()) {
                    // Hide loading animation if form is invalid
                    document.querySelector('.loading').style.display = 'none';
                    isValid = false;
                }

                // If everything is valid, submit the form
                return isValid; // This will allow or prevent the form from being submitted
            });

            // Re-render the form to apply the styles
            form.render();  
        });
    </script>
</body>
</html>