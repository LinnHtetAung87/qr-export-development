<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>QR Labels</title>
<style>
    body { font-family: 'padauk', sans-serif; }
    .label { display: inline-block; width: 30%; margin: 1%; padding: 10px;
             border: 1px dashed #333; text-align: center; vertical-align: top; }
    .name { font-weight: bold; font-size: 14px; }
    .price { font-size: 13px; }
</style></head>
<body>
    @foreach ($products as $product)
        <div class="label">
            <img src="data:image/svg+xml;base64,{{ $product->qr_svg }}" width="120" alt="QR">
            <div class="name">{{ $product->name }}</div>
            <div class="price">{{ number_format($product->price) }} {{ $product->currency }}</div>
        </div>
    @endforeach
</body></html>

<!-- persistence check -->
