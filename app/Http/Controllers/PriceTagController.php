<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;

class PriceTagController extends Controller
{
    public function __invoke(Request $request, Product $product): View
    {
        $data = $request->validate([
            'copies' => ['sometimes', 'required', 'integer', 'between:1,200'],
            'format' => ['sometimes', 'required', Rule::in(['a4', 'roll'])],
        ]);

        $barcode = (new TypeCode128)->getBarcode($product->labelBarcode());
        $renderer = (new SvgRenderer)->setSvgType(SvgRenderer::TYPE_SVG_INLINE);

        return view('inventory.price-tags', [
            'product' => $product,
            'copies' => (int) ($data['copies'] ?? 1),
            'format' => $data['format'] ?? 'a4',
            'barcodeImage' => 'data:image/svg+xml;base64,'.base64_encode($renderer->render($barcode, $barcode->getWidth(), 35)),
        ]);
    }
}
