<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Regrava a foto como JPEG em pasta privada. Assim só entra imagem de verdade
 * e os metadados (inclusive a localização do celular) são descartados.
 */
class PhotoStorage
{
    private const MAX_SIDE = 2000;

    /** @return array{path: string, name: string, size: int} */
    public function store(UploadedFile $file, int $companyId): array
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $source) {
            throw ValidationException::withMessages(['photos' => 'Não foi possível ler uma das fotos.']);
        }

        if (function_exists('exif_read_data') && $file->getMimeType() === 'image/jpeg') {
            $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($file->getRealPath())['Orientation'] ?? 0] ?? 0;
            $source = $angle ? imagerotate($source, $angle, 0) : $source;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $target = imagecreatetruecolor((int) round($width * $scale), (int) round($height * $scale));
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);

        ob_start();
        imagejpeg($target, null, 85);
        $data = ob_get_clean();

        $path = "chamados/{$companyId}/".Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $data);

        return [
            'path' => $path,
            'name' => mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 170).'.jpg',
            'size' => strlen($data),
        ];
    }
}
