<?php

namespace App\Http\Controllers;

use App\Models\Watch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ResellerCatalogController
{
    public function __invoke(Request $request)
    {
        $selection = $request->validate([
            'watch_ids' => 'required|array|list|min:1',
            'watch_ids.*' => 'required|integer|min:1|distinct',
        ])['watch_ids'];

        $watches = Watch::query()
            ->where('status', 'on_hand')
            ->whereIntegerInRaw('id', $selection)
            ->orderBy('brand')->orderBy('name')->orderBy('id')
            ->get(['brand', 'name', 'reseller_price', 'photo_path']);

        if ($watches->count() !== count($selection)) {
            throw ValidationException::withMessages([
                'watch_ids' => 'Some selected watches are no longer on hand. Refresh the inventory and select again.',
            ]);
        }

        $pages = $watches->map(fn (Watch $watch) => [
            'brand' => $watch->brand,
            'name' => $watch->name,
            'price' => number_format($watch->reseller_price, 2),
            'photo' => $this->thumbnail($watch->photo_path),
        ])->chunk(6);
        $generated = now('Asia/Manila');

        $pdf = Pdf::loadView('reports.reseller-catalog', compact('pages', 'generated'))->setPaper('a4');
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $dompdf->getCanvas()->page_text(506, 809, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 8, [0.34, 0.38, 0.29]);

        return $pdf->download('reseller-catalog-'.$generated->toDateString().'.pdf')
            ->header('Cache-Control', 'private, no-store');
    }

    private function thumbnail(?string $path): ?string
    {
        if (! $path || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return null;
        }

        $bytes = $disk->get($path);
        $size = $bytes ? @getimagesizefromstring($bytes) : false;
        if (! $size || $size[0] * $size[1] > 30000000) {
            return null;
        }

        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            return null;
        }

        $scale = min(1, 560 / max($size[0], $size[1]));
        $width = max(1, (int) round($size[0] * $scale));
        $height = max(1, (int) round($size[1] * $scale));
        $thumbnail = imagecreatetruecolor($width, $height);
        imagefill($thumbnail, 0, 0, imagecolorallocate($thumbnail, 247, 248, 244));
        imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);

        if ($size['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($disk->path($path))['Orientation'] ?? 1);
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($thumbnail, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
            }
            $angle = match ($orientation) {
                3 => 180,
                5, 8 => 90,
                6, 7 => -90,
                default => 0,
            };
            if ($angle) {
                $thumbnail = imagerotate($thumbnail, $angle, 0) ?: $thumbnail;
            }
        }

        ob_start();
        imagejpeg($thumbnail, null, 84);
        $jpeg = ob_get_clean();

        return $jpeg ? 'data:image/jpeg;base64,'.base64_encode($jpeg) : null;
    }
}
