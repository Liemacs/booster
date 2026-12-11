<?php

declare(strict_types=1);

use App\Dashboard\Support\AdminArea;
use App\Livewire\Profile;
use App\Livewire\Users;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Conturile din admin și profilul propriu
|--------------------------------------------------------------------------
|
| Inclus din routes/admin.php, în grupul autentificat (auth, account.active).
| Conturile sunt doar pentru cine le poate administra (UserPolicy::viewAny);
| componentele își verifică dreptul din nou, la fiecare acțiune. Profilul
| este al oricărui cont autentificat.
|
*/

Route::middleware('can:viewAny,'.User::class)->group(function (): void {
    Route::get('/users', Users\Index::class)->name('users.index');
    Route::get('/users/create', Users\UserEditor::class)->name('users.create');
    Route::get('/users/{user}/edit', Users\UserEditor::class)->whereNumber('user')->name('users.edit');
});

Route::get('/profile', Profile\Show::class)->name('profile');

// Datele proprii se editează pe pagina de profil; intrarea din Setări duce acolo.
Route::redirect('/settings/profile', AdminArea::path('profile'))->name('settings.profile');
