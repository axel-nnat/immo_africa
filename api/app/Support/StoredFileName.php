<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Nom de stockage unique pour un fichier téléversé. Le nom d'origine ne
 * suffit pas : les téléphones envoient souvent « image.jpg » pour chaque
 * photo, et deux fichiers homonymes s'écraseraient. Un extrait nettoyé du nom
 * d'origine est conservé, car l'OCR et l'antivirus simulés se déclenchent
 * dessus (« fail », « infected »).
 */
final class StoredFileName
{
    public static function for(UploadedFile $file): string
    {
        $original = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 60, '');

        return implode('-', array_filter([(string) Str::uuid(), $original])).'.'.$file->extension();
    }
}
