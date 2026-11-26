<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Products</title>
    <link rel="stylesheet" href="/public/site/layui/css/layui.css">
    <link rel="stylesheet" href="/public/site/css/common.css">
</head>
<body class="common_body">
    @include('app.main.partials.product-catalog', [
        'packages' => $packages,
        'showCategoryTabs' => false,
        'showAllCategories' => true,
        'showMissionIntro' => true,
    ])
    @include('app.layout.menu')
</body>
</html>
