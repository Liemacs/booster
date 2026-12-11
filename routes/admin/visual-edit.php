<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Http\Controllers\Admin\VisualEditController;
use Illuminate\Support\Facades\Route;

/*
| Editarea pe pagină (App\Site\VisualEdit): salvarea unui text, alegerea și încărcarea unei imagini.
| Încărcat din routes/admin.php (sub prefixul panoului) sau, cu panoul pe subdomeniu, din
| bootstrap/app.php pe domeniul site-ului. În ambele cazuri cere un cont autentificat, activ.
*/

Route::name('visual-edit.')->middleware('can:'.Permission::ManageContent->value)->group(function (): void {
    Route::post('/', [VisualEditController::class, 'text'])->name('save');
    Route::post('/pick', [VisualEditController::class, 'pick'])->name('pick');
    Route::post('/image', [VisualEditController::class, 'image'])->name('image');
    Route::get('/media', [VisualEditController::class, 'media'])->name('media');
});
