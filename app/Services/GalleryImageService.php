<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GalleryImageService
{
    public function store(UploadedFile $file): array
    {
        $mime=$file->getMimeType();
        $extension=strtolower($file->getClientOriginalExtension());
        $allowed=['application/pdf'=>['pdf'],'image/jpeg'=>['jpg','jpeg'],'image/png'=>['png'],'image/webp'=>['webp']];
        $error=fn()=>ValidationException::withMessages(['image'=>'Check the file format and dimensions (maximum 12 megapixels).']);
        if (!in_array($extension,$allowed[$mime]??[],true)) throw $error();
        if ($mime==='application/pdf') {
            if (file_get_contents($file->path(),false,null,0,5)!=='%PDF-') throw $error();
        } else {
            $size=@getimagesize($file->path());
            if (!$size || $size['mime']!==$mime || $size[0]*$size[1]>12000000 || max($size[0],$size[1])>8192) throw $error();
            if (function_exists('imagewebp')) {
                $image=@imagecreatefromstring(file_get_contents($file->path()));
                if (!$image) throw $error();
                foreach ([360,1080] as $width) {
                    $scaled=imagescale($image,min($width,$size[0]));
                    if ($scaled === false) {
                        throw $error();
                    }
                    ob_start();
                    imagewebp($scaled,null,82);
                    $contents=ob_get_clean();
                    abort_unless($contents && Storage::disk('private')->put('gallery/'.$file->hashName().'.'.$width.'.webp',$contents),500);
                }
            }
        }
        $path=$file->store('gallery','private');
        abort_unless($path,500);
        return ['file_path'=>$path,'mime'=>$mime,'bytes'=>$file->getSize()];
    }
}
